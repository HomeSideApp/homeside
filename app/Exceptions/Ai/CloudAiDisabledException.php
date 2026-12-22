<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

use RuntimeException;

/**
 * Cloud ticket analysis was disabled by the installation or household policy.
 *
 * Unlike missing user consent, this cannot be resolved from the profile: the
 * owner of the policy (platform admin or household admin) has to enable it.
 */
final class CloudAiDisabledException extends RuntimeException
{
    public const string INSTALLATION = 'installation';

    public const string HOUSEHOLD = 'household';

    public function __construct(
        public readonly string $reason,
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function installation(): self
    {
        return new self(
            reason: self::INSTALLATION,
            errorCode: 'ai_disabled_by_installation',
            message: __('app.economy.analysis.cloud_disabled_installation'),
        );
    }

    public static function household(): self
    {
        return new self(
            reason: self::HOUSEHOLD,
            errorCode: 'ai_disabled_by_household',
            message: __('app.economy.analysis.cloud_disabled_household'),
        );
    }
}
