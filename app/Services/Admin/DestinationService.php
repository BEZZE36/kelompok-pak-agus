<?php

namespace App\Services\Admin;

use App\Models\Destination;
use App\Services\Image\ImageService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DestinationService
{
    public function __construct(
        protected MediaStorageService $mediaStorage
    ) {}

    /**
     * Create a new destination with images and prices
     */
    public function createDestination(array $validated, Request $request): Destination
    {
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);
        $validated['facilities'] = $validated['facilities'] ?? [];
        $validated['rules'] = $validated['rules'] ?? [];
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        // Visibility toggles
        $validated['show_operating_hours'] = $request->boolean('show_operating_hours', true);
        $validated['show_facilities_rules'] = $request->boolean('show_facilities_rules', true);
        $validated['show_prices'] = $request->boolean('show_prices', true);
        $validated['show_parking_fees'] = $request->boolean('show_parking_fees', true);

        $destination = Destination::create($validated);

        $this->processCoverImage($destination, $request);
        $this->processGalleryImages($destination, $request);
        $this->processBase64Images($destination, $request);
        $this->processPrices($destination, $request);

        return $destination;
    }

    /**
     * Update a destination with images and prices
     */
    public function updateDestination(Destination $destination, array $validated, Request $request): Destination
    {
        if ($destination->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug($validated['name'], $destination->id);
        }

        $validated['facilities'] = $validated['facilities'] ?? [];
        $validated['rules'] = $validated['rules'] ?? [];
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        // Visibility toggles
        $validated['show_operating_hours'] = $request->boolean('show_operating_hours', true);
        $validated['show_facilities_rules'] = $request->boolean('show_facilities_rules', true);
        $validated['show_prices'] = $request->boolean('show_prices', true);
        $validated['show_parking_fees'] = $request->boolean('show_parking_fees', true);

        $destination->update($validated);

        if ($request->hasFile('cover_image')) {
            $primaryImage = $destination->images()->where('is_primary', true)->first();
            if ($primaryImage) {
                $this->mediaStorage->delete($primaryImage->image_path);
                $primaryImage->delete();
            }
            $this->processCoverImage($destination, $request);
        }

        $this->processGalleryImages($destination, $request);
        $this->processEditedImages($destination, $request);
        $this->processBase64Images($destination, $request);
        $this->updatePrices($destination, $request);

        return $destination;
    }

    /**
     * Process cover image
     */
    protected function processCoverImage(Destination $destination, Request $request): void
    {
        if (!$request->hasFile('cover_image'))
            return;

        $stored = ImageService::store($request->file('cover_image'), 'destinations');
        $destination->images()->create([
            'image_path' => $stored['path'],
            'is_primary' => true,
            'sort_order' => 0,
        ]);
    }

    /**
     * Process gallery images from file upload
     */
    protected function processGalleryImages(Destination $destination, Request $request): void
    {
        if (!$request->hasFile('gallery_images'))
            return;

        $lastSortOrder = $destination->images()->max('sort_order') ?? 0;

        foreach ($request->file('gallery_images') as $index => $image) {
            $stored = ImageService::store($image, 'destinations');
            $destination->images()->create([
                'image_path' => $stored['path'],
                'is_primary' => false,
                'sort_order' => $lastSortOrder + $index + 1,
            ]);
        }
    }

    /**
     * Process base64 images from editor
     */
    protected function processBase64Images(Destination $destination, Request $request): void
    {
        if (!$request->has('new_images_data'))
            return;

        $lastSortOrder = $destination->images()->max('sort_order') ?? 0;
        $index = 0;

        foreach ($request->new_images_data as $dataUrl) {
            if (!empty($dataUrl) && preg_match('/^data:image\/(\w+);base64,/', $dataUrl)) {
                $stored = ImageService::storeBase64($dataUrl, 'destinations');

                if ($stored) {
                    $destination->images()->create([
                        'image_path' => $stored['path'],
                        'is_primary' => $lastSortOrder + $index === 0,
                        'sort_order' => $lastSortOrder + $index + 1,
                    ]);
                    $index++;
                }
            }
        }
    }

    /**
     * Process edited images from image editor
     */
    protected function processEditedImages(Destination $destination, Request $request): void
    {
        if (!$request->has('edited_images_data'))
            return;

        foreach ($request->edited_images_data as $imageId => $dataUrl) {
            $existingImage = $destination->images()->find($imageId);
            if ($existingImage && !empty($dataUrl) && preg_match('/^data:image\/(\w+);base64,/', $dataUrl)) {
                $stored = ImageService::storeBase64($dataUrl, 'destinations');

                if ($stored) {
                    $this->mediaStorage->delete($existingImage->image_path);
                    $existingImage->update([
                        'image_path' => $stored['path'],
                    ]);
                }
            }
        }
    }

    /**
     * Process prices for new destination
     */
    protected function processPrices(Destination $destination, Request $request): void
    {
        if (!$request->filled('prices'))
            return;

        // Parse prices - can be JSON string or array
        $prices = $request->prices;
        if (is_string($prices)) {
            $prices = json_decode($prices, true) ?? [];
        }
        if (!is_array($prices)) {
            return;
        }

        foreach ($prices as $priceData) {
            // Support both 'label' and 'ticket_type' field names
            $label = $priceData['label'] ?? $priceData['ticket_type'] ?? '';
            $price = $priceData['price'] ?? 0;

            if (!empty($price) && !empty($label)) {
                $destination->prices()->create([
                    'category' => Str::slug($label) . '-' . Str::random(5),
                    'label' => $label,
                    'ticket_type' => $label,
                    'price' => $price,
                    'description' => $priceData['description'] ?? null,
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Update prices for existing destination
     */
    protected function updatePrices(Destination $destination, Request $request): void
    {
        if (!$request->has('prices'))
            return;

        $currentPriceIds = [];

        // Parse prices - can be JSON string or array
        $prices = $request->prices;
        if (is_string($prices)) {
            $prices = json_decode($prices, true) ?? [];
        }
        if (!is_array($prices)) {
            return;
        }

        foreach ($prices as $priceData) {
            // Support both 'label' and 'ticket_type' field names
            $label = $priceData['label'] ?? $priceData['ticket_type'] ?? '';
            $price = $priceData['price'] ?? 0;

            if (empty($label) || empty($price)) {
                continue;
            }

            $priceAttributes = [
                'label' => $label,
                'ticket_type' => $label,
                'price' => $price,
                'description' => $priceData['description'] ?? null,
                'is_active' => true,
            ];

            if (isset($priceData['id']) && $priceData['id']) {
                $existingPrice = $destination->prices()->find($priceData['id']);
                if ($existingPrice) {
                    $existingPrice->update($priceAttributes);
                    $currentPriceIds[] = $existingPrice->id;
                }
            } else {
                $priceAttributes['category'] = Str::slug($label) . '-' . Str::random(5);
                $newPrice = $destination->prices()->create($priceAttributes);
                $currentPriceIds[] = $newPrice->id;
            }
        }

        $destination->prices()->whereNotIn('id', $currentPriceIds)->delete();
    }

    /**
     * Duplicate a destination with images and prices
     */
    public function duplicateDestination(Destination $destination): Destination
    {
        $newDestination = $destination->replicate();
        $newDestination->name = $destination->name . ' (Salinan)';
        $newDestination->slug = $this->generateUniqueSlug($newDestination->name);
        $newDestination->is_active = true;
        $newDestination->created_at = now();
        $newDestination->updated_at = now();
        $newDestination->save();

        foreach ($destination->images as $image) {
            $newDestination->images()->create([
                'image_path' => $this->duplicateImageFile($image->image_path),
                'is_primary' => $image->is_primary,
                'sort_order' => $image->sort_order,
            ]);
        }

        foreach ($destination->allPrices as $price) {
            $newDestination->prices()->create([
                'category' => $price->category,
                'label' => $price->label,
                'price' => $price->price,
                'description' => $price->description,
                'is_active' => $price->is_active,
            ]);
        }

        return $newDestination;
    }

    /**
     * Copy an image object so the duplicate owns its own file.
     * Falls back to sharing the original key when the copy fails.
     */
    protected function duplicateImageFile(?string $imagePath): ?string
    {
        if (!$imagePath || str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }

        try {
            $contents = $this->mediaStorage->get($imagePath);
            $extension = pathinfo($imagePath, PATHINFO_EXTENSION) ?: 'jpg';
            $newPath = 'destinations/' . time() . '_' . uniqid() . '.' . $extension;

            return $this->mediaStorage->put($newPath, $contents);
        } catch (\Throwable $e) {
            return $imagePath;
        }
    }

    /**
     * Generate unique slug
     */
    public function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;

        while (
            Destination::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn($query, $ignoreId) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $originalSlug . '-' . $count++;
        }

        return $slug;
    }
}
