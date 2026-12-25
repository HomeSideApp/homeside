<?php

namespace App\Services\Inventory;

use App\Models\InventoryItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

/**
 * Normalizes uploaded inventory photos into webp files of at most 1024px.
 */
final class InventoryPhotoProcessor
{
    /**
     * @return array{disk: string, path: string, mime: string, size: int}
     */
    public function store(InventoryItem $item, UploadedFile $file): array
    {
        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/heic'], true)) {
            throw ValidationException::withMessages([
                'photo' => __('inventory.validation.photo_type'),
            ]);
        }

        try {
            $image = (new ImageManager(new Driver))->decodePath($file->getRealPath());
            $image->orient()->scaleDown(width: 1024, height: 1024);
            $encoded = (string) $image->encode(new WebpEncoder(quality: 82));
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'photo' => __('inventory.validation.photo_invalid'),
            ]);
        }

        $path = 'inventory/'.$item->household_id.'/'.$item->id.'/photos/'.Str::uuid().'.webp';
        Storage::disk('local')->put($path, $encoded);

        return [
            'disk' => 'local',
            'path' => $path,
            'mime' => 'image/webp',
            'size' => strlen($encoded),
        ];
    }
}
