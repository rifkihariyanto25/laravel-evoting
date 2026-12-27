<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CandidateStoreRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // untuk mengecek apakah data sudah diinputkan atau belum, jika belum akan ada muncul peringatan
        return [
            'image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'namaKetua' => 'required|string|max:255',
            'namaWakilKetua' => 'required|string|max:255',
            'visi' => 'required|string|max:500',
            'misi' => 'required|string|max:2000',
            'sort_order' => 'required|integer|min:1|max:999|unique:candidates,sort_order',
        ];
    }
}
