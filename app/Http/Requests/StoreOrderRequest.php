<?php

namespace App\Http\Requests;

use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('createOrder', Transaksi::class) ?? false;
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

                if (! array_key_exists('idMenu', $mapped) && array_key_exists('menu_id', $mapped)) {
                    $mapped['idMenu'] = $mapped['menu_id'];
                }

                if (! array_key_exists('jumlah', $mapped) && array_key_exists('quantity', $mapped)) {
                    $mapped['jumlah'] = $mapped['quantity'];
                }

                return $mapped;
            })->all();

            $this->merge(['items' => $items]);
        }
    }

    /**
     * Validasi item & jumlah pesanan dijalankan oleh Sistem::validasiPesanan() (SD-13, SD-17).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'noMeja' => ['required', 'integer', 'min:1'],
            'table_number' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'noMeja.required' => 'Nomor meja wajib diisi.',
            'noMeja.integer' => 'Nomor meja harus berupa bilangan bulat.',
            'noMeja.min' => 'Nomor meja harus lebih dari nol.',
            'table_number.required' => 'Nomor meja wajib diisi.',
            'table_number.integer' => 'Nomor meja harus berupa bilangan bulat.',
            'table_number.min' => 'Nomor meja harus lebih dari nol.',
            'items.array' => 'Format pesanan tidak valid.',
        ];
    }
}
