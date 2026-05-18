<?php

use App\Http\Controllers\Api\{
    AuthController,
    BusController,
    DriverRatingController,
    LostItemController,
    PricingRuleController,
    RouteAlertController,
    SubscriptionCardController,
    TicketController,
};
use Illuminate\Support\Facades\Route;

/*
|──────────────────────────────────────────────────────────────────────────────
| Bus Management API Routes
|──────────────────────────────────────────────────────────────────────────────
*/

// ─── Public: Authentication ───────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
});

// ─── Protected Routes ─────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me',      [AuthController::class, 'me']);

    // ── Buses ──────────────────────────────────────────────────────────────────
    Route::apiResource('buses', BusController::class);
    Route::patch('buses/{bus}/location',   [BusController::class, 'updateLocation']);
    Route::get('buses/{bus}/eta',          [BusController::class, 'eta']);
    Route::patch('buses/{bus}/occupancy',  [BusController::class, 'updateOccupancy']);

    // ── Tickets ────────────────────────────────────────────────────────────────
    Route::apiResource('tickets', TicketController::class)->except(['update']);
    Route::post('tickets/scan',            [TicketController::class, 'scan']);

    // ── Route Alerts ───────────────────────────────────────────────────────────
    Route::apiResource('route-alerts', RouteAlertController::class)->except(['update']);
    Route::patch('route-alerts/{alert}/resolve', [RouteAlertController::class, 'resolve']);

    // ── Lost & Found ───────────────────────────────────────────────────────────
    Route::apiResource('lost-items', LostItemController::class);
    Route::post('lost-items/{lost_item}/claim', [LostItemController::class, 'claim']);

    // ── Dynamic Pricing ────────────────────────────────────────────────────────
    Route::get('routes/{route}/pricing-preview',  [PricingRuleController::class, 'preview']);
    Route::apiResource('routes.pricing-rules',     PricingRuleController::class)
         ->shallow();

    // ── Driver Ratings ─────────────────────────────────────────────────────────
    Route::get('drivers/{driver}/ratings',         [DriverRatingController::class, 'index']);
    Route::post('tickets/{ticket}/rate',           [DriverRatingController::class, 'store']);
    Route::put('ratings/{rating}',                 [DriverRatingController::class, 'update']);
    Route::delete('ratings/{rating}',              [DriverRatingController::class, 'destroy']);

    // ── Subscription Cards ─────────────────────────────────────────────────────
    Route::apiResource('subscription-cards', SubscriptionCardController::class);
    Route::post('subscription-cards/{subscription_card}/top-up', [SubscriptionCardController::class, 'topUp']);
    Route::post('subscription-cards/{subscription_card}/renew',  [SubscriptionCardController::class, 'renew']);
});
