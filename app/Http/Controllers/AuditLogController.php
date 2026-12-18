<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    use \App\Concerns\FiltersByMultipleIds;

    /**
     * A read-only audit trail for administrators: who created, changed, or
     * deleted which record, and when. Restricted to the same permission
     * that gates user/system administration.
     */
    public function index(Request $request): View
    {
        $auditableTypes = AuditLog::query()
            ->select('auditable_type')
            ->distinct()
            ->pluck('auditable_type');

        $types = $this->valueList($request->input('auditable_type'));
        $actions = $this->valueList($request->input('action'));
        $userIds = $this->idList($request->input('user_id'));
        $dateFrom = $this->dateInput($request, 'date_from');
        $dateUntil = $this->dateInput($request, 'date_until');

        $logs = AuditLog::query()
            ->with('user')
            ->when($types !== [], fn ($q) => $q->whereIn('auditable_type', $types))
            ->when($actions !== [], fn ($q) => $q->whereIn('action', $actions))
            ->when($userIds !== [], fn ($q) => $q->whereIn('user_id', $userIds))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateUntil, fn ($q) => $q->whereDate('created_at', '<=', $dateUntil))
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'auditableTypes' => $auditableTypes,
            // Only people who appear in the log.
            'userOptions' => \App\Models\User::whereIn('id', AuditLog::query()->whereNotNull('user_id')->select('user_id'))
                ->orderBy('name')->pluck('name', 'id'),
            'filters' => [
                'auditable_type' => $types,
                'action' => $actions,
                'user_id' => $userIds,
                'date_from' => $dateFrom,
                'date_until' => $dateUntil,
            ],
        ]);
    }
}
