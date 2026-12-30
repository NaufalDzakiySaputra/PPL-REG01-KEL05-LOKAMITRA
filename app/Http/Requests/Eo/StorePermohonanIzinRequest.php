<?php

namespace App\Http\Requests\Eo;

/**
 * Validasi unggahan berkas permohonan izin oleh EO
 * pemilik event.
 */
class StorePermohonanIzinRequest extends InformasiPublikRequest
{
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
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute tidak boleh lebih dari :max karakter.',
            'file' => ':attribute harus berupa berkas.',
            'mimes' => ':attribute harus berformat PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }
}
