<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul'        => ['required', 'string', 'max:200'],
            'penulis'      => ['required', 'string', 'max:150'],
            'penerbit'     => ['required', 'string', 'max:150'],
            'tahun_terbit' => ['required', 'integer', 'digits:4'],
            'stok'         => ['required', 'integer', 'min:0'],
            // Sampul opsional, maksimal 2 MB (2048 KB), hanya jpg/jpeg/png
            'cover'        => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png'],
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
