<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdvertisementController extends Controller
{
    public function index()
    {
        $advertisements = Advertisement::latest('id')->get();
        $today = now()->toDateString();

        $activeCount = $advertisements->filter(function (Advertisement $ad) use ($today) {
            return $ad->is_active && (!$ad->valid_until || $ad->valid_until->toDateString() >= $today);
        })->count();

        return view('admin.advertisements', [
            'advertisements' => $advertisements,
            'totalCount'     => $advertisements->count(),
            'activeCount'    => $activeCount,
            'inactiveCount'  => $advertisements->count() - $activeCount,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'advertiser_name' => 'required|string|max:255',
            'description'     => 'nullable|string|max:2000',
            'image'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'image_url'       => 'nullable|url|max:500',
            'redirect_url'    => 'nullable|url|max:500',
            'valid_until'     => 'nullable|date',
            'is_active'       => 'nullable|boolean',
        ]);

        $imagePath = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('advertisements', 'public');
        }

        Advertisement::create([
            'title'           => $validated['title'],
            'advertiser_name' => $validated['advertiser_name'],
            'description'     => $validated['description'] ?? null,
            'image'           => $imagePath,
            'redirect_url'    => $validated['redirect_url'] ?? null,
            'valid_until'     => $validated['valid_until'] ?? null,
            'is_active'       => $request->boolean('is_active', true),
            'created_by'      => auth()->id(),
        ]);

        return back()->with('success', 'Advertisement added successfully.');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'id'              => 'required|exists:advertisements,id',
            'title'           => 'required|string|max:255',
            'advertiser_name' => 'required|string|max:255',
            'description'     => 'nullable|string|max:2000',
            'image'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'image_url'       => 'nullable|url|max:500',
            'redirect_url'    => 'nullable|url|max:500',
            'valid_until'     => 'nullable|date',
            'is_active'       => 'nullable|boolean',
        ]);

        $ad = Advertisement::findOrFail($validated['id']);
        $imagePath = $ad->image;

        if ($request->hasFile('image')) {
            $this->deleteLocalImage($ad->image);
            $imagePath = $request->file('image')->store('advertisements', 'public');
        } elseif (!empty($validated['image_url'])) {
            if ($ad->image !== $validated['image_url']) {
                $this->deleteLocalImage($ad->image);
            }
            $imagePath = $validated['image_url'];
        }

        $ad->update([
            'title'           => $validated['title'],
            'advertiser_name' => $validated['advertiser_name'],
            'description'     => $validated['description'] ?? null,
            'image'           => $imagePath,
            'redirect_url'    => $validated['redirect_url'] ?? null,
            'valid_until'     => $validated['valid_until'] ?? null,
            'is_active'       => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Advertisement updated successfully.');
    }

    public function toggleStatus(Request $request)
    {
        $request->validate(['id' => 'required|exists:advertisements,id']);
        $ad = Advertisement::findOrFail($request->id);
        $ad->update(['is_active' => !$ad->is_active]);

        return back()->with('success', 'Advertisement status updated.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['id' => 'required|exists:advertisements,id']);
        $ad = Advertisement::findOrFail($request->id);
        $this->deleteLocalImage($ad->image);
        $ad->delete();

        return back()->with('success', 'Advertisement deleted.');
    }

    private function deleteLocalImage(?string $path): void
    {
        if ($path && !str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
            Storage::disk('public')->delete($path);
        }
    }
}
