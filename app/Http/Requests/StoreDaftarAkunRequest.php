<?php

namespace App\Http\Requests;

use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDaftarAkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $category = (string) $this->input('category', '1');
        $subCode = preg_replace('/[^0-9]/', '', (string) $this->input('sub_code', ''));

        $this->merge([
            'category' => $category,
            'sub_code' => $subCode,
            // Skema resmi menyimpan kode akun tanpa tanda hubung, mis. 1101.
            'full_code' => $category . $subCode,
        ]);
    }

    public function rules(): array
    {
        $bumdesId = Tenant::id();

        return [
            'category' => ['required', Rule::in(['1', '2', '3', '4', '5'])],
            'sub_code' => ['required', 'digits:3'],
            'full_code' => [
                'required',
                Rule::unique('akun', 'kode_akun')->where(fn ($q) => $q->where('bumdes_id', $bumdesId)),
            ],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'normal_balance' => ['required', Rule::in(['DEBIT', 'KREDIT'])],
            'status' => ['required', Rule::in(['AKTIF', 'NONAKTIF'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Kategori akun wajib dipilih.',
            'sub_code.required' => 'Nomor sub-akun wajib diisi.',
            'sub_code.digits' => 'Kode sub-akun harus berupa 3 digit angka (contoh: 103).',
            'full_code.unique' => 'Kode akun :input sudah terdaftar pada BUMDes ini.',
            'name.required' => 'Nama akun wajib diisi.',
            'name.min' => 'Nama akun minimal 3 karakter.',
            'normal_balance.required' => 'Saldo normal wajib dipilih.',
            'status.required' => 'Status awal akun wajib dipilih.',
        ];
    }
}
