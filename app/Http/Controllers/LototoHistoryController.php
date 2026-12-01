<?php

namespace App\Http\Controllers;

use App\Enums\PermissionName;
use App\Models\Employee;
use App\Models\LototoActivity;
use App\Models\LototoBoard;
use App\Models\LototoToolActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * LOTOTO History: every stored lock and tool activity, past and running. Read only - nothing here writes.
 *
 * Open to whoever may open LOTOTO (the ViewSafety route group), and limited to the boards of the Business Units the
 * viewer can see on the board list (Safety managers: every board). Unlike that list, switched-off boards stay in, so
 * their history does not disappear.
 */
class LototoHistoryController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): View|RedirectResponse
    {
        $filters = $this->filters($request);
        $boards = $this->visibleBoards($request);
        $codes = $filters['board'] !== null
            ? $boards->where('id', $filters['board'])->pluck('code')
            : $boards->pluck('code');

        $activities = $filters['type'] === 'tools'
            ? $this->toolQuery($filters, $filters['board'] !== null ? $boards->where('id', $filters['board']) : $boards)
            : $this->lockQuery($filters, $codes);

        $activities = $activities->latest('started_at')->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        if ($activities->isEmpty() && $activities->currentPage() > 1) {
            return redirect()->to($activities->url($activities->lastPage()));
        }

        $today = Carbon::now(LototoActivity::DISPLAY_TIMEZONE);

        return view('safety.lototo.history', [
            'activities' => $activities,
            'filters' => $filters,
            'boards' => $boards,
            'boardsByCode' => $boards->keyBy('code'),
            'ranges' => [
                'Hari ini' => [$today->toDateString(), $today->toDateString()],
                'Kemarin' => [$today->copy()->subDay()->toDateString(), $today->copy()->subDay()->toDateString()],
                '7 hari terakhir' => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
                '30 hari terakhir' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
            ],
        ]);
    }

    public function show(Request $request, LototoActivity $activity): View
    {
        $board = $this->visibleBoards($request)->firstWhere('code', $activity->board);
        abort_unless($board !== null, 404);

        $activity->load([
            'employee' => fn ($employee) => $employee->withTrashed()->with(['supervisor', 'position']),
            'spareLock',
            ...LototoActivity::feedbackRelations(),
        ]);
        abort_unless($activity->employee !== null, 404);

        // The other half of a handover, linked by activity id in out_details; shown only if it is on a visible board.
        $linkedId = data_get($activity->out_details, 'spare_activity_id') ?? data_get($activity->out_details, 'handover_from_activity_id');
        $linked = $linkedId ? LototoActivity::query()->where('board', $activity->board)->find($linkedId) : null;

        return view('safety.lototo.history-show', ['activity' => $activity, 'board' => $board, 'linked' => $linked]);
    }

    /** @return array{search: string, from: ?string, to: ?string, board: ?int, status: ?string, type: string} */
    private function filters(Request $request): array
    {
        $date = function (string $key) use ($request): ?string {
            $value = $request->query($key);

            return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? $value
                : null;
        };
        $text = fn (string $key): string => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $from = $date('from');
        $to = $date('to');
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'search' => mb_substr($text('search'), 0, 100),
            'from' => $from,
            'to' => $to,
            'board' => ctype_digit($text('board')) ? (int) $text('board') : null,
            'status' => in_array($text('status'), ['in', 'closed'], true) ? $text('status') : null,
            'type' => in_array($text('type'), ['personal', 'spare', 'tools'], true) ? $text('type') : 'locks',
        ];
    }

    private function visibleBoards(Request $request): Collection
    {
        $query = LototoBoard::query()->with('businessUnit');

        if (! $request->user()->can(PermissionName::ManageSafety->value)) {
            $query->whereIn('business_unit_id', Employee::query()
                ->visibleTo($request->user())
                ->whereHas('employmentStatus', fn ($statuses) => $statuses->where('code', 'ACTIVE'))
                ->select('business_unit_id'));
        }

        return $query->orderBy('division_name')->orderBy('id')->get();
    }

    private function lockQuery(array $filters, Collection $boardCodes): Builder
    {
        $query = LototoActivity::query()
            ->with(['employee' => fn ($employee) => $employee->withTrashed()->with('supervisor'), 'spareLock'])
            ->whereHas('employee', fn ($employee) => $employee->withTrashed())
            ->whereIn('board', $boardCodes);

        // Same split as the activity pages: an "outstanding" record that carries a spare id is personal history.
        if ($filters['type'] === 'personal') {
            $query->where(fn ($q) => $q->whereNull('spare_lock_id')->orWhere('outcome', 'outstanding'));
        } elseif ($filters['type'] === 'spare') {
            $query->whereNotNull('spare_lock_id');
        }

        if ($filters['status'] !== null) {
            $query->where('status', $filters['status'] === 'in' ? '=' : '!=', 'in_progress');
        }

        $this->whereWithin($query, $filters);

        if ($filters['search'] !== '') {
            $match = $this->matcher($filters['search']);
            $query->where(fn ($q) => $q
                ->where(fn ($own) => $match($own, ['location', 'activity']))
                ->orWhereHas('spareLock', fn ($lock) => $lock->where(fn ($l) => $match($l, ['code'])))
                ->orWhereHas('employee', fn ($employee) => $employee->withTrashed()->where(fn ($e) => $match($e, ['full_name', 'preferred_name', 'employee_number', 'lototo_number']))));
        }

        return $query;
    }

    private function toolQuery(array $filters, Collection $boards): Builder
    {
        $query = LototoToolActivity::query()
            ->with(['tool', 'board.businessUnit', 'startedBy', 'endedBy'])
            ->whereIn('board_id', $boards->pluck('id'));

        if ($filters['status'] !== null) {
            $query->where('status', $filters['status'] === 'in' ? '=' : '!=', 'in_progress');
        }

        $this->whereWithin($query, $filters);

        if ($filters['search'] !== '') {
            $match = $this->matcher($filters['search']);
            $query->where(fn ($q) => $q
                ->where(fn ($own) => $match($own, ['location']))
                ->orWhereHas('tool', fn ($tool) => $tool->where(fn ($t) => $match($t, ['name', 'code'])))
                ->orWhereHas('startedBy', fn ($user) => $user->where(fn ($u) => $match($u, ['name'])))
                ->orWhereHas('endedBy', fn ($user) => $user->where(fn ($u) => $match($u, ['name']))));
        }

        return $query;
    }

    /**
     * "Any of these columns contains the text". The text is literal: % and _ are escaped with an explicit ESCAPE
     * character, which MySQL and SQLite read the same way. Column names are fixed here, the text is bound.
     */
    private function matcher(string $search): \Closure
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return function (Builder $query, array $columns) use ($like): void {
            foreach ($columns as $column) {
                $query->orWhereRaw($query->getQuery()->getGrammar()->wrap($column)." like ? escape '!'", [$like]);
            }
        };
    }

    /**
     * Keeps activities that were running at some moment of the chosen days: started by the end of "to", and still IN
     * or ended on/after the start of "from". Days are plant days (Asia/Jakarta); the columns are stored in UTC.
     */
    private function whereWithin(Builder $query, array $filters): void
    {
        $utc = fn (Carbon $time) => $time->setTimezone('UTC')->format('Y-m-d H:i:s');
        $day = fn (string $date) => Carbon::createFromFormat('Y-m-d', $date, LototoActivity::DISPLAY_TIMEZONE);

        if ($filters['to'] !== null) {
            $query->where('started_at', '<=', $utc($day($filters['to'])->endOfDay()));
        }

        if ($filters['from'] !== null) {
            $start = $utc($day($filters['from'])->startOfDay());
            $query->where(fn ($q) => $q
                ->where('status', 'in_progress')
                ->orWhere('ended_at', '>=', $start)
                ->orWhere(fn ($open) => $open->whereNull('ended_at')->where('started_at', '>=', $start)));
        }
    }
}
