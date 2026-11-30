<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    public function rules(): array
    {
        $unitUsahaId = $this->input('unit_usaha_id');
        $category = $this->input('category', 'pelanggan');

        $baseRules = [
            'unit_usaha_id' => ['required', 'integer', 'exists:unit_usahas,id'],
            'category' => ['required', Rule::in(['pelanggan', 'produk', 'layanan'])],
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9\-]+$/',
                Rule::unique('master_data', 'code')->where(function ($query) use ($unitUsahaId) {
                    return $query->where('unit_usaha_id', $unitUsahaId);
                }),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'archived'])],
            'save_mode' => ['nullable', Rule::in(['publish', 'draft'])],
        ];

        $categoryRules = match ($category) {
            'pelanggan' => [
                'phone' => ['nullable', 'string', 'max:30'],
                'tarif_group' => ['required', 'string', 'max:120'],
                'meter_number' => ['nullable', 'string', 'max:60'],
                'address' => ['nullable', 'string', 'max:255'],
            ],
            'produk' => [
                'price' => ['required', 'numeric', 'min:0'],
                'unit' => ['required', 'string', 'max:30'],
                'min_stock' => ['nullable', 'integer', 'min:0'],
            ],
            'layanan' => [
                'service_fee' => ['required', 'numeric', 'min:0'],
                'admin_fee' => ['nullable', 'numeric', 'min:0'],
                'billing_cycle' => ['required', 'string', 'max:60'],
            ],
            default => [],
        };

        return array_merge($baseRules, $categoryRules);
    }

    public function messages(): array
    {
        return [
            'unit_usaha_id.required' => 'Unit usaha terikat wajib dipilih.',
            'unit_usaha_id.exists' => 'Unit usaha yang dipilih tidak terdaftar.',
            'category.required' => 'Kategori jenis data wajib dipilih.',
            'code.required' => 'Kode data unik wajib diisi.',
            'code.regex' => 'Kode hanya boleh berisi huruf kapital, angka, dan tanda hubung (-).',
            'code.unique' => 'Kode data unik ini sudah digunakan pada unit usaha terpilih (Aturan UC-07).',
            'name.required' => 'Nama lengkap / nama entitas wajib diisi.',
            'tarif_group.required' => 'Golongan tarif air bersih wajib dipilih untuk pelanggan.',
            'price.required' => 'Harga jual satuan produk wajib diisi.',
            'price.numeric' => 'Harga jual harus berupa angka valid.',
            'unit.required' => 'Satuan barang wajib dipilih.',
            'service_fee.required' => 'Tarif jasa pokok wajib diisi.',
            'billing_cycle.required' => 'Siklus satuan biaya wajib dipilih.',
        ];
    }
}
