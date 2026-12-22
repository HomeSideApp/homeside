<?php

namespace App\Http\Requests\Concerns;

use App\Services\Ai\AiProviderCapabilityValidator;
use HomeSide\AiAgents\Models\AiProvider;
use Illuminate\Validation\Validator;

/**
 * Adds the module/capability compatibility rule to every provider write request.
 */
trait ValidatesProviderCapabilities
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $provider = $this->route('provider');
            $existing = $provider instanceof AiProvider ? $provider : null;

            $errors = app(AiProviderCapabilityValidator::class)->providerErrors($this->all(), $existing);

            foreach ($errors as $field => $messages) {
                foreach ($messages as $message) {
                    $validator->errors()->add($field, $message);
                }
            }
        });
    }
}
