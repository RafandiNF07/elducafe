<?php

namespace App\Http\Requests;

use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateTable', Transaksi::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('noMeja') && $this->filled('table_number')) {
            $this->merge(['noMeja' => $this->table_number]);
        }
    }

    public function rules(): array
    {
        return [
            'noMeja' => ['required', 'integer', 'min:1'],
            'table_number' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'noMeja.required' => 'Nomor meja wajib diisi.',
            'noMeja.integer' => 'Nomor meja harus berupa bilangan bulat.',
            'noMeja.min' => 'Nomor meja harus lebih dari nol.',
            'table_number.required' => 'Nomor meja wajib diisi.',
            'table_number.integer' => 'Nomor meja harus berupa bilangan bulat.',
            'table_number.min' => 'Nomor meja harus lebih dari nol.',
        ];
    }
}
