<?php

namespace App\Services\Admin;

use App\Models\Fauna;
use App\Models\FaunaImage;
use App\Services\Image\ImageService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;

class FaunaService
{
    public function __construct(protected MediaStorageService $mediaStorage)
    {
    }

    /**
     * Create a new fauna item
     */
    public function createFauna(array $validated, Request $request): Fauna
    {
        $faunaData = [
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? \Illuminate\Support\Str::slug($validated['name']),
            'local_name' => $validated['local_name'] ?? null,
            'scientific_name' => $validated['scientific_name'] ?? null,
            'description' => $validated['description'] ?? null,
            'habitat' => $validated['habitat'] ?? null,
            'category' => $validated['category'] ?? 'umum',
            'conservation_status' => $validated['conservation_status'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => Fauna::max('sort_order') + 1,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
        ];

        // Handle cover image (file upload or base64 from editor)
        if ($request->hasFile('image')) {
            $stored = ImageService::store($request->file('image'), 'fauna');
            $faunaData['image_path'] = $stored['path'];
        } elseif ($request->filled('image_data')) {
            $stored = ImageService::storeBase64($request->input('image_data'), 'fauna');
            if ($stored) {
                $faunaData['image_path'] = $stored['path'];
            }
        }

        $fauna = Fauna::create($faunaData);
        $this->processGalleryImages($fauna, $request);

        return $fauna;
    }

    /**
     * Update an existing fauna item
     */
    public function updateFauna(Fauna $fauna, array $validated, Request $request): Fauna
    {
        $updateData = [
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? \Illuminate\Support\Str::slug($validated['name']),
            'local_name' => $validated['local_name'] ?? null,
            'scientific_name' => $validated['scientific_name'] ?? null,
            'description' => $validated['description'] ?? null,
            'habitat' => $validated['habitat'] ?? null,
            'category' => $validated['category'] ?? 'umum',
            'conservation_status' => $validated['conservation_status'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
        ];

        // Handle cover image replacement (file upload or base64 from editor)
        if ($request->hasFile('image')) {
            $this->mediaStorage->delete($fauna->image_path);
            $stored = ImageService::store($request->file('image'), 'fauna');
            $updateData['image_path'] = $stored['path'];
        } elseif ($request->filled('image_data')) {
            $stored = ImageService::storeBase64($request->input('image_data'), 'fauna');
            if ($stored) {
                $this->mediaStorage->delete($fauna->image_path);
                $updateData['image_path'] = $stored['path'];
            }
        }

        $fauna->update($updateData);
        $this->processGalleryImages($fauna, $request);
        $this->processEditedImages($request);

        return $fauna;
    }

    /**
     * Process and store gallery images
     */
    protected function processGalleryImages(Fauna $fauna, Request $request): void
    {
        $sortOrder = $fauna->images()->max('sort_order') + 1;

        // Process uploaded files
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                $stored = ImageService::store($image, 'fauna');
                FaunaImage::create([
                    'fauna_id' => $fauna->id,
                    'image_path' => $stored['path'],
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        // Process base64 images from Vue component
        if ($request->filled('gallery_data')) {
            $galleryData = $request->input('gallery_data');
            if (is_array($galleryData)) {
                foreach ($galleryData as $imageData) {
                    $stored = ImageService::storeBase64($imageData, 'fauna');
                    if (!$stored) {
                        continue;
                    }

                    FaunaImage::create([
                        'fauna_id' => $fauna->id,
                        'image_path' => $stored['path'],
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }
        }
    }

    /**
     * Process edited gallery images (from Toast UI)
     */
    protected function processEditedImages(Request $request): void
    {
        if (!$request->filled('edited_gallery_data')) {
            return;
        }

        foreach ($request->edited_gallery_data as $imageId => $base64Image) {
            $image = FaunaImage::find($imageId);
            if (!$image) {
                continue;
            }

            $stored = ImageService::storeBase64($base64Image, 'fauna');
            if ($stored) {
                $this->mediaStorage->delete($image->image_path);
                $image->update(['image_path' => $stored['path']]);
            }
        }
    }

    /**
     * Duplicate a fauna item with all its images
     */
    public function duplicateFauna(Fauna $fauna): Fauna
    {
        $newFauna = $fauna->replicate();
        $newFauna->name = $fauna->name . ' (Salinan)';
        $newFauna->slug = null;
        $newFauna->view_count = 0;
        $newFauna->sort_order = Fauna::max('sort_order') + 1;
        $newFauna->is_active = true;
        $newFauna->save();

        // Duplicate gallery images (copy files so each record owns its object)
        foreach ($fauna->images as $image) {
            $newImage = $image->replicate();
            $newImage->fauna_id = $newFauna->id;
            $newImage->image_path = $this->duplicateImageFile($image->image_path);
            $newImage->save();
        }

        return $newFauna;
    }

    /**
     * Copy an existing image object to a new key so the duplicate owns its file.
     * Falls back to reusing the original key when the copy fails.
     */
    protected function duplicateImageFile(?string $path): ?string
    {
        if (empty($path) || str_starts_with($path, 'http')) {
            return $path;
        }

        try {
            $contents = $this->mediaStorage->get($path);
            $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
            $newPath = 'fauna/' . time() . '_' . uniqid() . '.' . $extension;

            return $this->mediaStorage->put($newPath, $contents);
        } catch (\Throwable $e) {
            report($e);

            return $path;
        }
    }
}
