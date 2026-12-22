<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeaveHouseholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('leave', $this->route('household')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
