<?php

namespace App\Http\Controllers\Core;

use App\Domain\Core\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $logs = AuditLog::with(['user', 'proyek'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->when($request->q, function ($q) use ($request) {
                $q->where('action', 'like', "%{$request->q}%")
                    ->orWhere('auditable_type', 'like', "%{$request->q}%");
            })
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->tanggal_dari, fn ($q) => $q->whereDate('created_at', '>=', $request->tanggal_dari))
            ->when($request->tanggal_sampai, fn ($q) => $q->whereDate('created_at', '<=', $request->tanggal_sampai))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('core.audit-logs.index', compact('logs', 'users'));
    }
}
