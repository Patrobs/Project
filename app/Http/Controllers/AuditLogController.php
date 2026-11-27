<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->latest('created_at');

        if ($request->filled('user_id')) $query->where('user_id', $request->user_id);
        if ($request->filled('action')) $query->where('action', $request->action);
        if ($request->filled('entity_type')) $query->where('entity_type', $request->entity_type);
        if ($request->filled('tanggal')) $query->whereDate('created_at', $request->tanggal);

        $logs = $query->paginate(50)->withQueryString();
        $users = User::orderBy('username')->get();
        $entityTypes = ActivityLog::select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type');

        return view('audit.index', compact('logs', 'users', 'entityTypes'));
    }
}
