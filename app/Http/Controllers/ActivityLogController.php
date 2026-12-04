<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $requestedAction = $request->query('action');
        $action = is_string($requestedAction) && in_array($requestedAction, ActivityAction::values(), true)
            ? $requestedAction
            : null;

        $logs = ActivityLog::query()
            ->with('user')
            ->when(
                $action !== null,
                fn (Builder $query): Builder => $query->where('action', $action),
            )
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $today = ActivityLog::query()->today();

        $stats = [
            'total' => (clone $today)->count(),
            'created' => (clone $today)->forAction(ActivityAction::Created)->count(),
            'updated' => (clone $today)->forAction(ActivityAction::Updated)->count(),
            'deleted' => (clone $today)->forAction(ActivityAction::Deleted)->count(),
        ];

        return view('activity.index', [
            'logs' => $logs,
            'stats' => $stats,
            'action' => $action,
        ]);
    }
}
