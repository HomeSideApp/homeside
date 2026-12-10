<?php

namespace App\Services\Sync\Resolvers;

use App\Contracts\SyncConflictResolver;
use App\Data\Sync\SyncConflictContext;
use App\Data\Sync\SyncConflictResolution;
use Carbon\CarbonInterface;

/**
 * Un resolver de "gana la última escritura", disponible pero NO registrado.
 *
 * Compara la versión que la escritura declara (`If-Unmodified-Since` o
 * `updated_at`) con el `updated_at` de la fila viva: si la entrante es más nueva
 * gana y se aplica, y si no, la escritura sigue siendo un `409` manual.
 *
 * Habilitarlo es una decisión de producto, no un valor por defecto, porque
 * sobrescribe en silencio el cambio que el otro dispositivo ya guardó: el usuario
 * de esa copia pierde su edición sin ver el conflicto y sin poder fusionarla. El
 * proyecto entrega el mecanismo con el 409 manual como comportamiento y este
 * resolver existe sólo para que quien lo configure sepa exactamente qué acepta.
 *
 * Nota de encaje: el middleware de obsolescencia sólo consulta el resolver
 * cuando la fila viva es más nueva, así que registrarlo ahí nunca acepta nada.
 * Sirve para hosts que lo invoquen desde su propio camino de conflicto.
 */
final class LastWriteWinsResolver implements SyncConflictResolver
{
    /**
     * Apply the incoming write only when it is newer than the live row.
     *
     * @param  SyncConflictContext  $context  The live row, the incoming payload and the version it was based on.
     * @return SyncConflictResolution `accept()` when the incoming version is newer, `reject()` otherwise.
     */
    public function resolve(SyncConflictContext $context): SyncConflictResolution
    {
        $incoming = $context->version;

        if ($incoming === null) {
            // Sin versión declarada no hay nada que comparar: se mantiene el
            // conflicto manual en vez de adivinar cuál escritura es más nueva.
            return SyncConflictResolution::reject();
        }

        $live = $context->model->getAttribute('updated_at');

        if (! $live instanceof CarbonInterface) {
            // Una fila sin marca de tiempo no tiene versión que perder.
            return SyncConflictResolution::accept();
        }

        return $incoming->greaterThan($live)
            ? SyncConflictResolution::accept()
            : SyncConflictResolution::reject();
    }
}
