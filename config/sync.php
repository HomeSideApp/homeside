<?php

use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Http\Resources\ShoppingLists\ListItemResource;
use App\Models\EconomicTransaction;
use App\Models\ListItem;
use App\Services\Sync\Streams\EconomicTransactionStream;
use App\Services\Sync\Streams\HouseholdStream;
use App\Services\Sync\Streams\ListItemStream;
use App\Services\Sync\Streams\ShoppingListStream;
use App\Support\Sync\ReplayActorResolver;

return [

    /*
    |--------------------------------------------------------------------------
    | Feed de deltas
    |--------------------------------------------------------------------------
    |
    | `streams` es la lista de buckets del feed: cada uno aporta su consulta keyset
    | por `(updated_at, id)`, sus tombstones y el resource que serializa una fila.
    | El scope de visibilidad de cada stream se resuelve con el llamador de la
    | petición, así que el feed nunca publica una fila que el llamador no pueda
    | leer.
    |
    | `limit` es el tamaño de página por defecto cuando la petición no manda
    | `limit`; `max_limit` es el techo al que se recorta cualquier valor pedido.
    |
    */

    'changes' => [
        'streams' => [
            HouseholdStream::class,
            ShoppingListStream::class,
            ListItemStream::class,
            EconomicTransactionStream::class,
        ],
        'limit' => 500,
        'max_limit' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Lote de escrituras offline
    |--------------------------------------------------------------------------
    |
    | Un push re-ejecuta cada operación por el kernel HTTP, así que el lote corre
    | exactamente el middleware y las policies de una llamada directa.
    |
    | La frontera de seguridad es la allowlist de NOMBRES de ruta: la superficie de
    | escritura de las listas personales y de hogar, sus ítems, y las
    | transacciones de economía personal y de hogar. Todo lo demás se responde
    | `rejected` sin despacharse, así que nunca toca datos.
    |
    | `max_operations` es el techo de operaciones por lote: un lote más grande es
    | un error del cliente y se rechaza completo con 422.
    |
    */

    'push' => [
        'allowed_routes' => [
            // Listas personales y sus ítems.
            'api.v1.lists.store',
            'api.v1.lists.update',
            'api.v1.lists.destroy',
            'api.v1.lists.items.store',
            'api.v1.lists.items.quick-create',
            'api.v1.lists.items.update',
            'api.v1.lists.items.destroy',
            // Listas de hogar y sus ítems.
            'api.v1.households.lists.store',
            'api.v1.households.lists.update',
            'api.v1.households.lists.destroy',
            'api.v1.households.lists.items.store',
            'api.v1.households.lists.items.quick-create',
            'api.v1.households.lists.items.update',
            'api.v1.households.lists.items.destroy',
            // Transacciones de economía personal.
            'api.v1.economy.me.transactions.store',
            'api.v1.economy.me.transactions.update',
            'api.v1.economy.me.transactions.patch',
            'api.v1.economy.me.transactions.destroy',
            // Transacciones de economía de hogar.
            'api.v1.households.economy.transactions.store',
            'api.v1.households.economy.transactions.update',
            'api.v1.households.economy.transactions.patch',
            'api.v1.households.economy.transactions.destroy',
        ],
        'max_operations' => 50,

        /*
         * Código con el que se rechaza una operación cuya ruta no está en la
         * lista. 422: el lote llegó bien y lo que no se permite es esa operación,
         * así que el cliente puede marcar sólo esa fila.
         */
        'rejected_status' => 422,
    ],

    /*
    |--------------------------------------------------------------------------
    | Concurrencia optimista
    |--------------------------------------------------------------------------
    |
    | `targets` mapea el parámetro de ruta protegido a su modelo, al resource que
    | describe la fila viva en el `409` y a la clave de entidad con la que se
    | registra un resolver de conflictos.
    |
    */

    'not_stale' => [
        'targets' => [
            'item' => [
                'model' => ListItem::class,
                'resource' => ListItemResource::class,
                'entity' => 'list_item',
            ],
            'transaction' => [
                'model' => EconomicTransaction::class,
                'resource' => EconomicTransactionResource::class,
                'entity' => 'economic_transaction',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resolutores de conflictos
    |--------------------------------------------------------------------------
    |
    | Un dispositivo sin conexión edita una copia, encola la escritura y la
    | empuja más tarde. Cuando la fila del servidor ya cambió, la respuesta por
    | defecto es `409 stale_write` con la fila viva, y el usuario resuelve el
    | conflicto a mano: eso sigue siendo el comportamiento de este proyecto y
    | esta lista vacía es lo que lo mantiene así.
    |
    | El host registra un resolver por entidad (clave de entidad => clase que
    | implementa HomeSide\SyncServer\Contracts\SyncConflictResolver). Una entidad
    | sin entrada conserva el 409 manual. El resolver sólo se consulta cuando la
    | escritura ya sería rechazada por obsoleta: una escritura sobre la versión
    | actual de la fila nunca pasa por él.
    |
    | Claves de entidad disponibles: 'list_item' y 'economic_transaction'.
    |
    | Ejemplo (gana siempre la última escritura, pisando en silencio lo que el
    | otro dispositivo guardó): descomentar para habilitarlo, es una decisión de
    | producto, no un valor por defecto.
    |
    | 'conflict_resolvers' => [
    |     'list_item' => HomeSide\SyncServer\Resolvers\LastWriteWinsResolver::class,
    | ],
    |
    */

    'conflict_resolvers' => [],

    /*
    |--------------------------------------------------------------------------
    | Rutas del paquete
    |--------------------------------------------------------------------------
    |
    | Apagadas: la app monta sus propios endpoints (`api/v1/sync/changes` y
    | `api/v1/sync/push`) con el middleware y el permiso que ya publica.
    |
    */

    'routes' => [
        'enabled' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Idempotencia
    |--------------------------------------------------------------------------
    |
    | Cuántos segundos se guarda la respuesta de una escritura idempotente. Un
    | reintento con la misma `Idempotency-Key` y el mismo cuerpo dentro de esa
    | ventana reproduce la respuesta original en vez de ejecutar dos veces.
    | `conflict_status` es el código con el que se responde una misma clave con
    | otro contenido: 409, un conflicto del cliente y no una validación.
    |
    */

    'idempotency' => [
        'ttl' => 86400,
        'conflict_status' => 409,
    ],

    /*
    |--------------------------------------------------------------------------
    | Telemetría del protocolo
    |--------------------------------------------------------------------------
    |
    | Una fila por petición de sync (push y pull) en `sync_telemetry`, con la
    | identidad del cliente hasheada. Acá se enciende: el paquete la trae apagada
    | porque es observabilidad del host. El resumen se ve con `sync-telemetry` y
    | la retención se aplica con `sync:telemetry:prune`.
    |
    | Nunca rompe la sincronización: si la tabla falta o la base falla, la
    | escritura se reporta y el push/pull responde igual.
    |
    */

    'telemetry' => [
        'enabled' => (bool) env('SYNC_TELEMETRY_ENABLED', true),
        'ttl_days' => (int) env('SYNC_TELEMETRY_TTL_DAYS', 7),
        'bucket_minutes' => (int) env('SYNC_TELEMETRY_BUCKET_MINUTES', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Replay de operaciones capturadas
    |--------------------------------------------------------------------------
    |
    | `capture` guarda cada operación del lote (cuerpo incluido) para poder
    | reproducirla después. Es opt-in porque guarda datos del usuario.
    |
    | `enabled` habilita `sync:replay --apply`: un replay escribe de verdad. El
    | comando corre en consola, sin el token del dispositivo, así que hay que
    | decir como quién corre (`--as=`): lo resuelve el authenticator de abajo y
    | se coloca en el guard el tiempo del dispatch. Sin identidad, una ruta
    | protegida responde 401 — sólo sirve para rutas públicas.
    |
    */

    'replay' => [
        'capture' => (bool) env('SYNC_REPLAY_CAPTURE', true),
        'enabled' => (bool) env('SYNC_REPLAY_ENABLED', false),
        'ttl_days' => (int) env('SYNC_REPLAY_TTL_DAYS', 7),
        'max_bytes' => (int) env('SYNC_REPLAY_MAX_BYTES', 16384),
        'authenticator' => ReplayActorResolver::class,
        'guard' => 'sanctum',
    ],

];
