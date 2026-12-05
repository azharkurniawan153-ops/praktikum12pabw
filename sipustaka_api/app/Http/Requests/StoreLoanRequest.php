<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id'         => ['required', 'integer', 'exists:books,id'],
            // jika tidak dikirim, otomatis diisi tanggal hari ini
            'tanggal_pinjam'  => ['sometimes', 'required', 'date'],
            'tanggal_kembali' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'book_id.exists' => 'Buku tidak ditemukan.',
        ];
    }
}
