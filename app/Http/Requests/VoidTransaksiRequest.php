<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:6', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'void_reason.required' => 'Alasan pembatalan total (Void) wajib diisi.',
            'void_reason.min' => 'Alasan pembatalan wajib diisi dengan jelas minimal 6 karakter.',
        ];
    }
}
