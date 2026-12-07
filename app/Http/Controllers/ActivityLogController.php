<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $module = $request->string('module')->toString();
        $action = $request->string('action')->toString();
        $search = $request->string('search')->toString();

        $logs = DB::table('activity_logs')
            ->when($module !== '', fn ($q) => $q->where('module', $module))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('description', 'ilike', "%{$search}%")
                        ->orWhere('user_name', 'ilike', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $modules = DB::table('activity_logs')->distinct()->orderBy('module')->pluck('module');
        $actions = DB::table('activity_logs')->distinct()->orderBy('action')->pluck('action');

        return Inertia::render('ActivityLogs/Index', [
            'logs' => $logs,
            'modules' => $modules,
            'actions' => $actions,
            'filters' => [
                'module' => $module,
                'action' => $action,
                'search' => $search,
            ],
        ]);
    }
}
