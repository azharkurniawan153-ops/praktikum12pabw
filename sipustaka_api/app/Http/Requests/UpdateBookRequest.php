<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul'        => ['sometimes', 'required', 'string', 'max:200'],
            'penulis'      => ['sometimes', 'required', 'string', 'max:150'],
            'penerbit'     => ['sometimes', 'required', 'string', 'max:150'],
            'tahun_terbit' => ['sometimes', 'required', 'integer', 'digits:4'],
            'stok'         => ['sometimes', 'required', 'integer', 'min:0'],
            // Kirim file baru untuk mengganti sampul lama
            'cover'        => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png'],
            // Kirim remove_cover=1 untuk menghapus sampul
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'stok.integer'         => 'Stok harus berupa angka bulat.',
            'tahun_terbit.integer' => 'Tahun terbit harus berupa angka.',
            'tahun_terbit.digits'  => 'Tahun terbit harus 4 digit.',
            'cover.max'            => 'Ukuran sampul maksimal 2 MB.',
            'cover.mimes'          => 'Sampul harus berformat jpg, jpeg, atau png.',
            'cover.uploaded'       => 'Sampul gagal diunggah, periksa ukuran file.',
        ];
    }
}
