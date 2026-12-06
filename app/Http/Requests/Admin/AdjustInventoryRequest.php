<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdjustInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_inventory') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'quantity_delta' => ['required', 'integer', 'between:-4294967295,4294967295', 'not_in:0'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
