<?php

namespace App\Http\Requests;

use App\Support\Mou\DrafMouMitra;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi catatan revisi dari admin atas satu draf proposal.
 *
 * Catatan disimpan sebagai teks biasa (tanpa HTML) dan dibatasi
 * DrafMouMitra::MAKS_CATATAN karakter. Otorisasi peran ditangani middleware
 * `admin.only`; request ini hanya memvalidasi isi.
 */
class MintaRevisiDrafRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'max:'.DrafMouMitra::MAKS_CATATAN],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan revisi wajib diisi agar mitra tahu bagian yang harus diperbaiki.',
            'catatan.string' => 'Catatan revisi tidak valid.',
            'catatan.max' => 'Catatan revisi maksimal '.DrafMouMitra::MAKS_CATATAN.' karakter.',
        ];
    }
}
