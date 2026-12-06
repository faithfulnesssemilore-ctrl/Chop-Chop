<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_products') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $variant = $this->route('variant');

        return [
            'sku' => ['required', 'string', 'max:100', Rule::unique('product_variants', 'sku')->ignore($variant?->id)],
            'title' => ['required', 'string', 'max:255'],
            'attributes' => ['required', 'array'],
            'attributes.size' => ['nullable', 'string', 'max:100'],
            'attributes.slices' => ['nullable', 'integer', 'min:1'],
            'attributes.crust' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:42949672.95'],
            'compare_at_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:42949672.95'],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
