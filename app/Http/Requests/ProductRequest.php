<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validate product creation / update requests.
 */
class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'sku' => 'SKU',
            'price_xof' => 'prix de vente',
            'purchase_price_xof' => 'prix d\'achat',
            'category_id' => 'catégorie',
            'unit_id' => 'unité de mesure',
            'quantity' => 'quantité',
            'min_stock' => 'stock minimum',
        ];
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('patch');
        $routeParam = $this->route('product');
        $productId = $routeParam instanceof Model ? $routeParam->getKey() : $routeParam;

        return [
            'name' => $isPatch ? ['sometimes', 'string', 'max:255'] : ['required', 'string', 'max:255'],
            'sku' => $isPatch
                ? ['sometimes', 'string', 'max:100', Rule::unique('products', 'sku')->where('company_id', TenantContext::getCompanyId())->ignore($productId)]
                : ['required', 'string', 'max:100', Rule::unique('products', 'sku')->where('company_id', TenantContext::getCompanyId())->ignore($productId)],
            'price_xof' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'cost_price_xof' => ['nullable', 'integer', 'min:0'],
            'purchase_price_xof' => ['nullable', 'integer', 'min:0'],
            'wholesale_price_xof' => ['nullable', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('company_id', TenantContext::getCompanyId())],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('company_id', TenantContext::getCompanyId())],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('price') && ! $this->has('price_xof')) {
            $this->merge([
                'price_xof' => (int) $this->input('price'),
            ]);
        }
    }

    protected function withValidator(Validator $validator): void
    {
        if ($this->isMethod('patch')) {
            return;
        }

        $validator->after(function ($validator) {
            $data = $validator->getData();
            $hasPriceXof = isset($data['price_xof']) && $data['price_xof'] !== '' && $data['price_xof'] !== null;
            $hasPrice = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null;

            if (! $hasPriceXof && ! $hasPrice) {
                $validator->errors()->add('price_xof', 'Le prix de vente est requis.');
                $validator->errors()->add('price', 'Le prix de vente est requis.');
            }
        });
    }
}
