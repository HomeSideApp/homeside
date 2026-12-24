<?php

namespace App\Enums;

/**
 * Payment state of a shared economic expense.
 */
enum TransactionPaymentStatus: string
{
    case Paid = 'paid';
    case Pending = 'pending';
}
