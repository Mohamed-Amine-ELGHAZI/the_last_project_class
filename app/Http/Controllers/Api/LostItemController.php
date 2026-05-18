<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LostItemResource;
use App\Models\LostItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LostItemController extends Controller
{
    // GET /api/lost-items
    public function index(Request $request): JsonResponse
    {
        $items = LostItem::with(['reporter', 'bus', 'route'])
            ->when($request->status,   fn ($q) => $q->where('status', $request->status))
            ->when($request->category, fn ($q) => $q->where('category', $request->category))
            ->when($request->bus_id,   fn ($q) => $q->where('bus_id', $request->bus_id))
            ->when($request->search,   fn ($q) => $q->where('item_name', 'like', "%{$request->search}%")
                                                     ->orWhere('description', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => LostItemResource::collection($items),
        ]);
    }

    // GET /api/lost-items/{item}
    public function show(LostItem $lostItem): JsonResponse
    {
        $lostItem->load(['reporter', 'bus', 'route']);

        return response()->json([
            'success' => true,
            'data'    => new LostItemResource($lostItem),
        ]);
    }

    // POST /api/lost-items
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_name'     => 'required|string|max:100',
            'description'   => 'required|string|max:1000',
            'category'      => 'required|in:electronics,clothing,bag,document,other',
            'bus_id'        => 'nullable|exists:buses,id',
            'route_id'      => 'nullable|exists:routes,id',
            'lost_date'     => 'required|date|before_or_equal:today',
            'lost_location' => 'nullable|string|max:200',
            'contact_info'  => 'nullable|string|max:200',
            'images'        => 'nullable|array|max:5',
            'images.*'      => 'image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('lost-items', 'public');
            }
        }

        $item = LostItem::create([
            ...$validated,
            'reported_by' => $request->user()->id,
            'images'      => $imagePaths ?: null,
        ]);

        $item->load(['reporter', 'bus', 'route']);

        return response()->json([
            'success' => true,
            'message' => 'Lost item reported successfully.',
            'data'    => new LostItemResource($item),
        ], 201);
    }

    // PUT /api/lost-items/{item}
    public function update(Request $request, LostItem $lostItem): JsonResponse
    {
        $this->authorize('update', $lostItem);

        $validated = $request->validate([
            'item_name'     => 'string|max:100',
            'description'   => 'string|max:1000',
            'category'      => 'in:electronics,clothing,bag,document,other',
            'status'        => 'in:lost,found,claimed,closed',
            'lost_date'     => 'date|before_or_equal:today',
            'lost_location' => 'nullable|string|max:200',
            'contact_info'  => 'nullable|string|max:200',
        ]);

        $lostItem->update($validated);
        $lostItem->load(['reporter', 'bus', 'route']);

        return response()->json([
            'success' => true,
            'message' => 'Lost item updated.',
            'data'    => new LostItemResource($lostItem),
        ]);
    }

    // DELETE /api/lost-items/{item}
    public function destroy(LostItem $lostItem): JsonResponse
    {
        $this->authorize('delete', $lostItem);

        // Clean up stored images
        if ($lostItem->images) {
            foreach ($lostItem->images as $path) {
                Storage::disk('public')->delete($path);
            }
        }

        $lostItem->delete();

        return response()->json(['success' => true, 'message' => 'Lost item deleted.']);
    }

    /**
     * POST /api/lost-items/{item}/claim
     * Mark the item as claimed by the authenticated user.
     */
    public function claim(Request $request, LostItem $lostItem): JsonResponse
    {
        if ($lostItem->status !== 'found') {
            return response()->json([
                'success' => false,
                'message' => 'Only items with status "found" can be claimed.',
            ], 422);
        }

        $lostItem->markAsClaimed($request->user()->id);
        $lostItem->load(['reporter', 'claimedBy']);

        return response()->json([
            'success' => true,
            'message' => 'Item marked as claimed.',
            'data'    => new LostItemResource($lostItem),
        ]);
    }
}
