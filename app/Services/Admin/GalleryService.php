<?php

namespace App\Services\Admin;

use App\Models\Gallery;
use App\Models\GalleryMedia;
use App\Services\Image\ImageService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class GalleryService
{
    public function __construct(protected MediaStorageService $mediaStorage)
    {
    }

    /**
     * Create a new gallery album
     */
    public function createGallery(array $validated, Request $request): Gallery
    {
        $cover = ImageService::store($request->file('cover_image'), 'galleries');

        $gallery = Gallery::create([
            'title' => $validated['title'],
            'gallery_category_id' => $validated['gallery_category_id'] ?? null,
            'location' => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'destination_id' => $validated['destination_id'] ?? null,
            'tags' => $request->filled('tags') ? json_decode($request->tags, true) : null,
            'capture_date' => $validated['capture_date'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'image_path' => $cover['path'],
            'sort_order' => Gallery::max('sort_order') + 1,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
        ]);

        $this->processGalleryMedia($gallery, $validated, $request);

        return $gallery;
    }

    /**
     * Update an existing gallery album
     */
    public function updateGallery(Gallery $gallery, array $validated, Request $request): Gallery
    {
        $updateData = [
            'title' => $validated['title'],
            'gallery_category_id' => $validated['gallery_category_id'] ?? null,
            'location' => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'destination_id' => $validated['destination_id'] ?? null,
            'tags' => $request->filled('tags') ? json_decode($request->tags, true) : null,
            'capture_date' => $validated['capture_date'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
        ];

        // Update cover image if file uploaded
        $newCoverPath = null;
        if ($request->hasFile('cover_image')) {
            $cover = ImageService::store($request->file('cover_image'), 'galleries');
            $newCoverPath = $cover['path'];
        }

        // Handle cover image edited via Toast UI (base64); takes precedence over the file upload
        if ($request->filled('cover_image_data')) {
            $cover = ImageService::storeBase64($request->input('cover_image_data'), 'galleries');
            if ($cover) {
                // Drop the file-uploaded object if both inputs were sent
                if ($newCoverPath) {
                    $this->mediaStorage->delete($newCoverPath);
                }
                $newCoverPath = $cover['path'];
            }
        }

        if ($newCoverPath) {
            $this->mediaStorage->delete($gallery->image_path);
            $updateData['image_path'] = $newCoverPath;
        }

        $gallery->update($updateData);
        $this->processGalleryMedia($gallery, $validated, $request);
        $this->processEditedMedia($request);

        return $gallery;
    }

    /**
     * Process and store gallery media (images/videos)
     */
    protected function processGalleryMedia(Gallery $gallery, array $validated, Request $request): void
    {
        $sortOrder = $gallery->media()->max('sort_order') + 1;

        // Process uploaded files
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $this->storeImageMedia($gallery, $image, $validated['title'], $sortOrder++);
            }
        }

        // Process base64 images from Dropzone
        if ($request->filled('images_data')) {
            $imagesData = $request->input('images_data');
            if (is_array($imagesData)) {
                foreach ($imagesData as $base64Image) {
                    $stored = ImageService::storeBase64($base64Image, 'galleries');
                    if (!$stored) {
                        continue;
                    }

                    GalleryMedia::create([
                        'gallery_id' => $gallery->id,
                        'type' => 'image',
                        'image_path' => $stored['path'],
                        'alt_text' => $validated['title'],
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }
        }

        // Process video URLs
        if ($request->filled('video_urls')) {
            foreach ($request->video_urls as $videoUrl) {
                if (!empty($videoUrl)) {
                    GalleryMedia::create([
                        'gallery_id' => $gallery->id,
                        'type' => 'video',
                        'video_url' => $videoUrl,
                        'alt_text' => $validated['title'] . ' - Video',
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }
        }
    }

    /**
     * Store an uploaded image as gallery media
     */
    protected function storeImageMedia(Gallery $gallery, UploadedFile $image, string $altText, int $sortOrder): void
    {
        $stored = ImageService::store($image, 'galleries');
        GalleryMedia::create([
            'gallery_id' => $gallery->id,
            'type' => 'image',
            'image_path' => $stored['path'],
            'alt_text' => $altText,
            'sort_order' => $sortOrder,
        ]);
    }

    /**
     * Process edited media items (from Toast UI Image Editor)
     */
    protected function processEditedMedia(Request $request): void
    {
        if (!$request->filled('edited_media_data')) {
            return;
        }

        foreach ($request->edited_media_data as $mediaId => $base64Image) {
            $media = GalleryMedia::find($mediaId);
            if (!$media) {
                continue;
            }

            $stored = ImageService::storeBase64($base64Image, 'galleries');
            if ($stored) {
                $this->mediaStorage->delete($media->image_path);
                $media->update(['image_path' => $stored['path']]);
            }
        }
    }

    /**
     * Duplicate a gallery album with all its media
     */
    public function duplicateGallery(Gallery $gallery): Gallery
    {
        $newGallery = $gallery->replicate();
        $newGallery->title = $gallery->title . ' (Salinan)';
        $newGallery->slug = null;
        $newGallery->view_count = 0;
        $newGallery->sort_order = Gallery::max('sort_order') + 1;
        $newGallery->is_active = true;
        $newGallery->created_at = now();
        $newGallery->updated_at = now();
        $newGallery->save();

        // Duplicate media (copy image files so each record owns its object)
        foreach ($gallery->media as $media) {
            $newMedia = $media->replicate();
            $newMedia->gallery_id = $newGallery->id;
            if ($media->type === 'image') {
                $newMedia->image_path = $this->duplicateImageFile($media->image_path);
            }
            $newMedia->save();
        }

        return $newGallery;
    }

    /**
     * Crop media image and update
     */
    public function cropMedia(GalleryMedia $media, string $base64Image): bool
    {
        $stored = ImageService::storeBase64($base64Image, 'galleries');

        if (!$stored) {
            return false;
        }

        $this->mediaStorage->delete($media->image_path);
        $media->update(['image_path' => $stored['path']]);

        return true;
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
            $newPath = 'galleries/' . time() . '_' . uniqid() . '.' . $extension;

            return $this->mediaStorage->put($newPath, $contents);
        } catch (\Throwable $e) {
            report($e);

            return $path;
        }
    }
}
