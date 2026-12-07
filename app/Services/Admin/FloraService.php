<?php

namespace App\Services\Admin;

use App\Models\Flora;
use App\Models\FloraImage;
use App\Services\Image\ImageService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;

class FloraService
{
    public function __construct(protected MediaStorageService $mediaStorage)
    {
    }

    public function createFlora(array $validated, Request $request)
    {
        $floraData = [
            'name' => $validated['name'],
            'scientific_name' => $validated['scientific_name'],
            'description' => $validated['description'] ?? null,
            'habitat' => $validated['habitat'] ?? null,
            'conservation_status' => $validated['conservation_status'] ?? null,
            'is_endemic' => isset($validated['is_endemic']),
            'is_featured' => isset($validated['is_featured']),
            'is_active' => isset($validated['is_active']),
            'sort_order' => Flora::max('sort_order') + 1,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
        ];

        // Handle cover image (file upload or base64 from editor)
        if ($request->hasFile('image')) {
            $stored = ImageService::store($request->file('image'), 'flora');
            $floraData['image_path'] = $stored['path'];
        } elseif ($request->filled('image_data')) {
            $stored = ImageService::storeBase64($request->input('image_data'), 'flora');
            if ($stored) {
                $floraData['image_path'] = $stored['path'];
            }
        }

        $flora = Flora::create($floraData);

        $this->processGalleryImages($flora, $request);

        return $flora;
    }

    public function updateFlora(Flora $flora, array $validated, Request $request)
    {
        $updateData = [
            'name' => $validated['name'],
            'scientific_name' => $validated['scientific_name'],
            'description' => $validated['description'] ?? null,
            'habitat' => $validated['habitat'] ?? null,
            'conservation_status' => $validated['conservation_status'] ?? null,
            'is_endemic' => isset($validated['is_endemic']),
            'is_featured' => isset($validated['is_featured']),
            'is_active' => isset($validated['is_active']),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
        ];

        // Handle cover image replacement (file upload or base64 from editor)
        if ($request->hasFile('image')) {
            $this->mediaStorage->delete($flora->image_path);
            $stored = ImageService::store($request->file('image'), 'flora');
            $updateData['image_path'] = $stored['path'];
        } elseif ($request->filled('image_data')) {
            $stored = ImageService::storeBase64($request->input('image_data'), 'flora');
            if ($stored) {
                $this->mediaStorage->delete($flora->image_path);
                $updateData['image_path'] = $stored['path'];
            }
        }

        $flora->update($updateData);

        // Process new gallery images
        $this->processGalleryImages($flora, $request);

        // Process edited gallery images
        $this->processEditedImages($request);

        return $flora;
    }

    protected function processGalleryImages(Flora $flora, Request $request)
    {
        $sortOrder = $flora->images()->max('sort_order') + 1;

        // Handle file uploads
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                $stored = ImageService::store($image, 'flora');

                FloraImage::create([
                    'flora_id' => $flora->id,
                    'image_path' => $stored['path'],
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        // Handle base64 images from Vue component
        if ($request->filled('gallery_data')) {
            $galleryData = $request->input('gallery_data');
            if (is_array($galleryData)) {
                foreach ($galleryData as $imageData) {
                    $stored = ImageService::storeBase64($imageData, 'flora');
                    if (!$stored) {
                        continue;
                    }

                    FloraImage::create([
                        'flora_id' => $flora->id,
                        'image_path' => $stored['path'],
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }
        }
    }

    protected function processEditedImages(Request $request)
    {
        if ($request->filled('edited_gallery_data')) {
            $editedData = $request->input('edited_gallery_data');
            if (is_array($editedData)) {
                foreach ($editedData as $imageId => $imageData) {
                    $image = FloraImage::find($imageId);
                    if ($image) {
                        $stored = ImageService::storeBase64($imageData, 'flora');
                        if ($stored) {
                            $this->mediaStorage->delete($image->image_path);
                            $image->update(['image_path' => $stored['path']]);
                        }
                    }
                }
            }
        }
    }

    public function duplicateFlora(Flora $flora)
    {
        $newFlora = $flora->replicate();
        $newFlora->name = $flora->name . ' (Salinan)';
        $newFlora->slug = null; // Will be regenerated
        $newFlora->view_count = 0;
        $newFlora->sort_order = Flora::max('sort_order') + 1;
        $newFlora->is_active = true;
        $newFlora->save();

        // Duplicate gallery images (copy files so each record owns its object)
        foreach ($flora->images as $image) {
            $newImage = $image->replicate();
            $newImage->flora_id = $newFlora->id;
            $newImage->image_path = $this->duplicateImageFile($image->image_path);
            $newImage->save();
        }

        return $newFlora;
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
            $newPath = 'flora/' . time() . '_' . uniqid() . '.' . $extension;

            return $this->mediaStorage->put($newPath, $contents);
        } catch (\Throwable $e) {
            report($e);

            return $path;
        }
    }
}
