<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFormTransaksiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input nominal berformat titik (mis. "1.850.000") menjadi numerik murni sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $cleanedAmount = preg_replace('/[^0-9]/', '', (string) $this->input('amount'));
            $this->merge([
                'amount_numeric' => $cleanedAmount === '' ? 0 : (int) $cleanedAmount,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tx_type' => ['required', 'in:income,expense'],
            'unit_usaha' => ['required', 'string', 'max:255'],
            'tx_date' => ['required', 'date'],
            'coa_selection' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'string'],
            'amount_numeric' => ['required', 'integer', 'gt:0'],
            'notes' => ['required', 'string', 'min:5', 'max:2000'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'product_service' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'action_type' => ['nullable', 'in:posted,draft'],
        ];
    }

    /**
     * Custom validation messages dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tx_type.required' => 'Jenis transaksi keuangan wajib dipilih.',
            'tx_type.in' => 'Jenis transaksi harus berupa Pemasukan atau Pengeluaran.',
            'unit_usaha.required' => 'Unit usaha terikat wajib dipilih.',
            'tx_date.required' => 'Tanggal transaksi wajib diisi.',
            'tx_date.date' => 'Format tanggal transaksi tidak valid.',
            'coa_selection.required' => 'Kategori akun (COA) wajib dipilih.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount_numeric.gt' => 'Nominal transaksi harus berupa angka positif lebih dari Rp 0.',
            'notes.required' => 'Keterangan transaksi / rincian operasional wajib diisi.',
            'notes.min' => 'Keterangan transaksi minimal terdiri dari 5 karakter.',
            'attachment.mimes' => 'Bukti transaksi harus berformat JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran file bukti transaksi maksimal 5MB.',
        ];
    }
}
