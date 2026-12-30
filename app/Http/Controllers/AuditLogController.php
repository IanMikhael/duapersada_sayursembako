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
        $logNamesFilter = array_values(array_filter((array) $request->input('log_names', [])));
        if (empty($logNamesFilter) && $request->filled('log_name')) {
            $logNamesFilter = [$request->input('log_name')];
        }

        $eventsFilter = array_values(array_filter((array) $request->input('events', [])));
        if (empty($eventsFilter) && $request->filled('event')) {
            $eventsFilter = [$request->input('event')];
        }

        $causerIdsFilter = array_values(array_filter((array) $request->input('causer_ids', [])));
        if (empty($causerIdsFilter) && $request->filled('causer_id')) {
            $causerIdsFilter = [$request->input('causer_id')];
        }

        $logs = Activity::with('causer')
            ->when(!empty($logNamesFilter), fn ($q) => $q->whereIn('log_name', $logNamesFilter))
            ->when(!empty($eventsFilter), fn ($q) => $q->whereIn('event', $eventsFilter))
            ->when(!empty($causerIdsFilter), fn ($q) => $q->whereIn('causer_id', $causerIdsFilter))
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest('id')
            ->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))
            ->withQueryString();

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'username']),
            'logNames' => ['Barang', 'Penjualan', 'Barang Rusak', 'Client', 'User', 'Role'],
            'filters' => [
                'log_names' => $logNamesFilter,
                'events' => $eventsFilter,
                'causer_ids' => $causerIdsFilter,
                'date' => $request->input('date', ''),
            ],
        ]);
    }
}
