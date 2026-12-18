<?php

namespace App\Http\Requests;

use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateStatus', Transaksi::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('statusPembayaran') && $this->filled('payment_status')) {
            $this->merge(['statusPembayaran' => $this->payment_status]);
        }
    }

    public function rules(): array
    {
        return [
            'statusPembayaran' => [
                'required',
                Rule::in([Transaksi::STATUS_LUNAS]),
            ],
            'payment_status' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'statusPembayaran.required' => 'Status pembayaran wajib dipilih.',
            'statusPembayaran.in' => "Status pembayaran hanya dapat diubah menjadi 'Lunas'.",
            'payment_status.required' => 'Status pembayaran wajib dipilih.',
            'payment_status.in' => "Status pembayaran hanya dapat diubah menjadi 'Lunas'.",
        ];
    }
}
