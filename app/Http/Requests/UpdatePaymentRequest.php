<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPegawai() === true;
    }

    public function rules(): array
    {
        return [
            'payment_status' => [
                'required',
                Rule::in([Transaction::STATUS_BELUM_LUNAS, Transaction::STATUS_LUNAS]),
            ],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => is_string($this->reason) ? trim($this->reason) : $this->reason,
        ]);
    }

    public function messages(): array
    {
        return [
            'payment_status.required' => 'Status pembayaran wajib dipilih.',
            'payment_status.in' => "Status pembayaran hanya boleh 'Belum Lunas' atau 'Lunas'.",
            'reason.required' => 'Alasan perubahan wajib diisi.',
            'reason.string' => 'Alasan perubahan harus berupa teks.',
            'reason.min' => 'Alasan perubahan minimal 5 karakter.',
            'reason.max' => 'Alasan perubahan maksimal 255 karakter.',
        ];
    }
}
