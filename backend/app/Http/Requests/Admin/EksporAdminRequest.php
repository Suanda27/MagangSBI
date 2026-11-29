<?php

namespace App\Http\Requests\Admin;

use App\Services\EksporTiket;
use Illuminate\Validation\Rule;

/**
 * Ekspor Laporan Admin: filter yang sama dengan laporan, ditambah ?format=csv|excel|pdf (bawaan csv).
 * Paginasi tidak dipakai: ekspor selalu memuat SELURUH hasil filter.
 */
class EksporAdminRequest extends LaporanAdminRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'format' => ['nullable', 'string', Rule::in(EksporTiket::FORMAT)],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'format.in' => 'Format ekspor harus csv, excel, atau pdf.',
        ]);
    }

    public function formatEkspor(): string
    {
        return (string) ($this->query('format') ?: EksporTiket::FORMAT_CSV);
    }
}
