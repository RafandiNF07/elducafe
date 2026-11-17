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
        return $this->user()?->isOwner() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('menus', 'name')->withoutTrashed()->ignore($this->menu()->id)],
            'price' => ['required', 'integer', 'min:1'],
            'category' => ['required', Rule::in([Menu::CATEGORY_MAKANAN, Menu::CATEGORY_MINUMAN])],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
        ]);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama menu wajib diisi.',
            'name.max' => 'Nama menu maksimal 100 karakter.',
            'name.unique' => 'Menu dengan nama \'%s\' sudah ada.',
            'price.required' => 'Harga menu wajib diisi.',
            'price.integer' => 'Harga harus berupa bilangan bulat.',
            'price.min' => 'Harga menu harus lebih dari nol.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.in' => 'Kategori hanya boleh \'Makanan\' atau \'Minuman\'.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
            'image.image' => 'File gambar tidak valid.',
            'image.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
