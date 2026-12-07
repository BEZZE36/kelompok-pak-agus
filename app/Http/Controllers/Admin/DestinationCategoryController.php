<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DestinationCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DestinationCategoryController extends Controller
{
    public function index()
    {
        $categories = DestinationCategory::withCount('destinations')->latest()->paginate(10)
            ->through(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'description' => $c->description,
                'icon' => $c->icon,
                'destinations_count' => $c->destinations_count,
            ]);

        return response()->json(['categories' => $categories]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        $category = DestinationCategory::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'category' => $category
        ], 201);
    }

    public function update(Request $request, DestinationCategory $destinationCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
        ]);

        if ($destinationCategory->name !== $validated['name']) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $destinationCategory->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'category' => $destinationCategory->fresh()
        ]);
    }

    public function destroy(DestinationCategory $destinationCategory)
    {
        if ($destinationCategory->destinations()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh destinasi lain.'
            ], 422);
        }

        $destinationCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.'
        ]);
    }
}
