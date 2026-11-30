<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDaftarAkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $akun = $this->route('daftarAkun');

        if ($akun && $akun->is_system_locked) {
            [$lockedCat, $lockedSub] = explode('-', $akun->code);
            $this->merge([
                'category' => $lockedCat,
                'sub_code' => $lockedSub,
                'full_code' => $akun->code,
            ]);
            return;
        }

        $category = (string) $this->input('category', '1');
        $subCode = preg_replace('/[^0-9]/', '', (string) $this->input('sub_code', ''));

        $this->merge([
            'category' => $category,
            'sub_code' => $subCode,
            'full_code' => "{$category}-{$subCode}",
        ]);
    }

    public function rules(): array
    {
        $akun = $this->route('daftarAkun');
        $bumdesCode = $akun ? $akun->bumdes_code : 'TMS-5301-PROV';

        return [
            'category' => ['required', Rule::in(['1', '2', '3', '4', '5'])],
            'sub_code' => ['required', 'digits:3'],
            'full_code' => [
                'required',
                Rule::unique('daftar_akuns', 'code')
                    ->where(fn ($q) => $q->where('bumdes_code', $bumdesCode))
                    ->ignore($akun?->id),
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
            'sub_code.digits' => 'Kode sub-akun harus berupa 3 digit angka (contoh: 103).',
            'full_code.unique' => 'Kode akun :input sudah digunakan oleh akun lain.',
            'name.required' => 'Nama akun wajib diisi.',
        ];
    }
}
