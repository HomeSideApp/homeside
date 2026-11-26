<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

use RuntimeException;

/**
 * The requested AI work would leave this server and the user has not allowed that yet.
 *
 * This is not a failure: it is a pending decision. Each module turns it into
 * its own "consent required" answer so the client can ask once and the user can
 * revoke the permission later from the profile surface.
 */
final class CloudAiConsentRequiredException extends RuntimeException
{
    public function __construct(
        public readonly string $providerName,
        public readonly string $privacyLevel,
    ) {
        parent::__construct(
            "Using AI here would send this data to [{$providerName}], "
            ."which runs on [{$privacyLevel}]. The user has not allowed that yet.",
        );
    }

    public static function forProvider(?string $name, ?string $level): self
    {
        return new self($name ?? 'an external provider', $level ?? 'unknown');
    }
}
