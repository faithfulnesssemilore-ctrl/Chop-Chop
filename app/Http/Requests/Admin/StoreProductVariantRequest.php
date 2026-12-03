<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_products') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:100', 'unique:product_variants,sku'],
            'title' => ['required', 'string', 'max:255'],
            'attributes' => ['required', 'array'],
            'attributes.size' => ['nullable', 'string', 'max:100'],
            'attributes.slices' => ['nullable', 'integer', 'min:1'],
            'attributes.crust' => ['nullable', 'string', 'max:100'],
            'price_minor' => ['required', 'integer', 'min:1'],
            'compare_at_price_minor' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
