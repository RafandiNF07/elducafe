<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuRequest extends FormRequest
{
    /**
     * Get the menu instance being updated.
     */
    public function menu(): Menu
    {
        return $this->route('menu');
    }

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->menu()) ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('menu', 'nama')->withoutTrashed('deletedAt')->ignore($this->menu()->idMenu, 'idMenu')],
            'name' => ['nullable', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'price' => ['nullable', 'numeric', 'gt:0'],
            'kategori' => ['required', Rule::in([Menu::KATEGORI_MAKANAN, Menu::KATEGORI_MINUMAN])],
            'category' => ['nullable', Rule::in([Menu::KATEGORI_MAKANAN, Menu::KATEGORI_MINUMAN])],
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

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama menu wajib diisi.',
            'nama.max' => 'Nama menu maksimal 100 karakter.',
            'nama.unique' => 'Menu dengan nama tersebut sudah ada.',
            'name.required' => 'Nama menu wajib diisi.',
            'harga.required' => 'Harga menu wajib diisi.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.gt' => 'Harga menu harus lebih dari nol.',
            'harga.max' => 'Harga menu melebihi batas maksimum.',
            'price.required' => 'Harga menu wajib diisi.',
            'price.numeric' => 'Harga harus berupa angka.',
            'price.gt' => 'Harga menu harus lebih dari nol.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori hanya boleh \'Makanan\' atau \'Minuman\'.',
            'category.in' => 'Kategori hanya boleh \'Makanan\' atau \'Minuman\'.',
        ];
    }
}
