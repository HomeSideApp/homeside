<?php

namespace App\Enums\Inventory;

/**
 * Physical type of a storage location.
 */
enum InventoryLocationType: string
{
    case Home = 'home';
    case Floor = 'floor';
    case Room = 'room';
    case Cupboard = 'cupboard';
    case Shelf = 'shelf';
    case Tray = 'tray';
    case Drawer = 'drawer';
    case Box = 'box';
    case Garage = 'garage';
    case Storage = 'storage';
    case Custom = 'custom';

    /**
     * Get the three-letter abbreviation used in location QR codes.
     */
    public function abbreviation(): string
    {
        return match ($this) {
            self::Home => 'HOM',
            self::Floor => 'FLO',
            self::Room => 'ROO',
            self::Cupboard => 'CUP',
            self::Shelf => 'SHE',
            self::Tray => 'TRA',
            self::Drawer => 'DRA',
            self::Box => 'BOX',
            self::Garage => 'GAR',
            self::Storage => 'STO',
            self::Custom => 'CUS',
        };
    }
}
