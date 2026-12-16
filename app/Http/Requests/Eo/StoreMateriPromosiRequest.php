<?php

namespace App\Http\Requests\Eo;

class StoreMateriPromosiRequest extends InformasiPublikRequest
{
    /**
     * @return array<string, mixed>
     */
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

    /**
     * @return array<string, string>
     */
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
