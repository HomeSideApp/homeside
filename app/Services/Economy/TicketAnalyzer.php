<?php

namespace App\Services\Economy;

use App\Contracts\ReceiptTextExtractor;
use App\Data\Economy\ReceiptAnalysisResultData;
use App\Exceptions\IncompleteAnalysisException;
use App\Services\Ai\CloudAiConsent;
use HomeSide\AiAgents\AiAgentManager;
use HomeSide\AiAgents\Execution\AiExecutionContextData;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Files\LocalImage;
use RuntimeException;

/**
 * The outcome of the free offline pass: what it read, and whether it read anything.
 *
 * A ticket with no text at all and a ticket whose text carries no legible total are
 * the same failure for the AI fallback but not for the user: the first one points at
 * the photo, the second one at the plan or the provider. Reporting both facts from the
 * single candidate walk keeps the caller from having to read the document twice.
 */
final readonly class OfflineTicketAnalysis
{
    /**
     * Create an offline analysis result value object.
     *
     * @param  ReceiptAnalysisResultData|null  $data  The structured data, or null when no candidate carried a legible total.
     * @param  bool  $readText  Whether at least one candidate carried enough characters to count as a real read.
     * @return void This constructor does not return a value.
     */
    public function __construct(
        public ?ReceiptAnalysisResultData $data,
        public bool $readText,
    ) {}
}

/**
 * Contains structured receipt data and the identifier of the recorded AI run.
 */
final readonly class TicketAnalysisResult
{
    /**
     * Create a ticket analysis result value object.
     *
     * @param  ReceiptAnalysisResultData  $data  The structured data extracted from the receipt.
     * @param  string  $runId  The identifier of the recorded AI execution.
     * @return void This constructor does not return a value.
     */
    public function __construct(
        public ReceiptAnalysisResultData $data,
        public string $runId,
    ) {}
}

class TicketAnalyzer
{
    /**
     * How many characters a candidate must carry before it counts as a real read.
     *
     * Tesseract does not return nothing on a photo without characters: it returns a
     * couple of stray glyphs ('a. >', 'ee —'). Those are not a read ticket.
     */
    private const MIN_READABLE_TEXT_LENGTH = 12;

    /**
     * Create a new ticket analyzer service instance.
     *
     * @param  AiAgentManager  $manager  The manager used to execute the configured economy agent.
     * @param  ReceiptTextExtractor  $textExtractor  The offline text reader used before the metered AI path.
     * @param  ReceiptTextParser  $textParser  The parser that turns offline text into structured data.
     * @return void This constructor does not return a value.
     */
    public function __construct(
        private readonly AiAgentManager $manager,
        private readonly ReceiptTextExtractor $textExtractor,
        private readonly ReceiptTextParser $textParser,
    ) {}

    /**
     * Analyze a receipt offline, without AI and without metering.
     *
     * This is the free first pass of the import: the rendered document is read with the
     * offline OCR layer and parsed into the same structured data the AI path returns. The
     * analyzer never meters here and never knows about credits; the caller decides whether
     * an unreadable ticket is worth a metered AI attempt.
     *
     * No single recognition setup wins on real tickets, so the extractor reports several
     * language and preprocessing variants and only ranks them by a cheap score. The final
     * decision is taken here: the candidates are parsed in order and the first one the
     * parser can turn into a receipt with an amount wins. That is what stops a longer but
     * misread variant from beating a shorter one that carries the real total.
     *
     * @param  string  $absolutePath  Absolute path of the derived document image.
     * @return ReceiptAnalysisResultData|null The structured data, or null when the offline layer cannot read a total.
     */
    public function analyzeDeterministically(string $absolutePath): ?ReceiptAnalysisResultData
    {
        return $this->readOffline($absolutePath)->data;
    }

    /**
     * Analyze a receipt offline and report whether the offline layer read any text at all.
     *
     * The candidate walk happens once: every candidate is inspected while it is parsed, so
     * knowing that the OCR saw nothing never costs a second recognition pass. The caller
     * uses the distinction to say whose problem an unusable ticket is — an empty read is
     * about the document, a read without a legible total is about the AI fallback.
     *
     * @param  string  $absolutePath  Absolute path of the derived document image.
     * @return OfflineTicketAnalysis The parsed data, when there is one, and whether any text was recognised.
     */
    public function readOffline(string $absolutePath): OfflineTicketAnalysis
    {
        $readText = false;

        foreach ($this->textExtractor->candidates($absolutePath) as $candidate) {
            // Short noise is not text: a photo without characters yields a few stray glyphs.
            if (mb_strlen(trim($candidate->text)) >= self::MIN_READABLE_TEXT_LENGTH) {
                $readText = true;
            }

            $result = $this->textParser->parse($candidate->text);

            if ($result !== null) {
                return new OfflineTicketAnalysis(data: $result, readText: true);
            }
        }

        return new OfflineTicketAnalysis(data: null, readText: $readText);
    }

    /**
     * Refuse to send a receipt to a provider that is not on the user's own server
     * until that user has said yes.
     *
     * A receipt is analysed by a background job after an upload that never says
     * "AI", so this is the case the permission exists for. The rule itself lives
     * in the shared CloudAiConsent guard; this module only names itself.
     */
    private function assertCloudConsent(AiExecutionContextData $context): void
    {
        app(CloudAiConsent::class)->assertGranted('economy', $context);
    }

    /**
     * Analyze a receipt through the AI execution layer and return structured economic data.
     *
     * @param  string  $disk  The filesystem disk containing the source document.
     * @param  string  $storedPath  The document path on the selected filesystem disk.
     * @param  string|null  $mimeType  The source document MIME type, when known.
     * @param  array<string, bool>  $sections  The optional receipt sections requested by the user.
     * @param  AiExecutionContextData  $context  The user and household context used to resolve the AI provider.
     * @return TicketAnalysisResult The extracted structured receipt data and recorded run identifier.
     *
     * @throws RuntimeException When no AI provider is configured or provider execution fails.
     * @throws IncompleteAnalysisException When the response is not structured or omits the receipt total.
     */
    public function analyze(
        string $disk,
        string $storedPath,
        ?string $mimeType,
        array $sections,
        AiExecutionContextData $context,
    ): TicketAnalysisResult {
        $absolutePath = Storage::disk($disk)->path($storedPath);

        // Antes de mandar nada: ¿este ticket puede salir del servidor?
        $this->assertCloudConsent($context);

        $result = $this->manager->run(
            agentKey: 'economy.ticket_analyzer',
            context: $context,
            userMessage: $this->buildUserMessage($sections),
            attachments: [new LocalImage($absolutePath, $mimeType ?? 'image/jpeg')],
        );

        $data = json_decode($result->reply, true);

        if (! is_array($data) || ! $result->structured) {
            throw new IncompleteAnalysisException(__('app.economy.analysis.incomplete_response'));
        }

        if (empty($data['amount'])) {
            throw new IncompleteAnalysisException(__('app.economy.analysis.missing_amount'));
        }

        return new TicketAnalysisResult(
            data: ReceiptAnalysisResultData::fromArray($data),
            runId: $result->runId,
        );
    }

    /**
     * Build the localized extraction request sent to the receipt analysis agent.
     *
     * @param  array<string, bool>  $sections  The optional receipt sections requested by the user.
     * @return string The localized user prompt describing the fields to extract.
     */
    public function buildUserMessage(array $sections): string
    {
        // The title is always requested, not gated behind a section: the review step refuses to
        // save a movement without one, so the agent must always propose it.
        $requested = [
            __('app.economy.ai.title'),
            __('app.economy.ai.total'),
            __('app.economy.ai.currency'),
        ];
        if ($sections['place'] ?? false) {
            $requested[] = __('app.economy.ai.place');
        }
        if ($sections['date'] ?? false) {
            $requested[] = __('app.economy.ai.date');
        }
        if ($sections['items'] ?? false) {
            $requested[] = __('app.economy.ai.items');
        }
        if ($sections['taxes'] ?? false) {
            $requested[] = __('app.economy.ai.taxes');
        }

        return __('app.economy.ai.prompt', ['fields' => implode(', ', $requested)]);
    }
}
