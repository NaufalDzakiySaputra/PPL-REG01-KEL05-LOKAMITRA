<?php

namespace App\Http\Requests\Eo;

use App\Support\FormatTanggal;
use Carbon\Carbon;
use Illuminate\Validation\Validator;

class StoreRundownRequest extends InformasiPublikRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul_aktivitas' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['nullable', 'date', 'after_or_equal:waktu_mulai'],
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
            'date' => ':attribute harus berupa tanggal dan waktu yang valid.',
            'waktu_selesai.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ];
    }

    /**
     * Waktu rundown harus berada di dalam rentang tanggal event (PBI-068).
     * Dipakai juga oleh pembaruan rundown (PBI-070) karena request ini dibagi.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $event = $this->event();

            if ($event === null || $validator->errors()->hasAny(['waktu_mulai', 'waktu_selesai'])) {
                return;
            }

            $awal = $event->tanggal_mulai->startOfDay();
            $akhir = $event->tanggal_selesai->endOfDay();
            $rentang = FormatTanggal::ringkas($event->tanggal_mulai)
                .' - '.FormatTanggal::ringkas($event->tanggal_selesai);

            foreach (['waktu_mulai' => 'Waktu mulai', 'waktu_selesai' => 'Waktu selesai'] as $kolom => $label) {
                if (! $this->filled($kolom)) {
                    continue;
                }

                $waktu = Carbon::parse($this->input($kolom));

                if ($waktu->lt($awal) || $waktu->gt($akhir)) {
                    $validator->errors()->add($kolom, "{$label} harus berada dalam rentang event ({$rentang}).");
                }
            }
        }];
    }
}
