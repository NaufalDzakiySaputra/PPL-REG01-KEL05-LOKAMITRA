<?php

namespace App\Http\Requests\Eo;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi isi laporan evaluasi event yang disusun EO (F-13 / PBI-078).
 */
class StoreLaporanEvaluasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_EO;
    }

    public function rules(): array
    {
        return [
            'ringkasan' => [
                'required',
                'string',
                'max:255',
            ],
            'evaluasi' => [
                'required',
                'string',
                'min:10',
                'max:5000',
            ],
            'kendala' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'rekomendasi' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ringkasan.required' => 'Ringkasan laporan wajib diisi.',
            'ringkasan.string' => 'Ringkasan laporan harus berupa teks.',
            'ringkasan.max' => 'Ringkasan laporan maksimal 255 karakter.',
            'evaluasi.required' => 'Isi evaluasi wajib diisi.',
            'evaluasi.string' => 'Isi evaluasi harus berupa teks.',
            'evaluasi.min' => 'Isi evaluasi minimal 10 karakter.',
            'evaluasi.max' => 'Isi evaluasi maksimal 5000 karakter.',
            'kendala.string' => 'Kendala harus berupa teks.',
            'kendala.max' => 'Kendala maksimal 5000 karakter.',
            'rekomendasi.string' => 'Rekomendasi harus berupa teks.',
            'rekomendasi.max' => 'Rekomendasi maksimal 5000 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'ringkasan' => 'ringkasan laporan',
            'evaluasi' => 'isi evaluasi',
            'kendala' => 'kendala',
            'rekomendasi' => 'rekomendasi',
        ];
    }
}
