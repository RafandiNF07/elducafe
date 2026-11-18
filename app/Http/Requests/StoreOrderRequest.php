<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPegawai() === true;
    }

    public function rules(): array
    {
        return [
            'table_number' => ['required', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', Rule::exists('menus', 'id')->withoutTrashed()],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'pay_now' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'table_number.required' => 'Nomor meja wajib diisi.',
            'table_number.integer' => 'Nomor meja harus berupa bilangan bulat.',
            'table_number.min' => 'Nomor meja harus lebih dari nol.',
            'items.required' => 'Pesanan harus memiliki minimal satu item.',
            'items.array' => 'Format pesanan tidak valid.',
            'items.min' => 'Pesanan harus memiliki minimal satu item.',
            'items.*.menu_id.required' => 'Menu wajib dipilih.',
            'items.*.menu_id.integer' => 'Menu tidak valid.',
            'items.*.menu_id.exists' => 'Menu tidak ditemukan.',
            'items.*.quantity.required' => 'Jumlah wajib diisi.',
            'items.*.quantity.integer' => 'Jumlah harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Jumlah harus lebih dari nol.',
            'pay_now.boolean' => 'Pilihan pembayaran tidak valid.',
        ];
    }
}
