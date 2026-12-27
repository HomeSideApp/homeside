<?php

namespace App\Actions\ShoppingLists;

use App\Models\ListItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;

/**
 * Updates a list item, resizing and converting any uploaded image to WebP.
 */
final class UpdateListItem
{
    /**
     * @param  ListItem  $item  The item to update
     * @param  array<string, mixed>  $data  The item attributes
     * @return ListItem The ListItem value.
     */
    public function execute(ListItem $item, array $data): ListItem
    {
        if (isset($data['image_url']) && $data['image_url'] instanceof UploadedFile) {
            $path = Image::fromUpload($data['image_url'])
                // Phones record rotation in EXIF.
                ->orient()
                // Proportional fit inside 1024x1024. `resize(1024)` forced the
                // width and left the height alone: a 3000x4000 portrait photo
                // came out as 1024x4000 — squashed, and still half a megabyte.
                ->scale(1024, 1024)
                ->toWebp()
                ->quality(80)
                ->store('list-items/'.$item->list_id, 'local');

            if ($path) {
                $this->deleteStoredImage($item);
                $data['image_url'] = $path;
            } else {
                unset($data['image_url']);
            }
        } elseif (array_key_exists('image_url', $data) && $data['image_url'] === null) {
            $this->deleteStoredImage($item);
            $data['image_url'] = null;
        }

        $wasChecked = (bool) $item->is_checked;

        if (array_key_exists('is_checked', $data)) {
            $isChecked = (bool) $data['is_checked'];

            if ($isChecked && ! $wasChecked) {
                // Set before `update()` so `save()` persists it in the same write and
                // bumps `updated_at`, which the offline delta cursor orders by.
                $item->checked_at = now();
            } elseif (! $isChecked) {
                $item->checked_at = null;
            }
        }

        $item->update($data);

        $item->refresh();

        return $item->load('product.category', 'store', 'category', 'addedByUser');
    }

    /**
     * Delete the image file currently stored for the item, if any.
     */
    private function deleteStoredImage(ListItem $item): void
    {
        if ($item->image_url && Storage::disk('local')->exists($item->image_url)) {
            Storage::disk('local')->delete($item->image_url);
        }
    }
}
