<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_pinjam'  => ['sometimes', 'required', 'date'],
            'tanggal_kembali' => ['sometimes', 'nullable', 'date'],
            'status'          => ['sometimes', 'required', Rule::in(['Dipinjam', 'Dikembalikan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status harus "Dipinjam" atau "Dikembalikan".',
        ];
    }
}
