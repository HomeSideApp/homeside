<?php

namespace App\Actions\Tasks;

use App\Models\TaskTemplate;
use App\Models\User;
use App\Services\Tasks\TasksGuard;

final class DeleteTaskTemplate
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(TaskTemplate $template, User $actor): void
    {
        $this->guard->assertWrite($actor, $template->household_id);
        $template->delete();
    }
}
