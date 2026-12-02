<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Màn hình tra cứu Nhật ký thay đổi toàn hệ thống (SC02, SC03).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $selectedAction = $validated['action'] ?? '';
        $selectedDate = $validated['date'] ?? '';
        $search = isset($validated['search']) ? trim((string) $validated['search']) : '';

        $query = AuditLog::with('actor.role')->orderByDesc('id');

        if ($selectedAction !== '') {
            $query->where('action', $selectedAction);
        }

        if ($selectedDate !== '') {
            $query->whereDate('created_at', $selectedDate);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('note', 'like', "%{$search}%")
                    ->orWhere('target_type', 'like', "%{$search}%")
                    ->orWhereHas('actor', function ($actorQuery) use ($search) {
                        $actorQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        return view('admin.audit-logs', [
            'logs' => $query->paginate(20)->withQueryString(),
            'actionLabels' => AuditLog::ACTION_LABELS,
            'selectedAction' => $selectedAction,
            'selectedDate' => $selectedDate,
            'search' => $search,
        ]);
    }
}
