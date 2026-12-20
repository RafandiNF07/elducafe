<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Menu::class) ?? false;
    }

    /**
     * Validasi kelengkapan & aturan menu dijalankan oleh Sistem::validasiDataMenu() (SD-06, SD-11).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['nullable'],
            'harga' => ['nullable'],
            'kategori' => ['nullable'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('nama') && $this->filled('name')) {
            $this->merge(['nama' => $this->name]);
        }

        if (! $this->filled('harga') && $this->filled('price')) {
            $this->merge(['harga' => $this->price]);
        }

        if (! $this->filled('kategori') && $this->filled('category')) {
            $this->merge(['kategori' => $this->category]);
        }

        $this->merge([
            'nama' => is_string($this->nama) ? trim($this->nama) : $this->nama,
        ]);
    }
}
