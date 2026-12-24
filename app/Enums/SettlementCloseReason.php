<?php

namespace App\Enums;

/**
 * Why a household settlement cycle was closed.
 */
enum SettlementCloseReason: string
{
    case Manual = 'manual';
    case MemberLeft = 'member_left';
}
