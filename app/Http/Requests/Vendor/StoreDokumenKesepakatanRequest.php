<?php

namespace App\Http\Requests\Vendor;

use App\Models\Event;
use App\Models\User;
use App\Services\AksesKesepakatanEventService;
use Illuminate\Foundation\Http\FormRequest;

class StoreDokumenKesepakatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $event = $this->route('event');

        if (
            ! $user instanceof User
            || ! $event instanceof Event
        ) {
            return false;
        }

        return app(AksesKesepakatanEventService::class)
            ->vendorSudahDisepakati($user, $event);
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
            'nama_dokumen.required' => 'Nama dokumen wajib diisi.',
            'nama_dokumen.max' => 'Nama dokumen maksimal 255 karakter.',
            'file.required' => 'Pilih dokumen kesepakatan terlebih dahulu.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.mimes' => 'Format harus PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_dokumen' => 'Nama dokumen kesepakatan',
            'file' => 'Berkas kesepakatan',
        ];
    }
}
