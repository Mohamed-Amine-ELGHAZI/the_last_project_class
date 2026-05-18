<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusResource;
use App\Models\Bus;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusController extends Controller
{
    // GET /api/buses
    public function index(Request $request): JsonResponse
    {
        $buses = Bus::with(['driver', 'route'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->route_id, fn ($q) => $q->where('route_id', $request->route_id))
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => BusResource::collection($buses),
            'meta'    => [
                'current_page' => $buses->currentPage(),
                'last_page'    => $buses->lastPage(),
                'total'        => $buses->total(),
            ],
        ]);
    }

    // GET /api/buses/{bus}
    public function show(Bus $bus): JsonResponse
    {
        $bus->load(['driver', 'route']);

        return response()->json([
            'success' => true,
            'data'    => new BusResource($bus),
        ]);
    }

    // POST /api/buses
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plate_number'    => 'required|string|unique:buses',
            'name'            => 'required|string|max:100',
            'total_capacity'  => 'required|integer|min:1',
            'has_wifi'        => 'boolean',
            'has_ac'          => 'boolean',
            'has_usb_charging'=> 'boolean',
            'driver_id'       => 'nullable|exists:users,id',
            'route_id'        => 'nullable|exists:routes,id',
        ]);

        $bus = Bus::create($validated);
        $bus->load(['driver', 'route']);

        return response()->json([
            'success' => true,
            'message' => 'Bus created successfully.',
            'data'    => new BusResource($bus),
        ], 201);
    }

    // PUT /api/buses/{bus}
    public function update(Request $request, Bus $bus): JsonResponse
    {
        $validated = $request->validate([
            'name'            => 'string|max:100',
            'total_capacity'  => 'integer|min:1',
            'has_wifi'        => 'boolean',
            'has_ac'          => 'boolean',
            'has_usb_charging'=> 'boolean',
            'driver_id'       => 'nullable|exists:users,id',
            'route_id'        => 'nullable|exists:routes,id',
            'status'          => 'in:idle,in_route,maintenance',
        ]);

        $bus->update($validated);
        $bus->load(['driver', 'route']);

        return response()->json([
            'success' => true,
            'message' => 'Bus updated successfully.',
            'data'    => new BusResource($bus),
        ]);
    }

    // DELETE /api/buses/{bus}
    public function destroy(Bus $bus): JsonResponse
    {
        $bus->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bus deleted successfully.',
        ]);
    }

    // ─── Real-time Location ───────────────────────────────────────────────────

    /**
     * PATCH /api/buses/{bus}/location
     * Update the bus GPS position (called by the driver's device).
     */
    public function updateLocation(Request $request, Bus $bus): JsonResponse
    {
        $validated = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $bus->update([
            'latitude'            => $validated['latitude'],
            'longitude'           => $validated['longitude'],
            'location_updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location updated.',
            'data'    => [
                'latitude'           => $bus->latitude,
                'longitude'          => $bus->longitude,
                'location_updated_at'=> $bus->location_updated_at,
            ],
        ]);
    }

    /**
     * GET /api/buses/{bus}/eta?dest_lat=xx&dest_lng=yy
     * Return estimated arrival time in minutes.
     */
    public function eta(Request $request, Bus $bus): JsonResponse
    {
        $request->validate([
            'dest_lat' => 'required|numeric|between:-90,90',
            'dest_lng' => 'required|numeric|between:-180,180',
        ]);

        $eta = $bus->estimatedArrivalMinutes(
            (float) $request->dest_lat,
            (float) $request->dest_lng
        );

        return response()->json([
            'success' => true,
            'data'    => [
                'bus_id'                   => $bus->id,
                'estimated_minutes'        => $eta,
                'estimated_arrival'        => $eta ? now()->addMinutes($eta)->toIso8601String() : null,
                'current_location'         => [
                    'latitude'  => $bus->latitude,
                    'longitude' => $bus->longitude,
                ],
                'location_last_updated_at' => $bus->location_updated_at,
            ],
        ]);
    }

    // ─── Capacity Management ──────────────────────────────────────────────────

    /**
     * PATCH /api/buses/{bus}/occupancy
     * Update current passenger count (e.g. via door sensor or driver input).
     */
    public function updateOccupancy(Request $request, Bus $bus): JsonResponse
    {
        $request->validate([
            'current_occupancy' => 'required|integer|min:0|max:' . $bus->total_capacity,
        ]);

        $bus->update(['current_occupancy' => $request->current_occupancy]);

        return response()->json([
            'success' => true,
            'message' => 'Occupancy updated.',
            'data'    => [
                'total_capacity'      => $bus->total_capacity,
                'current_occupancy'   => $bus->current_occupancy,
                'available_seats'     => $bus->available_seats,
                'is_full'             => $bus->is_full,
                'occupancy_percentage'=> $bus->occupancy_percentage,
            ],
        ]);
    }
}
