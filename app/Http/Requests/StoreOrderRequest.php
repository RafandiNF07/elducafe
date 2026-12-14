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

    protected function prepareForValidation(): void
    {
        if (! $this->filled('noMeja') && $this->filled('table_number')) {
            $this->merge(['noMeja' => $this->table_number]);
        }

        if ($this->filled('items') && is_array($this->items)) {
            $items = collect($this->items)->map(function ($item) {
                if (! is_array($item)) {
                    return $item;
                }

                $mapped = $item;

                if (! isset($mapped['idMenu']) && isset($mapped['menu_id'])) {
                    $mapped['idMenu'] = $mapped['menu_id'];
                }

                if (! isset($mapped['jumlah']) && isset($mapped['quantity'])) {
                    $mapped['jumlah'] = $mapped['quantity'];
                }

                return $mapped;
            })->all();

            $this->merge(['items' => $items]);
        }
    }

    public function rules(): array
    {
        return [
            'noMeja' => ['required', 'integer', 'min:1'],
            'table_number' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.idMenu' => ['required', 'integer', Rule::exists('menu', 'idMenu')->withoutTrashed('deletedAt')],
            'items.*.menu_id' => ['nullable', 'integer'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'pay_now' => ['sometimes', 'boolean'],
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
            'items.required' => 'Pesanan harus memiliki minimal satu item.',
            'items.array' => 'Format pesanan tidak valid.',
            'items.min' => 'Pesanan harus memiliki minimal satu item.',
            'items.*.idMenu.required' => 'Menu wajib dipilih.',
            'items.*.idMenu.integer' => 'Menu tidak valid.',
            'items.*.idMenu.exists' => 'Menu tidak ditemukan.',
            'items.*.menu_id.required' => 'Menu wajib dipilih.',
            'items.*.menu_id.integer' => 'Menu tidak valid.',
            'items.*.menu_id.exists' => 'Menu tidak ditemukan.',
            'items.*.jumlah.required' => 'Jumlah wajib diisi.',
            'items.*.jumlah.integer' => 'Jumlah harus berupa bilangan bulat.',
            'items.*.jumlah.min' => 'Jumlah harus lebih dari nol.',
            'items.*.quantity.required' => 'Jumlah wajib diisi.',
            'items.*.quantity.integer' => 'Jumlah harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Jumlah harus lebih dari nol.',
            'pay_now.boolean' => 'Pilihan pembayaran tidak valid.',
        ];
    }
}
