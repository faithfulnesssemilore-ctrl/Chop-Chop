<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $productCode = $this->input('product_code');

        if (is_string($productCode)) {
            $productCode = Str::upper(trim($productCode));
            $this->merge(['product_code' => $productCode === '' ? null : $productCode]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('manage_products') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $hasVariants = $product instanceof Product && $product->variants()->exists();
        $priceRequirement = $hasVariants ? 'nullable' : 'required';
        $productCodeUnique = Rule::unique('products', 'product_code');
        if ($product instanceof Product) {
            $productCodeUnique->ignore($product->getKey());
        }

        return [
            'product_code' => ['nullable', 'string', 'max:100', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', $productCodeUnique],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => [$priceRequirement, 'numeric', 'decimal:0,2', 'min:0.01', 'max:42949672.95'],
            'stock_quantity' => [$priceRequirement, 'integer', 'min:0', 'max:4294967295'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'show_on_showcase' => ['nullable', 'boolean'],
            'showcase_priority' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'showcase_title' => ['nullable', 'string', 'max:255'],
            'showcase_description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
