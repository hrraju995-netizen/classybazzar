<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $raw = (string) $this->input('phone');
            // Convert Bengali digits (০-৯) to ASCII digits (0-9) while preserving multiple phone separators
            $normalized = strtr($raw, [
                '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
                '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
            ]);
            // Split on commas, slashes, semicolons, or whitespace to clean each phone number
            $parts = preg_split('/[,;\/|]+|\s{2,}/u', $normalized) ?: [$normalized];
            $cleanedParts = [];
            foreach ($parts as $part) {
                $digits = preg_replace('/\D/', '', (string) $part);
                $digits = preg_replace('/^88(?=01)/', '', (string) $digits);
                if ($digits !== '') {
                    $cleanedParts[] = $digits;
                }
            }

            $this->merge([
                'phone' => $cleanedParts !== [] ? implode(', ', array_unique($cleanedParts)) : trim($normalized),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'phone' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $first = trim(explode(',', (string) $value)[0] ?? '');
                    if (! preg_match('/^01[3-9]\d{8}$/', $first)) {
                        $fail('Enter a valid Bangladeshi mobile number (e.g. 01712345678).');
                    }
                },
            ],
            'email' => ['nullable', 'email', 'max:180'],
            'address' => ['required', 'string', 'max:500'],
            'shipping_area' => ['required', 'string', 'max:80'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_number' => ['nullable', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Your cart is empty.',
        ];
    }
}
