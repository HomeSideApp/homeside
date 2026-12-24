<?php

namespace App\Enums;

/**
 * Reimbursement state of a private expense shared with an external contact.
 */
enum ReimbursementStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
}
