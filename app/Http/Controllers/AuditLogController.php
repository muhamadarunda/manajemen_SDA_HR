<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('actor');

        if ($action = trim((string) $request->input('action'))) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($entityType = trim((string) $request->input('entity_type'))) {
            $query->where('entity_type', $entityType);
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();
        $entityTypes = AuditLog::query()->select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type');

        return view('admin.audit-logs', compact('logs', 'entityTypes'));
    }
}
