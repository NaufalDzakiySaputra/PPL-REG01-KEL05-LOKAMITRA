<?php

namespace App\Http\Requests\Akademisi;

use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class StoreKajianAkademisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $routeEvent = $this->route('event');

        if (! $user instanceof User || $user->role !== User::ROLE_AKADEMISI) {
            return false;
        }

        $event = $routeEvent instanceof Event
            ? $routeEvent
            : (is_numeric($routeEvent) ? Event::query()->find($routeEvent) : null);

        if (! $event instanceof Event || $event->status_event !== Event::STATUS_DIPUBLIKASIKAN) {
            return false;
        }

        return KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $user->id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->exists();
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException(
            'Anda tidak memiliki izin untuk mengunggah kajian pada event ini.'
        );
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

            'file.required' => 'Pilih berkas kajian terlebih dahulu.',

            'file.file' => 'Berkas yang diunggah tidak valid.',

            'file.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',

            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_dokumen' => 'Nama kajian',
            'file' => 'Berkas kajian',
        ];
    }
}
