<?php

namespace Tests\Unit\Economy;

use App\Contracts\ReceiptTextExtractor;
use App\Data\Economy\ReceiptTextData;
use App\Services\Economy\ReceiptTextParser;
use App\Services\Economy\TicketAnalyzer;
use HomeSide\AiAgents\AiAgentManager;
use LogicException;
use Tests\TestCase;

/**
 * Pins who owns the final decision of the offline layer: the parser, not the extractor.
 *
 * The extractor can only order the recognised variants by a cheap score — it must not
 * parse. Turning the candidates into structured data, and refusing the ones without a
 * readable amount, is the analyzer's job. These tests bind a stub extractor that throws
 * when the single-candidate `extract()` path is used, so "the analyzer walked the
 * candidates" is asserted as a fact rather than inferred from the result.
 */
class TicketAnalyzerDeterministicTest extends TestCase
{
    /**
     * Noise without any total label: long, but unparseable.
     */
    private const NOISY_TEXT = <<<'TEXT'
    le Restaurant n'accepte plus les CHEQUES
    Merci de votre visite, A bientot
    TYAS 20,00 7 6WE
    TUR 16,00 GE
    VERE POUILL 14,08
    CHATEAU FILET GRILLE 856,00
    TEXT;

    /**
     * Real-looking text without any legible amount: readable, but not parseable.
     */
    private const UNPARSEABLE_TEXT = "HARRODS\nAMOUNT DUE";

    /**
     * The measured Avenue total, in the shape Tesseract actually returned.
     */
    private const AVENUE_TOTAL_TEXT = <<<'TEXT'
    41. Ave MA
    Ll ei 7 mon
    table : 141
    TOTAL TTE2 135,00 [
    Merci de votre visite,
    TEXT;

    public function test_it_skips_a_longer_candidate_the_parser_cannot_turn_into_an_amount(): void
    {
        $analyzer = $this->analyzer([
            $this->candidate(self::NOISY_TEXT, 'spa', 'raw_1x'),
            $this->candidate(self::AVENUE_TOTAL_TEXT, 'spa', 'grayscale_2x'),
        ]);

        $result = $analyzer->analyzeDeterministically('/tmp/receipt.jpg');

        $this->assertNotNull($result, 'A candidate with a readable amount resolves the ticket offline.');
        $this->assertSame(13500, $result->amount_minor);
        $this->assertSame('41. Ave MA', $result->title);
    }

    public function test_it_falls_through_every_candidate_before_giving_up(): void
    {
        $analyzer = $this->analyzer([
            $this->candidate(self::NOISY_TEXT, 'spa', 'raw_1x'),
            $this->candidate(self::NOISY_TEXT, 'eng', 'raw_1x'),
            $this->candidate(self::AVENUE_TOTAL_TEXT, 'eng', 'grayscale_2x'),
        ]);

        $this->assertSame(13500, $analyzer->analyzeDeterministically('/tmp/receipt.jpg')?->amount_minor);
    }

    public function test_it_returns_null_when_no_candidate_carries_a_readable_amount(): void
    {
        $analyzer = $this->analyzer([
            $this->candidate(self::NOISY_TEXT, 'spa', 'raw_1x'),
            $this->candidate("HARRODS\n87-135 BROMPTON ROAD\nAMOUNT DUE", 'eng', 'raw_1x'),
        ]);

        $this->assertNull(
            $analyzer->analyzeDeterministically('/tmp/receipt.jpg'),
            'A receipt without a legible amount must fall back to the metered AI path.'
        );
    }

    public function test_it_returns_null_when_the_extractor_yields_no_candidates(): void
    {
        $this->assertNull($this->analyzer([])->analyzeDeterministically('/tmp/receipt.jpg'));
    }

    public function test_it_reports_recognised_text_when_no_candidate_carries_an_amount(): void
    {
        $analyzer = $this->analyzer([
            $this->candidate("HARRODS\n87-135 BROMPTON ROAD\nAMOUNT DUE", 'eng', 'raw_1x'),
        ]);

        $analysis = $analyzer->readOffline('/tmp/receipt.jpg');

        $this->assertNull($analysis->data);
        $this->assertTrue(
            $analysis->readText,
            'El OCR sí leyó texto: el ticket estaba bien y lo que falló fue el total o la IA.'
        );
    }

    public function test_it_reports_an_empty_read_when_the_extractor_yields_no_candidates(): void
    {
        $analysis = $this->analyzer([])->readOffline('/tmp/receipt.jpg');

        $this->assertNull($analysis->data);
        $this->assertFalse($analysis->readText, 'Sin candidatos el OCR no leyó nada en absoluto.');
    }

    public function test_it_treats_a_blank_candidate_as_an_empty_read(): void
    {
        $analysis = $this->analyzer([
            $this->candidate("   \n\t \n", 'spa', 'raw_1x'),
        ])->readOffline('/tmp/receipt.jpg');

        $this->assertFalse($analysis->readText, 'Texto en blanco no es texto leído.');
    }

    /**
     * A photo without characters makes Tesseract emit a couple of stray glyphs.
     *
     * Those glyphs are not a read ticket: counting them as text blames the AI for
     * a photo the offline layer never actually read.
     */
    public function test_it_treats_tesseract_noise_from_a_characterless_photo_as_an_empty_read(): void
    {
        $analysis = $this->analyzer([
            $this->candidate('a. >', 'spa', 'raw_1x'),
            $this->candidate('ee —', 'eng', 'raw_1x'),
            $this->candidate("  |.\t\n", 'spa', 'grayscale_2x'),
        ])->readOffline('/tmp/receipt.jpg');

        $this->assertNull($analysis->data);
        $this->assertFalse(
            $analysis->readText,
            'Ruido de unos pocos glifos no es texto leído: la foto no tenía caracteres.'
        );
    }

    public function test_it_counts_twelve_characters_as_text_read_but_not_eleven(): void
    {
        $short = $this->analyzer([
            $this->candidate(str_repeat('X', 11), 'spa', 'raw_1x'),
        ])->readOffline('/tmp/receipt.jpg');

        $long = $this->analyzer([
            $this->candidate(str_repeat('X', 12), 'spa', 'raw_1x'),
        ])->readOffline('/tmp/receipt.jpg');

        $this->assertFalse($short->readText, 'Once caracteres siguen siendo ruido del OCR.');
        $this->assertTrue($long->readText, 'Doce caracteres ya es una lectura real del ticket.');
    }

    public function test_it_reads_the_document_only_once_to_know_both_facts(): void
    {
        $extractor = $this->countingExtractor([
            $this->candidate(self::UNPARSEABLE_TEXT, 'eng', 'raw_1x'),
            $this->candidate(self::UNPARSEABLE_TEXT, 'spa', 'raw_1x'),
        ]);

        $analysis = (new TicketAnalyzer(
            $this->mock(AiAgentManager::class),
            $extractor,
            new ReceiptTextParser,
        ))->readOffline('/tmp/receipt.jpg');

        $this->assertNull($analysis->data);
        $this->assertTrue($analysis->readText);
        $this->assertSame(
            1,
            $extractor->calls,
            'Saber si hubo texto no puede costar una segunda pasada de OCR.'
        );
    }

    /**
     * Build the analyzer over a stub extractor that only implements the candidate contract.
     *
     * @param  list<ReceiptTextData>  $candidates  The candidates the stub extractor reports.
     */
    private function analyzer(array $candidates): TicketAnalyzer
    {
        return new TicketAnalyzer(
            $this->mock(AiAgentManager::class),
            $this->extractor($candidates),
            new ReceiptTextParser,
        );
    }

    /**
     * Build a stub extractor that refuses the single-candidate shortcut.
     *
     * @param  list<ReceiptTextData>  $candidates  The candidates the stub extractor reports.
     */
    private function extractor(array $candidates): ReceiptTextExtractor
    {
        return new class($candidates) implements ReceiptTextExtractor
        {
            /**
             * @param  list<ReceiptTextData>  $candidates  The candidates the stub extractor reports.
             */
            public function __construct(private readonly array $candidates) {}

            public function candidates(string $absolutePath): array
            {
                return $this->candidates;
            }

            public function extract(string $absolutePath): ?ReceiptTextData
            {
                throw new LogicException('The analyzer must walk every candidate, not only the best one.');
            }
        };
    }

    /**
     * Build a stub extractor that counts how many times the document is walked.
     *
     * @param  list<ReceiptTextData>  $candidates  The candidates the stub extractor reports.
     */
    private function countingExtractor(array $candidates): ReceiptTextExtractor
    {
        return new class($candidates) implements ReceiptTextExtractor
        {
            public int $calls = 0;

            /**
             * @param  list<ReceiptTextData>  $candidates  The candidates the stub extractor reports.
             */
            public function __construct(private readonly array $candidates) {}

            public function candidates(string $absolutePath): array
            {
                $this->calls++;

                return $this->candidates;
            }

            public function extract(string $absolutePath): ?ReceiptTextData
            {
                return $this->candidates($absolutePath)[0] ?? null;
            }
        };
    }

    /**
     * Build one recognised variant.
     */
    private function candidate(string $text, string $language, string $variant): ReceiptTextData
    {
        return new ReceiptTextData(
            text: $text,
            engine: 'tesseract',
            variant: $variant,
            confidence: 72.0,
            language: $language,
        );
    }
}
