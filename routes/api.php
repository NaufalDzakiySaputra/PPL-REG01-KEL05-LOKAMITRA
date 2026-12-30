<?php

use App\Http\Controllers\Api\V1\Admin\EventController as AdminEventController;
use App\Http\Controllers\Api\V1\Admin\LaporanAktivitasController as AdminLaporanAktivitasController;
use App\Http\Controllers\Api\V1\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Api\V1\Akademisi\DokumenKajianController;
use App\Http\Controllers\Api\V1\Akademisi\RiwayatController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Chat\PesanChatController;
use App\Http\Controllers\Api\V1\CsrfTokenController;
use App\Http\Controllers\Api\V1\Eo\EventController as EoEventController;
use App\Http\Controllers\Api\V1\Eo\EventOptionController;
use App\Http\Controllers\Api\V1\Eo\InformasiPublikEventController;
use App\Http\Controllers\Api\V1\Eo\LaporanEvaluasiController;
use App\Http\Controllers\Api\V1\Eo\PartnershipRequestController;
use App\Http\Controllers\Api\V1\Eo\RiwayatDiskusiController;
use App\Http\Controllers\Api\V1\Eo\StakeholderController;
use App\Http\Controllers\Api\V1\Eo\TugasController;
use App\Http\Controllers\Api\V1\Forum\LampiranController;
use App\Http\Controllers\Api\V1\Forum\PesanController;
use App\Http\Controllers\Api\V1\Forum\TopikController;
use App\Http\Controllers\Api\V1\Media\MateriPromosiController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\Pemda\RiwayatAktivitasController;
use App\Http\Controllers\Api\V1\Pengunjung\GabungEventController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\Publik\EventController as EventPublikController;
use App\Http\Controllers\Api\V1\RoleProfileController;
use App\Http\Controllers\Api\V1\Vendor\DokumenKesepakatanController;
use App\Http\Controllers\Api\V1\Vendor\PartnershipRequestController as VendorPartnershipRequestController;
use App\Http\Controllers\Api\V1\Vendor\RiwayatKerjaSamaController;
use App\Http\Controllers\Api\V1\Vendor\TugasController as VendorTugasController;
use App\Http\Controllers\Pemda\EventController as PemdaEventController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Lokamitra
|--------------------------------------------------------------------------
|
| API ini dipakai oleh frontend web yang sama. Karena itu route memakai
| middleware "web" agar session login dan proteksi CSRF tetap aktif.
|
*/

Route::prefix('v1')->middleware('web')->group(function () {
    Route::get('/csrf-token', CsrfTokenController::class)
        ->name('api.v1.csrf-token');

    // Informasi event publik (F-06 / PBI-035): dapat dibaca tanpa login.
    Route::get('/events', [EventPublikController::class, 'index'])
        ->name('api.v1.events.index');

    Route::get('/events/{event}', [EventPublikController::class, 'show'])
        ->whereNumber('event')
        ->name('api.v1.events.show');

    Route::post('/login', [LoginController::class, 'store'])
        ->middleware(['guest:web', 'throttle:login'])
        ->name('api.v1.login');

    Route::post('/logout', [LogoutController::class, 'destroy'])
        ->middleware('auth:web')
        ->name('api.v1.logout');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('guest:web')
        ->name('api.v1.register');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('guest:web')
        ->name('api.v1.forgot-password');

    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('guest:web')
        ->name('api.v1.reset-password');

    Route::middleware('auth')->group(function () {
        Route::get('/me', [ProfileController::class, 'show'])
            ->name('api.v1.me.show');

        Route::patch('/me', [ProfileController::class, 'update'])
            ->name('api.v1.me.update');

        Route::put('/me/password', [PasswordController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('api.v1.me.password.update');

        Route::delete('/profile', [ProfileController::class, 'destroy'])
            ->name('api.v1.profile.destroy');

        Route::middleware('role:eo,vendor,pemda,komunitas,akademisi,media')->group(function () {
            Route::get('/me/role-profile', [RoleProfileController::class, 'show'])
                ->name('api.v1.me.role-profile.show');

            Route::put('/me/role-profile', [RoleProfileController::class, 'update'])
                ->name('api.v1.me.role-profile.update');

            Route::post('/role-profile/dokumen', [RoleProfileController::class, 'storeDokumen'])
                ->name('api.v1.role-profile.dokumen.store');

            Route::get('/role-profile/dokumen/{dokumen}/download', [RoleProfileController::class, 'downloadDokumen'])
                ->whereNumber('dokumen')
                ->name('api.v1.role-profile.dokumen.download');
        });

        // Forum Diskusi (F-07 / PBI-043 s.d. PBI-048).
        // Akses peserta diverifikasi di ForumAksesService, bukan hanya berdasarkan role.
        Route::prefix('events/{event}/forum')
            ->whereNumber('event')
            ->name('api.v1.forum.')
            ->group(function () {
                Route::get('/', [TopikController::class, 'index'])
                    ->middleware('role:eo,vendor,pemda,komunitas,akademisi,media,admin')
                    ->name('topik.index');

                Route::post('/', [TopikController::class, 'store'])
                    ->middleware('role:eo')
                    ->name('topik.store');
            });

        Route::prefix('forum')
            ->whereNumber('forum')
            ->name('api.v1.forum.')
            ->group(function () {
                Route::get('/{forum}', [PesanController::class, 'show'])
                    ->middleware('role:eo,vendor,pemda,komunitas,akademisi,media,admin')
                    ->name('pesan.show');

                Route::post('/{forum}/pesan', [PesanController::class, 'store'])
                    ->middleware('role:eo,komunitas,akademisi,pemda,vendor,media')
                    ->name('pesan.store');

                // Lampiran forum (PBI-045): unggah Akademisi, unduh peserta.
                Route::post('/{forum}/lampiran', [LampiranController::class, 'store'])
                    ->middleware('role:akademisi')
                    ->name('lampiran.store');

                Route::get('/{forum}/lampiran/{lampiran}/download', [LampiranController::class, 'download'])
                    ->whereNumber('lampiran')
                    ->middleware('role:eo,vendor,pemda,komunitas,akademisi,media,admin')
                    ->name('lampiran.download');
            });

        // Group Chat event/divisi (F-08 / PBI-049): baca dan kirim pesan.
        // Kewenangan peserta diverifikasi di ChatAksesService.
        Route::prefix('chat')
            ->whereNumber('grup')
            ->name('api.v1.chat.')
            ->group(function () {
                Route::get('/{grup}', [PesanChatController::class, 'index'])
                    ->middleware('role:eo,vendor,pemda,komunitas,akademisi,media')
                    ->name('pesan.index');

                Route::post('/{grup}/pesan', [PesanChatController::class, 'store'])
                    ->middleware('role:eo,vendor,pemda,komunitas,akademisi,media')
                    ->name('pesan.store');
            });

        // Modul Event dan Kolaborasi untuk Event Organizer.
        Route::middleware('role:eo')->prefix('eo')->name('api.v1.eo.')->group(function () {
            Route::get('/events', [EoEventController::class, 'index'])
                ->name('events.index');

            Route::post('/events', [EoEventController::class, 'store'])
                ->name('events.store');

            Route::get('/events/{event}', [EoEventController::class, 'show'])
                ->whereNumber('event')
                ->name('events.show');

            Route::put('/events/{event}', [EoEventController::class, 'update'])
                ->whereNumber('event')
                ->name('events.update');

            Route::post('/events/{event}/tutup', [EoEventController::class, 'close'])
                ->whereNumber('event')
                ->name('events.close');

            Route::get('/events/{event}/riwayat-diskusi', [RiwayatDiskusiController::class, 'index'])
                ->whereNumber('event')
                ->name('events.riwayat-diskusi');

            Route::get('/stakeholders', [StakeholderController::class, 'index'])
                ->name('stakeholders.index');

            Route::get('/stakeholders/{type}/{user}', [StakeholderController::class, 'show'])
                ->name('stakeholders.show');

            Route::get('/events/options', [EventOptionController::class, 'index'])
                ->name('events.options');

            Route::get('/events/{event}/anggota', [TugasController::class, 'anggota'])
                ->whereNumber('event')
                ->name('events.anggota');

            Route::get('/tugas', [TugasController::class, 'index'])
                ->name('tugas.index');

            Route::post('/tugas', [TugasController::class, 'store'])
                ->name('tugas.store');

            Route::get('/partnership-requests', [PartnershipRequestController::class, 'index'])
                ->name('partnership-requests.index');

            Route::post('/partnership-requests', [PartnershipRequestController::class, 'store'])
                ->name('partnership-requests.store');

            // PBI-056: Unggah berkas permohonan izin.
            Route::post(
                '/events/{event}/permohonan-izin',
                [InformasiPublikEventController::class, 'storePermohonanIzin']
            )
                ->whereNumber('event')
                ->name('events.permohonan-izin.store');

            // PBI-060: Unggah materi promosi untuk Media.
            Route::post(
                '/events/{event}/materi-promosi',
                [InformasiPublikEventController::class, 'storeMateriPromosi']
            )
                ->whereNumber('event')
                ->name('events.materi-promosi.store');

            // PBI-078: Laporan evaluasi event (hanya untuk event yang sudah ditutup).
            Route::get(
                '/events/{event}/laporan-evaluasi',
                [LaporanEvaluasiController::class, 'show']
            )
                ->whereNumber('event')
                ->name('events.laporan-evaluasi.show');

            Route::post(
                '/events/{event}/laporan-evaluasi',
                [LaporanEvaluasiController::class, 'store']
            )
                ->whereNumber('event')
                ->name('events.laporan-evaluasi.store');

            // Informasi publik event (PBI-035, PBI-036): rundown, layout/dokumen,
            // regulasi, dan kontak darurat.
            Route::get('/events/{event}/informasi-publik', [InformasiPublikEventController::class, 'show'])
                ->whereNumber('event')
                ->name('events.informasi-publik.show');

            Route::put('/events/{event}/informasi-regulasi', [InformasiPublikEventController::class, 'updateRegulasi'])
                ->whereNumber('event')
                ->name('events.informasi-regulasi.update');

            Route::post('/events/{event}/rundown', [InformasiPublikEventController::class, 'storeRundown'])
                ->whereNumber('event')
                ->name('events.rundown.store');

            Route::put('/events/{event}/rundown/{rundown}', [InformasiPublikEventController::class, 'updateRundown'])
                ->whereNumber(['event', 'rundown'])
                ->name('events.rundown.update');

            Route::delete('/events/{event}/rundown/{rundown}', [InformasiPublikEventController::class, 'destroyRundown'])
                ->whereNumber(['event', 'rundown'])
                ->name('events.rundown.destroy');

            Route::post('/events/{event}/dokumen', [InformasiPublikEventController::class, 'storeDokumen'])
                ->whereNumber('event')
                ->name('events.dokumen.store');

            Route::put('/events/{event}/dokumen/{dokumen}', [InformasiPublikEventController::class, 'updateDokumen'])
                ->whereNumber(['event', 'dokumen'])
                ->name('events.dokumen.update');

            Route::delete('/events/{event}/dokumen/{dokumen}', [InformasiPublikEventController::class, 'destroyDokumen'])
                ->whereNumber(['event', 'dokumen'])
                ->name('events.dokumen.destroy');

            Route::post('/events/{event}/kontak-darurat', [InformasiPublikEventController::class, 'storeKontak'])
                ->whereNumber('event')
                ->name('events.kontak-darurat.store');

            Route::put('/events/{event}/kontak-darurat/{kontak}', [InformasiPublikEventController::class, 'updateKontak'])
                ->whereNumber(['event', 'kontak'])
                ->name('events.kontak-darurat.update');

            Route::delete('/events/{event}/kontak-darurat/{kontak}', [InformasiPublikEventController::class, 'destroyKontak'])
                ->whereNumber(['event', 'kontak'])
                ->name('events.kontak-darurat.destroy');
        });

        // Pemrosesan surat izin oleh Pemerintah Daerah (PBI-057).
        // PBI-057: Pemda mengunggah surat izin hasil pemrosesan.
        Route::middleware('role:pemda')
            ->prefix('pemda')
            ->name('api.v1.pemda.')
            ->group(function () {
                Route::get(
                    '/riwayat-aktivitas',
                    [RiwayatAktivitasController::class, 'index']
                )->name('riwayat-aktivitas.index');

                Route::post(
                    '/events/{event}/surat-izin',
                    [PemdaEventController::class, 'storeSuratIzin']
                )
                    ->whereNumber('event')
                    ->name('events.surat-izin.store');
                Route::patch(
                    '/tugas/{tugas}/status',
                    [App\Http\Controllers\Api\V1\Pemda\TugasController::class, 'updateStatus']
                )
                    ->whereNumber('tugas')
                    ->name('tugas.status.update');
            });

        // Ajakan kerja sama untuk vendor (F-08 / PBI-051): lihat ajakan masuk
        // lalu terima atau tolak setelah negosiasi.
        Route::middleware('role:vendor')
            ->prefix('vendor')
            ->name('api.v1.vendor.')
            ->group(function () {
                Route::get('/partnership-requests', [VendorPartnershipRequestController::class, 'index'])
                    ->name('partnership-requests.index');

                Route::patch('/partnership-requests/{permintaan}/keputusan', [VendorPartnershipRequestController::class, 'keputusan'])
                    ->whereNumber('permintaan')
                    ->name('partnership-requests.keputusan');

                Route::patch('/tugas/{tugas}/status', [VendorTugasController::class, 'updateStatus'])
                    ->whereNumber('tugas')
                    ->name('tugas.status.update');

                // PBI-058: Upload dokumen kesepakatan oleh Vendor.
                Route::post(
                    '/events/{event}/dokumen-kesepakatan',
                    [DokumenKesepakatanController::class, 'store']
                )
                    ->whereNumber('event')
                    ->name('events.dokumen-kesepakatan.store');

                // Vendor hanya dapat mengunduh dokumen kesepakatannya sendiri.
                Route::get(
                    '/events/{event}/dokumen-kesepakatan/{dokumen}/download',
                    [DokumenKesepakatanController::class, 'download']
                )
                    ->whereNumber(['event', 'dokumen'])
                    ->name('events.dokumen-kesepakatan.download');

                Route::get('/events/{event}/riwayat-kerja-sama', [RiwayatKerjaSamaController::class, 'index'])
                    ->whereNumber('event')
                    ->name('events.riwayat-kerja-sama');
            });

        // Modul Admin.
        Route::middleware('role:admin')->group(function () {
            Route::prefix('admin/pengajuan')
                ->name('api.v1.admin.pengajuan.')
                ->group(function () {
                    Route::get('/', [AdminPengajuanController::class, 'index'])
                        ->name('index');

                    Route::get('/{pengajuan}', [AdminPengajuanController::class, 'show'])
                        ->whereNumber('pengajuan')
                        ->name('show');

                    Route::patch('/{pengajuan}', [AdminPengajuanController::class, 'perbaruiStatus'])
                        ->whereNumber('pengajuan')
                        ->name('update');

                    Route::post('/{pengajuan}/approve', [AdminPengajuanController::class, 'approve'])
                        ->whereNumber('pengajuan')
                        ->name('approve');

                    Route::post('/{pengajuan}/reject', [AdminPengajuanController::class, 'reject'])
                        ->whereNumber('pengajuan')
                        ->name('reject');

                    Route::post('/{pengajuan}/documents/{dokumen}/review', [AdminPengajuanController::class, 'reviewDocument'])
                        ->whereNumber('pengajuan')
                        ->whereNumber('dokumen')
                        ->name('documents.review');

                    Route::get('/{pengajuan}/documents/{dokumen}/preview', [AdminPengajuanController::class, 'previewDocument'])
                        ->whereNumber('pengajuan')
                        ->whereNumber('dokumen')
                        ->name('documents.preview');

                    Route::get('/{pengajuan}/documents/{dokumen}/download', [AdminPengajuanController::class, 'downloadDocument'])
                        ->whereNumber('pengajuan')
                        ->whereNumber('dokumen')
                        ->name('documents.download');
                });

            Route::prefix('admin/events')
                ->name('api.v1.admin.events.')
                ->group(function () {
                    Route::get('/', [AdminEventController::class, 'index'])
                        ->name('index');

                    Route::get('/arsip', [AdminEventController::class, 'archives'])
                        ->name('archives');

                    Route::post('/{event}/verifikasi', [AdminEventController::class, 'verifikasi'])
                        ->whereNumber('event')
                        ->name('verifikasi');

                    Route::post('/{event}/arsip', [AdminEventController::class, 'archive'])
                        ->whereNumber('event')
                        ->name('archive');
                });
            Route::get('admin/log-aktivitas', [App\Http\Controllers\Api\V1\Admin\RiwayatAktivitasController::class, 'index'])
                ->name('api.v1.admin.log-aktivitas.index');

            // PBI-080: laporan aktivitas keseluruhan untuk Pengelola Platform.
            Route::get('admin/laporan-aktivitas', [AdminLaporanAktivitasController::class, 'index'])
                ->name('api.v1.admin.laporan-aktivitas.index');
        });
        // PBI-059: Akademisi mengunggah kajian pada event yang diikuti.
        Route::middleware('role:akademisi')
            ->prefix('akademisi')
            ->name('api.v1.akademisi.')
            ->group(function () {
                // PBI-066: Akademisi memperbarui progres tugas pendampingan.
                Route::patch(
                    '/tugas/{tugas}/status',
                    [App\Http\Controllers\Api\V1\Akademisi\TugasController::class, 'updateStatus']
                )
                    ->whereNumber('tugas')
                    ->name('tugas.status.update');
                Route::post(
                    '/events/{event}/dokumen-kajian',
                    [DokumenKajianController::class, 'store']
                )
                    ->whereNumber('event')
                    ->name('events.dokumen-kajian.store');
                Route::get('/riwayat', [RiwayatController::class, 'index'])
                    ->name('riwayat.index');
            });

        // EO dan stakeholder yang memiliki akses event dapat mengunduh kajian.
        Route::middleware('role:eo,vendor,pemda,komunitas,akademisi,media')
            ->get(
                '/events/{event}/dokumen-kajian/{dokumen}/download',
                [DokumenKajianController::class, 'download']
            )
            ->whereNumber(['event', 'dokumen'])
            ->name('api.v1.events.dokumen-kajian.download');

        // PBI-085: riwayat diskusi dan tugas Komunitas Lokal.
        Route::middleware('role:komunitas')
            ->prefix('komunitas')
            ->name('api.v1.komunitas.')
            ->group(function () {
                Route::get(
                    '/events/{event}/riwayat',
                    [App\Http\Controllers\Api\V1\Komunitas\RiwayatController::class, 'index']
                )
                    ->whereNumber('event')
                    ->name('events.riwayat');

                // PBI-065: Komunitas Lokal memperbarui progres tugas.
                Route::patch(
                    '/tugas/{tugas}/status',
                    [App\Http\Controllers\Api\V1\Komunitas\TugasController::class, 'updateStatus']
                )
                    ->whereNumber('tugas')
                    ->name('tugas.status.update');
            });

        // PBI-097: Pengunjung bergabung ke event.
        Route::middleware('role:pengunjung')
            ->post(
                '/pengunjung/events/{event}/bergabung',
                [GabungEventController::class, 'store']
            )
            ->whereNumber('event')
            ->name('api.v1.pengunjung.events.bergabung');

        // PBI-060: Media peserta event mengunduh materi promosi.
        Route::middleware('role:media')
            ->prefix('media')
            ->name('api.v1.media.')
            ->group(function () {
                // PBI-067: Media memperbarui progres tugas publikasi.
                Route::patch(
                    '/tugas/{tugas}/status',
                    [App\Http\Controllers\Api\V1\Media\TugasController::class, 'updateStatus']
                )
                    ->whereNumber('tugas')
                    ->name('tugas.status.update');
                Route::get(
                    '/events/{event}/materi-promosi/{dokumen}/download',
                    [MateriPromosiController::class, 'download']
                )
                    ->whereNumber(['event', 'dokumen'])
                    ->name('events.materi-promosi.download');

                // PBI-087: riwayat materi publikasi dan koordinasi.
                Route::get('/riwayat', [App\Http\Controllers\Api\V1\Media\RiwayatController::class, 'index'])
                    ->name('riwayat.index');
            });
    });
});
