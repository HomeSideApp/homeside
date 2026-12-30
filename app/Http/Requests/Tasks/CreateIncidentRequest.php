<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;

final class CreateIncidentRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->incidentRules();
    }
}
