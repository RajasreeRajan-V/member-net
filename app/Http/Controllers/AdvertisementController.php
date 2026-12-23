<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use Illuminate\Http\Request;

class AdvertisementController extends Controller
{
    /**
     * Fetch active advertisements with pagination.
     * GET /api/advertisements?page=1&limit=20
     */
    public function index(Request $request)
    {
        $request->validate([
            'page'  => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $limit = (int) ($request->input('limit', 20));

        $ads = Advertisement::active()
            ->latest('id')
            ->paginate($limit);

        $items = $ads->getCollection()->map(fn (Advertisement $ad) => [
            'id'              => (string) $ad->id,
            'title'           => (string) $ad->title,
            'description'     => (string) ($ad->description ?? ''),
            'advertiser_name' => (string) $ad->advertiser_name,
            'image_url'       => (string) ($ad->image_url ?? ''),
            'redirect_url'    => (string) ($ad->redirect_url ?? ''),
            'valid_until'     => (string) ($ad->valid_until?->format('Y-m-d') ?? ''),
        ])->values();

        return response()->json([
            'status'  => '1',
            'message' => 'Advertisements fetched',
            'data'    => [
                'current_page' => (string) $ads->currentPage(),
                'last_page'    => (string) $ads->lastPage(),
                'items'        => $items,
            ],
        ], 200);
    }
}
