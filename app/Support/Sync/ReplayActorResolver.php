<?php

namespace App\Support\Sync;

use App\Models\User;
use HomeSide\SyncServer\Contracts\ReplayAuthenticator;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Resuelve `--as` a un usuario del host para re-ejecutar una operación.
 *
 * El paquete no conoce el modelo de usuario: este resolvedor es el puente. Se
 * acepta el id o el email, porque en la consola lo natural es escribir el email.
 */
final class ReplayActorResolver implements ReplayAuthenticator
{
    public function resolve(string $identifier): ?Authenticatable
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return null;
        }

        return User::query()
            ->where('id', $identifier)
            ->orWhere('email', $identifier)
            ->first();
    }
}
