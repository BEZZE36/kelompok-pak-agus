<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\Image\ImageService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    public function __construct(protected MediaStorageService $mediaStorage) {}

    public function index()
    {
        $banners = Banner::orderBy('sort_order')->get()->map(fn($b) => [
            'id' => $b->id,
            'title' => $b->title,
            'subtitle' => $b->subtitle,
            'image_url' => $b->image_url,
            'link_url' => $b->link_url,
            'is_active' => $b->is_active,
            'start_at' => $b->start_at,
            'end_at' => $b->end_at,
        ]);

        return response()->json(['banners' => $banners]);
    }

    public function create()
    {
        return response()->json(['message' => 'Ready to create banner']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'link_url' => 'nullable|string|max:500',
            'link_target' => 'nullable|in:_self,_blank',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after:start_at',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('image')) {
            $stored = ImageService::store($request->file('image'), 'banners');
            $validated['image_path'] = $stored['path'];
        }

        if ($request->hasFile('mobile_image')) {
            $stored = ImageService::store($request->file('mobile_image'), 'banners');
            $validated['mobile_image_path'] = $stored['path'];
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = Banner::max('sort_order') + 1;
        $validated['link_target'] = $validated['link_target'] ?? '_self';

        $banner = Banner::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Banner berhasil ditambahkan.',
            'banner' => $banner
        ], 201);
    }

    public function edit(Banner $banner)
    {
        return response()->json([
            'banner' => [
                'id' => $banner->id,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'image_url' => $banner->image_url,
                'mobile_image_url' => $banner->mobile_image_url,
                'link_url' => $banner->link_url,
                'link_target' => $banner->link_target,
                'start_at' => $banner->start_at?->toISOString(),
                'end_at' => $banner->end_at?->toISOString(),
                'is_active' => $banner->is_active,
            ]
        ]);
    }

    public function update(Request $request, Banner $banner)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'link_url' => 'nullable|string|max:500',
            'link_target' => 'nullable|in:_self,_blank',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after:start_at',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('image')) {
            $stored = ImageService::store($request->file('image'), 'banners');
            $this->mediaStorage->delete($banner->image_path);
            $validated['image_path'] = $stored['path'];
        }

        if ($request->hasFile('mobile_image')) {
            $stored = ImageService::store($request->file('mobile_image'), 'banners');
            $this->mediaStorage->delete($banner->mobile_image_path);
            $validated['mobile_image_path'] = $stored['path'];
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['link_target'] = $validated['link_target'] ?? '_self';

        $banner->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Banner berhasil diperbarui.',
            'banner' => $banner->fresh()
        ]);
    }

    public function destroy(Banner $banner)
    {
        $this->mediaStorage->delete($banner->image_path);
        $this->mediaStorage->delete($banner->mobile_image_path);

        $banner->delete();

        return response()->json([
            'success' => true,
            'message' => 'Banner berhasil dihapus.'
        ]);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'exists:banners,id',
        ]);

        foreach ($request->order as $index => $id) {
            Banner::where('id', $id)->update(['sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }
}
