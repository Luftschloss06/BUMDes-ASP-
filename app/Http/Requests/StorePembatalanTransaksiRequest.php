<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembatalanTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', Rule::in(['dobel_entri', 'kuitansi_batal', 'salah_unit', 'lainnya'])],
            'cancellation_notes' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }
}
