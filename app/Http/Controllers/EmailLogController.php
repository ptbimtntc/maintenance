<?php

namespace App\Http\Controllers;

use App\Listeners\RecordEmailLog;
use App\Models\EmailLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Administrator view of every email the application sent (or tried to):
 * recipients, time, subject, body and delivery status, with a resend.
 */
class EmailLogController extends Controller
{
    use \App\Concerns\FiltersByMultipleIds;

    public function index(Request $request): View
    {
        $statuses = $this->valueList($request->input('status'));
        $sources = $this->valueList($request->input('source'));
        $search = trim((string) $request->input('q'));
        $from = $request->date('from');
        $until = $request->date('until');

        $logs = EmailLog::query()
            ->with('triggeredBy')
            ->when($statuses !== [], fn ($q) => $q->whereIn('status', $statuses))
            ->when($sources !== [], fn ($q) => $q->whereIn('source', $sources))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('to', 'like', "%{$search}%")
                ->orWhere('cc', 'like', "%{$search}%")
                ->orWhere('bcc', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($until, fn ($q) => $q->where('created_at', '<=', $until->endOfDay()))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $sourceOptions = EmailLog::query()->whereNotNull('source')->distinct()->orderBy('source')->pluck('source')
            ->mapWithKeys(fn ($s) => [$s => (new EmailLog(['source' => $s]))->sourceLabel()]);

        return view('email-logs.index', [
            'logs' => $logs,
            'sourceOptions' => $sourceOptions,
            'filters' => [
                'status' => $statuses, 'source' => $sources, 'q' => $search,
                'from' => $request->input('from'), 'until' => $request->input('until'),
            ],
            'counts' => EmailLog::query()->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(EmailLog $emailLog): View
    {
        return view('email-logs.show', [
            'log' => $emailLog->load('triggeredBy', 'resentFrom'),
            'resends' => EmailLog::where('resent_from_id', $emailLog->id)->orderByDesc('id')->get(),
        ]);
    }

    /** The stored HTML body, served alone for the sandboxed preview frame. */
    public function body(EmailLog $emailLog): Response
    {
        $html = $emailLog->html_body ?? '<pre style="white-space:pre-wrap;font-family:sans-serif">'.e($emailLog->text_body ?? '').'</pre>';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; img-src * data:; style-src 'unsafe-inline' *; font-src *",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    /**
     * Sends the stored email again, to its original recipients or to the
     * addresses the administrator typed. Attachments are not stored, so a
     * resend goes without them.
     */
    public function resend(Request $request, EmailLog $emailLog): RedirectResponse
    {
        $validated = $request->validate([
            'recipients' => ['nullable', 'string', 'max:2000'],
        ]);

        $to = filled($validated['recipients'] ?? null)
            ? $this->parseAddresses($validated['recipients'])
            : $this->parseAddresses((string) $emailLog->to);
        $cc = filled($validated['recipients'] ?? null) ? [] : $this->parseAddresses((string) $emailLog->cc);
        $bcc = filled($validated['recipients'] ?? null) ? [] : $this->parseAddresses((string) $emailLog->bcc);

        foreach ([...$to, ...$cc, ...$bcc] as $address) {
            if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['recipients' => "Alamat email tidak valid: {$address}"])->withInput();
            }
        }
        if ($to === [] && $cc === [] && $bcc === []) {
            return back()->withErrors(['recipients' => 'Tidak ada penerima untuk dikirim ulang.'])->withInput();
        }

        $send = function ($message) use ($emailLog, $to, $cc, $bcc) {
            $message->to($to)->subject($emailLog->subject ?? '(tanpa subjek)');
            if ($cc) {
                $message->cc($cc);
            }
            if ($bcc) {
                $message->bcc($bcc);
            }
            $message->getSymfonyMessage()->getHeaders()->addTextHeader(RecordEmailLog::RESEND_HEADER, (string) $emailLog->id);
        };

        try {
            if ($emailLog->html_body !== null) {
                Mail::html($emailLog->html_body, $send);
            } else {
                Mail::raw($emailLog->text_body ?? '', $send);
            }
        } catch (\Throwable $e) {
            EmailLog::where('resent_from_id', $emailLog->id)->where('status', EmailLog::STATUS_PENDING)
                ->latest('id')->limit(1)->update(['status' => EmailLog::STATUS_FAILED, 'error' => mb_substr($e->getMessage(), 0, 2000)]);

            return back()->with('error', 'Email gagal dikirim ulang: '.$e->getMessage());
        }

        return back()->with('success', 'Email dikirim ulang ke '.implode(', ', [...$to, ...$cc, ...$bcc]).'.');
    }

    /** @return string[] bare email addresses from "Name <a@b>, c@d" style text */
    private function parseAddresses(string $value): array
    {
        return collect(preg_split('/[,;\n]+/', $value))
            ->map(fn ($part) => trim(preg_match('/<([^>]+)>/', $part, $m) ? $m[1] : $part))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
