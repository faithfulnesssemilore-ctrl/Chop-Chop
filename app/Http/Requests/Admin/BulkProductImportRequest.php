<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BulkProductImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_products') ?? false;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'products_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'images_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'images_zip' => ['required', 'file', 'mimes:zip', 'max:40960'],
        ];
    }
}
