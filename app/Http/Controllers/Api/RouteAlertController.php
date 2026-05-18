<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RouteAlertResource;
use App\Models\{Bus, Route, RouteAlert};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use App\Notifications\RouteChangedNotification;

class RouteAlertController extends Controller
{
    // GET /api/route-alerts
    public function index(Request $request): JsonResponse
    {
        $alerts = RouteAlert::with(['bus', 'route', 'oldRoute'])
            ->when($request->bus_id,      fn ($q) => $q->where('bus_id', $request->bus_id))
            ->when($request->route_id,    fn ($q) => $q->where('route_id', $request->route_id))
            ->when($request->severity,    fn ($q) => $q->where('severity', $request->severity))
            ->when(! $request->boolean('include_resolved'), fn ($q) => $q->where('is_resolved', false))
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => RouteAlertResource::collection($alerts),
        ]);
    }

    // GET /api/route-alerts/{alert}
    public function show(RouteAlert $alert): JsonResponse
    {
        $alert->load(['bus', 'route', 'oldRoute']);

        return response()->json([
            'success' => true,
            'data'    => new RouteAlertResource($alert),
        ]);
    }

    /**
     * POST /api/route-alerts
     * Create an alert (admin/driver only) and optionally change the bus route.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bus_id'       => 'required|exists:buses,id',
            'route_id'     => 'required|exists:routes,id',
            'old_route_id' => 'nullable|exists:routes,id',
            'alert_type'   => 'required|in:route_change,delay,cancellation,detour',
            'message'      => 'required|string|max:500',
            'severity'     => 'in:info,warning,critical',
            'change_route' => 'boolean',
        ]);

        $alert = RouteAlert::create($validated);

        // Optionally reassign the bus to the new route
        if ($request->boolean('change_route')) {
            $bus = Bus::find($validated['bus_id']);
            $bus->update([
                'route_id' => $validated['route_id'],
            ]);
        }

        // Notify passengers on the bus who have active tickets
        $this->notifyPassengers($alert);

        $alert->load(['bus', 'route', 'oldRoute']);

        return response()->json([
            'success' => true,
            'message' => 'Alert created and passengers notified.',
            'data'    => new RouteAlertResource($alert),
        ], 201);
    }

    /**
     * PATCH /api/route-alerts/{alert}/resolve
     */
    public function resolve(RouteAlert $alert): JsonResponse
    {
        if ($alert->is_resolved) {
            return response()->json([
                'success' => false,
                'message' => 'Alert is already resolved.',
            ], 422);
        }

        $alert->resolve();

        return response()->json([
            'success' => true,
            'message' => 'Alert resolved.',
            'data'    => new RouteAlertResource($alert),
        ]);
    }

    // DELETE /api/route-alerts/{alert}
    public function destroy(RouteAlert $alert): JsonResponse
    {
        $alert->delete();

        return response()->json(['success' => true, 'message' => 'Alert deleted.']);
    }

    // ─── Private Helpers ──────────────────────────────────────────────────────

    private function notifyPassengers(RouteAlert $alert): void
    {
        // Get all users with active tickets on this bus
        $users = \App\Models\User::whereHas('tickets', function ($q) use ($alert) {
            $q->where('bus_id', $alert->bus_id)
              ->where('status', 'active');
        })->get();

        Notification::send($users, new RouteChangedNotification($alert));
    }
}
