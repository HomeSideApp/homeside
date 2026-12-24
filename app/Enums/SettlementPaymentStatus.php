<?php

namespace App\Enums;

/**
 * Payment state of a generated settlement transfer.
 */
enum SettlementPaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
}
