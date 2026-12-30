<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use Illuminate\Validation\Validator;

final class StoreTaskRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->taskRules();
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validateTaskPayload($validator);
        }];
    }
}
