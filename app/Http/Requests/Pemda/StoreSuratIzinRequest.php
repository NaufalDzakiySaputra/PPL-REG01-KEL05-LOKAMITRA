<?php

namespace App\Http\Requests\Pemda;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreSuratIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === User::ROLE_PEMDA;
    }

    public function rules(): array
    {
        return [
            'nama_dokumen' => [
                'required',
                'string',
                'max:255',
            ],

            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_dokumen.required' => 'Nama surat izin wajib diisi.',
            'nama_dokumen.max' => 'Nama surat izin maksimal 255 karakter.',
            'file.required' => 'Pilih berkas surat izin terlebih dahulu.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_dokumen' => 'Nama surat izin',
            'file' => 'Berkas surat izin',
        ];
    }
}
