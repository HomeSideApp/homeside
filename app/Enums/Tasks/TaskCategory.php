<?php

namespace App\Enums\Tasks;

/**
 * Household task category.
 */
enum TaskCategory: string
{
    case Cleaning = 'cleaning';
    case Organization = 'organization';
    case Garden = 'garden';
    case Pets = 'pets';
    case Maintenance = 'maintenance';
    case Repairs = 'repairs';
    case Administration = 'administration';
}
