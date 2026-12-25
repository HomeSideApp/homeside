<?php

namespace Tests\Unit\Inventory;

use App\Services\Inventory\QrCodeGenerator;
use BaconQrCode\Exception\InvalidArgumentException;
use Tests\TestCase;

class QrCodeGeneratorTest extends TestCase
{
    public function test_svg_returns_an_svg_document_with_the_requested_size(): void
    {
        $svg = $this->generator()->svg('HS-INV-0001', 240);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('width="240"', $svg);
        $this->assertStringContainsString('height="240"', $svg);
        $this->assertStringContainsString('viewBox="0 0 240 240"', $svg);
    }

    public function test_data_uri_wraps_the_svg_payload(): void
    {
        $uri = $this->generator()->dataUri('homeside://inv/HS-INV-0001', 120);

        $prefix = 'data:image/svg+xml;base64,';
        $this->assertStringStartsWith($prefix, $uri);

        $decoded = base64_decode(substr($uri, strlen($prefix)), true);
        $this->assertIsString($decoded);
        $this->assertStringContainsString('<svg', $decoded);
        $this->assertStringContainsString('width="120"', $decoded);
    }

    public function test_payloads_use_the_homeside_uri_scheme(): void
    {
        $generator = $this->generator();

        $this->assertSame('homeside://inv/HS-INV-0001', $generator->itemPayload('HS-INV-0001'));
        $this->assertSame('homeside://loc/LOC-HOM-01', $generator->locationPayload('LOC-HOM-01'));
    }

    public function test_different_payloads_produce_different_svg_documents(): void
    {
        $generator = $this->generator();

        $this->assertNotSame(
            $generator->svg('homeside://inv/HS-INV-0001'),
            $generator->svg('homeside://loc/LOC-HOM-01'),
        );
    }

    public function test_empty_payload_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->generator()->svg('');
    }

    private function generator(): QrCodeGenerator
    {
        return app(QrCodeGenerator::class);
    }
}
