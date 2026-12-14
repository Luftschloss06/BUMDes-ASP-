<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransaksiKoreksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'unit_usaha_id' => ['required', 'exists:unit_usahas,id'],
            'akun_keuangan_id' => ['required', 'exists:akun_keuangans,id'],
            'metode_pembayaran' => ['nullable', 'string', 'max:120'],
            'pelanggan_nama' => ['nullable', 'string', 'max:150'],
            'nominal' => ['required', 'numeric', 'min:100'],
            'uraian' => ['required', 'string', 'max:1000'],
            'alasan_koreksi' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
