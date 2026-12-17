<?php

namespace App\Actions\ShoppingLists;

use App\Data\ShoppingLists\UpdateShoppingListData;
use App\Models\ShoppingList;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;

/**
 * Updates an existing shopping list (name, description, icon and cover).
 */
final class UpdateShoppingList
{
    /**
     * @param  ShoppingList  $list  The list to update
     * @param  UpdateShoppingListData  $data  The data for the update
     * @return ShoppingList The ShoppingList value.
     */
    public function execute(ShoppingList $list, UpdateShoppingListData $data): ShoppingList
    {
        $attributes = ['name' => $data->name];

        if ($data->updateDescription) {
            $attributes['description'] = $data->description;
        }

        if ($data->updateIcon) {
            $attributes['icon'] = $data->icon;
        }

        if ($data->coverImage !== null) {
            $path = Image::fromUpload($data->coverImage)
                ->orient()
                ->scale(1024, 1024)
                ->toWebp()
                ->quality(80)
                ->store('list-covers/'.$list->id, 'local');

            if (is_string($list->cover_image) && $list->cover_image !== '') {
                Storage::disk('local')->delete($list->cover_image);
            }

            $attributes['cover_image'] = $path;
        } elseif ($data->removeCover) {
            if (is_string($list->cover_image) && $list->cover_image !== '') {
                Storage::disk('local')->delete($list->cover_image);
            }

            $attributes['cover_image'] = null;
        }

        $list->update($attributes);

        $list->refresh();

        return $list;
    }
}
