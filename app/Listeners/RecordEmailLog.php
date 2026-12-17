<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Records every outgoing email (notifications and mailables alike) into
 * email_logs. The row id travels on the message as a header so MessageSent
 * can mark it sent; a queued mail job that throws marks its rows failed.
 * Logging must never stop an email, so all errors here are swallowed.
 */
class RecordEmailLog
{
    public const HEADER = 'X-Email-Log-Id';

    /** Header carrying the id of the log entry a manual resend copies. */
    public const RESEND_HEADER = 'X-Email-Log-Resend-Of';

    /** @var int[] log ids written during the queue job being processed */
    private static array $currentJobIds = [];

    public function sending(MessageSending $event): void
    {
        try {
            $message = $event->message;
            if (! $message instanceof Email) {
                return;
            }

            $headers = $message->getHeaders();
            $resendOf = $headers->get(self::RESEND_HEADER)?->getBodyAsString();
            $headers->remove(self::RESEND_HEADER);
            $headers->remove(self::HEADER);

            $data = $event->data;
            $log = EmailLog::create([
                'status' => EmailLog::STATUS_PENDING,
                'source' => $data['__laravel_notification'] ?? $data['__laravel_mailable'] ?? null,
                'from' => self::addresses($message->getFrom()),
                'to' => self::addresses($message->getTo()),
                'cc' => self::addresses($message->getCc()),
                'bcc' => self::addresses($message->getBcc()),
                'subject' => mb_substr((string) $message->getSubject(), 0, 255),
                'html_body' => self::body($message->getHtmlBody()),
                'text_body' => self::body($message->getTextBody()),
                'attachments' => array_values(array_map(
                    fn ($part) => $part->getFilename() ?? $part->getName() ?? 'attachment',
                    $message->getAttachments(),
                )) ?: null,
                'resent_from_id' => $resendOf ? (int) $resendOf : null,
                'triggered_by' => Auth::id(),
            ]);

            $headers->addTextHeader(self::HEADER, (string) $log->id);
            self::$currentJobIds[] = $log->id;
        } catch (\Throwable $e) {
            Log::warning('Email log could not be recorded: '.$e->getMessage());
        }
    }

    public function sent(MessageSent $event): void
    {
        try {
            $id = $event->message->getHeaders()->get(self::HEADER)?->getBodyAsString();
            if ($id) {
                EmailLog::whereKey((int) $id)->update(['status' => EmailLog::STATUS_SENT, 'sent_at' => now(), 'error' => null]);
                self::$currentJobIds = array_values(array_diff(self::$currentJobIds, [(int) $id]));
            }
        } catch (\Throwable $e) {
            Log::warning('Email log could not be updated: '.$e->getMessage());
        }
    }

    public function jobProcessing(JobProcessing $event): void
    {
        self::$currentJobIds = [];
    }

    public function jobFailed(JobExceptionOccurred $event): void
    {
        if (self::$currentJobIds === []) {
            return;
        }

        try {
            EmailLog::whereKey(self::$currentJobIds)
                ->where('status', EmailLog::STATUS_PENDING)
                ->update(['status' => EmailLog::STATUS_FAILED, 'error' => mb_substr($event->exception->getMessage(), 0, 2000)]);
        } catch (\Throwable $e) {
            Log::warning('Email log could not be marked failed: '.$e->getMessage());
        }
        self::$currentJobIds = [];
    }

    /** @param Address[] $addresses */
    private static function addresses(array $addresses): ?string
    {
        $list = array_map(fn (Address $a) => $a->toString(), $addresses);

        return $list === [] ? null : implode(', ', $list);
    }

    private static function body(mixed $body): ?string
    {
        if (is_resource($body)) {
            $body = stream_get_contents($body);
        }

        return $body === null ? null : (string) $body;
    }
}
