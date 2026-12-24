<?php

namespace App\Enums;

/**
 * Relationship between a private expense, its linked contact and external reimbursement.
 */
enum ContactRelation: string
{
    case Shared = 'shared';
    case Invitation = 'invitation';
}
