<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = Activity::with('causer')
            ->when($request->log_name, fn ($q, $name) => $q->where('log_name', $name))
            ->when($request->event, fn ($q, $ev) => $q->where('event', $ev))
            ->when($request->causer_id, fn ($q, $uid) => $q->where('causer_id', $uid))
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'username']),
            'logNames' => ['Barang', 'Penjualan', 'Barang Rusak', 'Client', 'User', 'Role'],
            'filters' => $request->only(['log_name', 'event', 'causer_id', 'date']),
        ]);
    }
}
