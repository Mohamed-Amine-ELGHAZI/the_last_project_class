<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DriverRatingResource;
use App\Models\{DriverRating, Ticket, User};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverRatingController extends Controller
{
    /**
     * GET /api/drivers/{driver}/ratings
     * Public summary of a driver's ratings.
     */
    public function index(User $driver): JsonResponse
    {
        $ratings = DriverRating::with('ticket')
            ->where('driver_id', $driver->id)
            ->latest()
            ->paginate(20);

        $stats = DriverRating::where('driver_id', $driver->id)
            ->selectRaw('
                COUNT(*) as total_ratings,
                ROUND(AVG(rating), 2) as average_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
            ')
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'driver' => [
                    'id'   => $driver->id,
                    'name' => $driver->name,
                ],
                'stats'   => $stats,
                'ratings' => DriverRatingResource::collection($ratings),
            ],
        ]);
    }

    /**
     * POST /api/tickets/{ticket}/rate
     * Submit a rating for the driver of a completed trip.
     */
    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        // Only the ticket owner can rate
        if ($ticket->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        if ($ticket->status !== 'used') {
            return response()->json([
                'success' => false,
                'message' => 'You can only rate completed trips.',
            ], 422);
        }

        // Check for existing rating
        if ($ticket->rating()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'You have already rated this trip.',
            ], 422);
        }

        $validated = $request->validate([
            'rating'       => 'required|integer|min:1|max:5',
            'comment'      => 'nullable|string|max:500',
            'tags'         => 'nullable|array',
            'tags.*'       => 'in:on_time,safe_driving,friendly,clean_bus,professional',
            'is_anonymous' => 'boolean',
        ]);

        $rating = DriverRating::create([
            ...$validated,
            'driver_id' => $ticket->bus->driver_id,
            'user_id'   => $request->user()->id,
            'ticket_id' => $ticket->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rating submitted. Thank you for your feedback!',
            'data'    => new DriverRatingResource($rating),
        ], 201);
    }

    // PUT /api/ratings/{rating}
    public function update(Request $request, DriverRating $rating): JsonResponse
    {
        if ($rating->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'rating'  => 'integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
            'tags'    => 'nullable|array',
            'tags.*'  => 'in:on_time,safe_driving,friendly,clean_bus,professional',
        ]);

        $rating->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Rating updated.',
            'data'    => new DriverRatingResource($rating),
        ]);
    }

    // DELETE /api/ratings/{rating}
    public function destroy(Request $request, DriverRating $rating): JsonResponse
    {
        if ($rating->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $rating->delete();

        return response()->json(['success' => true, 'message' => 'Rating removed.']);
    }
}
