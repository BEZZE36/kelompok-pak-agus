<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use Illuminate\Http\Request;

class GalleryCategoryController extends Controller
{
    public function index()
    {
        $categories = GalleryCategory::withCount('galleries')->orderBy('name')->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'description' => $c->description,
                'is_active' => $c->is_active,
                'galleries_count' => $c->galleries_count,
            ]);

        return response()->json(['categories' => $categories]);
    }

    public function create()
    {
        // SPA handles form rendering, no data needed
        return response()->json(['message' => 'Ready to create']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:gallery_categories,name',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $category = GalleryCategory::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori galeri berhasil ditambahkan.',
            'category' => $category
        ], 201);
    }

    public function edit(GalleryCategory $galleryCategory)
    {
        return response()->json([
            'galleryCategory' => [
                'id' => $galleryCategory->id,
                'name' => $galleryCategory->name,
                'description' => $galleryCategory->description,
                'is_active' => $galleryCategory->is_active,
            ]
        ]);
    }

    public function update(Request $request, GalleryCategory $galleryCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:gallery_categories,name,' . $galleryCategory->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $galleryCategory->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori galeri berhasil diperbarui.',
            'category' => $galleryCategory
        ]);
    }

    public function destroy(GalleryCategory $galleryCategory)
    {
        if ($galleryCategory->galleries()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak dapat dihapus karena masih memiliki item galeri.'
            ], 422);
        }

        $galleryCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori galeri berhasil dihapus.'
        ]);
    }
}
