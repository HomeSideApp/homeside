<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Resolutores de conflictos de sincronización
    |--------------------------------------------------------------------------
    |
    | Un dispositivo sin conexión edita una copia, encola la escritura y la
    | empuja más tarde. Cuando la fila del servidor ya cambió, la respuesta por
    | defecto es `409 stale_write` con la fila viva, y el usuario resuelve el
    | conflicto a mano: eso sigue siendo el comportamiento de este proyecto y
    | esta lista vacía es lo que lo mantiene así.
    |
    | El host registra un resolver por entidad (clave de entidad => clase que
    | implementa App\Contracts\SyncConflictResolver o null). Una entidad sin
    | entrada, o con null, conserva el 409 manual. El resolver sólo se consulta
    | cuando la escritura ya sería rechazada por obsoleta: una escritura sobre la
    | versión actual de la fila nunca pasa por él.
    |
    | Claves de entidad disponibles: 'list_item' y 'economic_transaction'.
    |
    | Ejemplo (gana siempre la última escritura, pisando en silencio lo que el
    | otro dispositivo guardó): descomentar para habilitarlo, es una decisión de
    | producto, no un valor por defecto.
    |
    | 'conflict_resolvers' => [
    |     'list_item' => App\Services\Sync\Resolvers\LastWriteWinsResolver::class,
    | ],
    |
    */

    'conflict_resolvers' => [],

];
