<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('logs.ler');

        $search = $request->input('search');
        $menu = $request->input('menu');

        $logs = Activity::query()
            ->with('causer')
            ->when($menu, fn ($q, $menu) => $q->where('log_name', $menu))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('log_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('properties->ip', 'like', "%{$search}%")
                        ->orWhere('properties->device', 'like', "%{$search}%")
                        ->orWhereHasMorph('causer', [User::class], function ($causerQuery) use ($search) {
                            $causerQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Activity $activity): array {
                return [
                    'id' => $activity->id,
                    'date' => $activity->created_at?->format('d/m/Y') ?? '-',
                    'time' => $activity->created_at?->format('H:i:s') ?? '-',
                    'user' => $activity->causer instanceof User ? $activity->causer->name : 'Sistema',
                    'menu' => $activity->log_name ?? '-',
                    'action' => $activity->description,
                    'device' => $activity->getExtraProperty('device') ?? '-',
                    'ip' => $activity->getExtraProperty('ip') ?? '-',
                ];
            });

        $menus = Activity::query()
            ->select('log_name')
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name');

        return Inertia::render('settings/Logs', [
            'logs' => $logs,
            'menus' => $menus,
            'filters' => $request->only('search', 'menu'),
        ]);
    }
}