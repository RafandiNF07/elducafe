<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPegawai() === true;
    }

    public function rules(): array
    {
        return [
            'table_number' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'table_number.required' => 'Nomor meja wajib diisi.',
            'table_number.integer' => 'Nomor meja harus berupa bilangan bulat.',
            'table_number.min' => 'Nomor meja harus lebih dari nol.',
        ];
    }
}
