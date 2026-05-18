<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionCardResource;
use App\Models\SubscriptionCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionCardController extends Controller
{
    // GET /api/subscription-cards
    public function index(Request $request): JsonResponse
    {
        $cards = SubscriptionCard::with('topUps')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => SubscriptionCardResource::collection($cards),
        ]);
    }

    // GET /api/subscription-cards/{card}
    public function show(SubscriptionCard $subscriptionCard): JsonResponse
    {
        $this->authorize('view', $subscriptionCard);
        $subscriptionCard->load('topUps');

        return response()->json([
            'success' => true,
            'data'    => new SubscriptionCardResource($subscriptionCard),
        ]);
    }

    // POST /api/subscription-cards
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_type'   => 'required|in:monthly,quarterly,annual',
            'initial_load'=> 'required|numeric|min:0',
        ]);

        $expiresAt = match ($validated['plan_type']) {
            'monthly'   => now()->addMonth(),
            'quarterly' => now()->addMonths(3),
            'annual'    => now()->addYear(),
        };

        $card = SubscriptionCard::create([
            'user_id'    => $request->user()->id,
            'plan_type'  => $validated['plan_type'],
            'balance'    => $validated['initial_load'],
            'expires_at' => $expiresAt,
        ]);

        if ($validated['initial_load'] > 0) {
            $card->topUps()->create([
                'amount'         => $validated['initial_load'],
                'payment_method' => 'initial',
                'status'         => 'completed',
                'processed_at'   => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription card created.',
            'data'    => new SubscriptionCardResource($card),
        ], 201);
    }

    /**
     * POST /api/subscription-cards/{card}/top-up
     * Add funds to the subscription card.
     */
    public function topUp(Request $request, SubscriptionCard $subscriptionCard): JsonResponse
    {
        $this->authorize('update', $subscriptionCard);

        $validated = $request->validate([
            'amount'                => 'required|numeric|min:1|max:10000',
            'payment_method'        => 'required|in:cash,card,mobile_pay',
            'transaction_reference' => 'nullable|string|max:100',
        ]);

        if (! $subscriptionCard->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot top up an inactive card.',
            ], 422);
        }

        $topUp = $subscriptionCard->topUp(
            $validated['amount'],
            $validated['payment_method'],
            $validated['transaction_reference'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => "Card topped up with {$validated['amount']}.",
            'data'    => [
                'new_balance'  => $subscriptionCard->fresh()->balance,
                'top_up'       => $topUp,
            ],
        ]);
    }

    /**
     * POST /api/subscription-cards/{card}/renew
     * Extend expiry on an expiring/expired card.
     */
    public function renew(Request $request, SubscriptionCard $subscriptionCard): JsonResponse
    {
        $this->authorize('update', $subscriptionCard);

        $newExpiry = match ($subscriptionCard->plan_type) {
            'monthly'   => now()->addMonth(),
            'quarterly' => now()->addMonths(3),
            'annual'    => now()->addYear(),
            default     => now()->addMonth(),
        };

        $subscriptionCard->update([
            'expires_at'      => $newExpiry,
            'is_active'       => true,
            'expiry_notified' => false, // reset so notification fires again next cycle
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Card renewed successfully.',
            'data'    => new SubscriptionCardResource($subscriptionCard),
        ]);
    }

    // DELETE /api/subscription-cards/{card}
    public function destroy(SubscriptionCard $subscriptionCard): JsonResponse
    {
        $this->authorize('delete', $subscriptionCard);

        $subscriptionCard->update(['is_active' => false]);

        return response()->json(['success' => true, 'message' => 'Card deactivated.']);
    }
}
