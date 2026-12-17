<?php

namespace Botble\Marketplace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportExternalOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $money = ['required', 'string', 'regex:/^(0|[1-9][0-9]{0,6})(\.[0-9]{1,2})?$/D'];
        return [
            'source' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'external_order_id' => ['required', 'string', 'max:100'],
            'vendor_url' => ['required', 'string', 'max:2048'],
            'currency' => ['required', 'string', 'in:' . cms_currency()->getDefaultCurrency()->title],
            // Accepted for old clients' idempotent replays; all external links use guest checkout.
            'require_customer_login' => ['sometimes', 'boolean'],
            'customer' => ['nullable', 'array:name,email,phone'],
            'customer.name' => ['nullable', 'string', 'max:120'],
            'customer.email' => ['nullable', 'email:rfc', 'max:190'],
            'customer.phone' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:external_item_id,name,quantity,unit_price'],
            'items.*.external_item_id' => ['nullable', 'string', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:250'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => [...$money, 'gt:0'],
            'shipping_amount' => $money,
            'tax_amount' => $money,
            'notes' => ['nullable', 'string', 'max:2000'],
            'vendor_id' => ['prohibited'], 'store_id' => ['prohibited'], 'customer_id' => ['prohibited'],
            'payment_status' => ['prohibited'], 'status' => ['prohibited'], 'total' => ['prohibited'],
        ];
    }
}
