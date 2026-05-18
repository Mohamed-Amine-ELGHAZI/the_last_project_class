<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\{Bus, PricingRule, Route, Ticket, TripPricing};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    // GET /api/tickets
    public function index(Request $request): JsonResponse
    {
        $tickets = Ticket::with(['bus', 'route', 'pricing'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => TicketResource::collection($tickets),
        ]);
    }

    // GET /api/tickets/{ticket}
    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);
        $ticket->load(['bus', 'route', 'pricing']);

        return response()->json([
            'success' => true,
            'data'    => new TicketResource($ticket),
        ]);
    }

    /**
     * POST /api/tickets
     * Purchase a ticket. Computes dynamic price and creates TripPricing record.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bus_id'           => 'required|exists:buses,id',
            'route_id'         => 'required|exists:routes,id',
            'origin_stop'      => 'required|string',
            'destination_stop' => 'required|string',
            'valid_hours'      => 'integer|min:1|max:24',
        ]);

        $bus   = Bus::findOrFail($validated['bus_id']);
        $route = Route::findOrFail($validated['route_id']);

        if ($bus->is_full) {
            return response()->json([
                'success' => false,
                'message' => 'This bus is currently full. No seats available.',
            ], 422);
        }

        [$finalPrice, $appliedRules, $multiplier] = $this->computePrice($route);

        DB::beginTransaction();
        try {
            $ticket = Ticket::create([
                'user_id'          => $request->user()->id,
                'bus_id'           => $bus->id,
                'route_id'         => $route->id,
                'origin_stop'      => $validated['origin_stop'],
                'destination_stop' => $validated['destination_stop'],
                'price'            => $finalPrice,
                'valid_until'      => now()->addHours($validated['valid_hours'] ?? 4),
            ]);

            TripPricing::create([
                'ticket_id'        => $ticket->id,
                'route_id'         => $route->id,
                'base_price'       => $route->base_price,
                'final_price'      => $finalPrice,
                'applied_rules'    => $appliedRules,
                'total_multiplier' => $multiplier,
            ]);

            $bus->increment('current_occupancy');

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $ticket->load(['bus', 'route', 'pricing']);

        return response()->json([
            'success' => true,
            'message' => 'Ticket purchased successfully.',
            'data'    => new TicketResource($ticket),
        ], 201);
    }

    /**
     * POST /api/tickets/{ticket}/scan
     * Validate and scan a QR code by token.
     */
    public function scan(Request $request): JsonResponse
    {
        $request->validate(['qr_token' => 'required|string']);

        $ticket = Ticket::where('qr_token', $request->qr_token)
            ->with(['bus', 'route'])
            ->first();

        if (! $ticket) {
            return response()->json(['success' => false, 'message' => 'Invalid QR code.'], 404);
        }

        if (! $ticket->is_valid) {
            return response()->json([
                'success' => false,
                'message' => "Ticket is {$ticket->status}.",
                'data'    => new TicketResource($ticket),
            ], 422);
        }

        $ticket->markAsUsed();

        return response()->json([
            'success' => true,
            'message' => 'Ticket scanned and validated.',
            'data'    => new TicketResource($ticket),
        ]);
    }

    // DELETE /api/tickets/{ticket}  (cancel)
    public function destroy(Ticket $ticket): JsonResponse
    {
        $this->authorize('delete', $ticket);

        if ($ticket->status === 'used') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel an already-used ticket.',
            ], 422);
        }

        $ticket->update(['status' => 'cancelled']);
        $ticket->bus()->decrement('current_occupancy');

        return response()->json([
            'success' => true,
            'message' => 'Ticket cancelled.',
        ]);
    }

    // ─── Pricing Engine ───────────────────────────────────────────────────────

    /**
     * Compute the final price by stacking all active PricingRules for a route.
     *
     * @return array{float, array, float} [finalPrice, appliedRuleNames, totalMultiplier]
     */
    private function computePrice(Route $route): array
    {
        $rules = PricingRule::where('route_id', $route->id)
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->get();

        $multiplier    = 1.0;
        $fixedAddition = 0.0;
        $appliedRules  = [];

        foreach ($rules as $rule) {
            if ($rule->appliesNow()) {
                $multiplier    += ($rule->multiplier - 1);
                $fixedAddition += $rule->fixed_addition;
                $appliedRules[] = [
                    'type'            => $rule->rule_type,
                    'multiplier'      => $rule->multiplier,
                    'fixed_addition'  => $rule->fixed_addition,
                ];
            }
        }

        $finalPrice = round(($route->base_price * $multiplier) + $fixedAddition, 2);

        return [$finalPrice, $appliedRules, $multiplier];
    }
}
