<?php

namespace App\Http\Requests;

use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPegawai() === true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('statusPembayaran') && $this->filled('payment_status')) {
            $this->merge(['statusPembayaran' => $this->payment_status]);
        }

        if (is_string($this->reason)) {
            $this->merge(['reason' => trim($this->reason)]);
        }
    }

    public function rules(): array
    {
        return [
            'statusPembayaran' => [
                'required',
                Rule::in([Transaksi::STATUS_BELUM_LUNAS, Transaksi::STATUS_LUNAS]),
            ],
            'payment_status' => ['nullable'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'statusPembayaran.required' => 'Status pembayaran wajib dipilih.',
            'statusPembayaran.in' => "Status pembayaran hanya boleh 'Belum Lunas' atau 'Lunas'.",
            'payment_status.required' => 'Status pembayaran wajib dipilih.',
            'payment_status.in' => "Status pembayaran hanya boleh 'Belum Lunas' atau 'Lunas'.",
            'reason.required' => 'Alasan perubahan wajib diisi.',
            'reason.string' => 'Alasan perubahan harus berupa teks.',
            'reason.min' => 'Alasan perubahan minimal 5 karakter.',
            'reason.max' => 'Alasan perubahan maksimal 255 karakter.',
        ];
    }
}
