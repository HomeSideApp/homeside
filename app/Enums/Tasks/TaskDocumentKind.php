<?php

namespace App\Enums\Tasks;

/**
 * Kind of document attached to a task or execution.
 */
enum TaskDocumentKind: string
{
    case Invoice = 'invoice';
    case Certificate = 'certificate';
    case Manual = 'manual';
    case Photo = 'photo';
    case Other = 'other';
}
