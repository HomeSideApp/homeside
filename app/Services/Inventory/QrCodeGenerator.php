<?php

namespace App\Services\Inventory;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Generates server-side QR codes as SVG documents for inventory labels.
 */
final class QrCodeGenerator
{
    /**
     * Render the payload as an SVG document.
     */
    public function svg(string $payload, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(max(1, $size)),
            new SvgImageBackEnd,
        );

        return new Writer($renderer)->writeString($payload);
    }

    /**
     * Render the payload as an SVG data URI.
     */
    public function dataUri(string $payload, int $size = 240): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($payload, $size));
    }

    /**
     * Build the deep-link payload for an inventory item code.
     */
    public function itemPayload(string $code): string
    {
        return 'homeside://inv/'.$code;
    }

    /**
     * Build the deep-link payload for a location code.
     */
    public function locationPayload(string $code): string
    {
        return 'homeside://loc/'.$code;
    }
}
