<?php

namespace App\Enums;

/**
 * Lifecycle states of an economic import.
 *
 * The three new terminal states exist so the surface can tell apart reasons a
 * ticket did not become reviewable on its own, instead of collapsing every one
 * of them into `failed`:
 *
 * - `OcrEmpty`: the offline layer read no text at all and the AI path was
 *   blocked by the plan gate, the recognition quota or a missing provider. The
 *   photo itself is the problem, or at least there was nothing to read.
 * - `AiUnavailable`: the offline layer did read text — so the photo was
 *   probably fine — but the AI path was blocked for the same reasons.
 * - `ConsentRequired`: the cloud provider is available and the receipt is
 *   waiting for the user's permission, not broken.
 *
 * Every other failure keeps `Failed`.
 */
enum EconomicImportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case ReadyForReview = 'ready_for_review';
    case OcrEmpty = 'ocr_empty';
    case AiUnavailable = 'ai_unavailable';
    case ConsentRequired = 'consent_required';
    case Failed = 'failed';
    case Confirmed = 'confirmed';
    case Discarded = 'discarded';

    /**
     * Estados terminales que dejan la importación esperando una decisión humana.
     *
     * `Failed` es un fallo real y los otros tres son motivos distintos por los que
     * el ticket no llegó a la revisión; los cuatro se resuelven igual —reintentando—
     * así que comparten el mismo trato en el reintento y en los contadores.
     *
     * @return list<self> Los estados desde los que se puede pedir otra pasada del análisis.
     */
    public static function retryableFailures(): array
    {
        return [
            self::Failed,
            self::OcrEmpty,
            self::ConsentRequired,
            self::AiUnavailable,
        ];
    }

    /**
     * Indica si la importación quedó en un fallo terminal que se puede reintentar.
     *
     * @return bool True cuando el estado es uno de los fallos terminales reintentables.
     */
    public function isRetryableFailure(): bool
    {
        return in_array($this, self::retryableFailures(), true);
    }
}
