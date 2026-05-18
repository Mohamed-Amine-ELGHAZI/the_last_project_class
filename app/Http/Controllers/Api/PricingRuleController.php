<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{PricingRule, Route};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricingRuleController extends Controller
{
    // GET /api/routes/{route}/pricing-rules
    public function index(Route $route): JsonResponse
    {
        $rules = PricingRule::where('route_id', $route->id)
            ->orderByDesc('priority')
            ->get();

        return response()->json(['success' => true, 'data' => $rules]);
    }

    // POST /api/routes/{route}/pricing-rules
    public function store(Request $request, Route $route): JsonResponse
    {
        $validated = $request->validate([
            'rule_type'       => 'required|in:peak_hours,off_peak,weekend,holiday,surge',
            'multiplier'      => 'required|numeric|min:0.1|max:10',
            'fixed_addition'  => 'numeric|min:0',
            'start_time'      => 'nullable|date_format:H:i',
            'end_time'        => 'nullable|date_format:H:i|after:start_time',
            'applicable_days' => 'nullable|array',
            'applicable_days.*'=> 'integer|between:0,6',
            'is_active'       => 'boolean',
            'priority'        => 'integer|min:0',
        ]);

        $rule = PricingRule::create([...$validated, 'route_id' => $route->id]);

        return response()->json([
            'success' => true,
            'message' => 'Pricing rule created.',
            'data'    => $rule,
        ], 201);
    }

    // PUT /api/pricing-rules/{rule}
    public function update(Request $request, PricingRule $pricingRule): JsonResponse
    {
        $validated = $request->validate([
            'multiplier'      => 'numeric|min:0.1|max:10',
            'fixed_addition'  => 'numeric|min:0',
            'start_time'      => 'nullable|date_format:H:i',
            'end_time'        => 'nullable|date_format:H:i',
            'applicable_days' => 'nullable|array',
            'is_active'       => 'boolean',
            'priority'        => 'integer|min:0',
        ]);

        $pricingRule->update($validated);

        return response()->json(['success' => true, 'data' => $pricingRule]);
    }

    // DELETE /api/pricing-rules/{rule}
    public function destroy(PricingRule $pricingRule): JsonResponse
    {
        $pricingRule->delete();

        return response()->json(['success' => true, 'message' => 'Pricing rule deleted.']);
    }

    /**
     * GET /api/routes/{route}/pricing-preview
     * Preview what a ticket would cost right now.
     */
    public function preview(Route $route): JsonResponse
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
                $appliedRules[] = $rule->rule_type;
            }
        }

        $finalPrice = round(($route->base_price * $multiplier) + $fixedAddition, 2);

        return response()->json([
            'success' => true,
            'data'    => [
                'route'         => $route->name,
                'base_price'    => $route->base_price,
                'final_price'   => $finalPrice,
                'multiplier'    => $multiplier,
                'applied_rules' => $appliedRules,
            ],
        ]);
    }
}
