
<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\LaporanAktivitasController as AdminLaporanAktivitasController;
use App\Http\Controllers\Admin\PencarianController as AdminPencarianController;
use App\Http\Controllers\Admin\PengajuanController;
use App\Http\Controllers\Admin\RiwayatAktivitasController;
use App\Http\Controllers\Akademisi\DashboardController as AkademisiDashboardController;
use App\Http\Controllers\Akademisi\EventController as AkademisiEventController;
use App\Http\Controllers\Akademisi\PencarianController as AkademisiPencarianController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Chat\HalamanChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Eo\DashboardController as EoDashboardController;
use App\Http\Controllers\Eo\EventController as EoEventController;
use App\Http\Controllers\Eo\LaporanEvaluasiController as EoLaporanEvaluasiController;
use App\Http\Controllers\Eo\PartnershipController as EoPartnershipController;
use App\Http\Controllers\Eo\PencarianController as EoPencarianController;
use App\Http\Controllers\Eo\StakeholderController as EoStakeholderController;
use App\Http\Controllers\Eo\TimelineController as EoTimelineController;
use App\Http\Controllers\Eo\TugasController as EoTugasController;
use App\Http\Controllers\Forum\HalamanForumController;
use App\Http\Controllers\Komunitas\DashboardController as KomunitasDashboardController;
use App\Http\Controllers\Komunitas\EventController as KomunitasEventController;
use App\Http\Controllers\Komunitas\PencarianController as KomunitasPencarianController;
use App\Http\Controllers\Media\DashboardController as MediaDashboardController;
use App\Http\Controllers\Media\EventController as MediaEventController;
use App\Http\Controllers\Media\PencarianController as MediaPencarianController;
use App\Http\Controllers\Mitra\TimelineController as MitraTimelineController;
use App\Http\Controllers\Pemda\DashboardController as PemdaDashboardController;
use App\Http\Controllers\Pemda\EventController as PemdaEventController;
use App\Http\Controllers\Pemda\PencarianController as PemdaPencarianController;
use App\Http\Controllers\Pengunjung\DashboardController as PengunjungDashboardController;
use App\Http\Controllers\Pengunjung\EventPublikController;
use App\Http\Controllers\Settings\RoleProfileController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\EventController as VendorEventController;
use App\Http\Controllers\Vendor\PartnershipController as VendorPartnershipController;
use App\Http\Controllers\Vendor\PencarianController as VendorPencarianController;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController as FortifyAuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;

// Landing page: katalog event publik (F-06) ditampilkan di root.
Route::get('/', [EventPublikController::class, 'index'])->name('home');

// Informasi event publik (F-06): daftar event terverifikasi tanpa login.
Route::get('/events', [EventPublikController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventPublikController::class, 'show'])
    ->name('events.show')
    ->whereNumber('event');
Route::get('/events/{event}/dokumen/{dokumen}', [EventPublikController::class, 'unduhDokumen'])
    ->name('events.dokumen')
    ->whereNumber(['event', 'dokumen']);

// Halaman autentikasi Fortify. Transaksi login/logout sudah pindah ke /api/v1.
Route::middleware('guest:web')->group(function () {
    Route::get('/login', [FortifyAuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
});

// Route bawaan Fortify yang belum termasuk lingkup migrasi.
Route::middleware('auth:web')->group(function () {
    Route::get('/user/confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('/user/confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->name('password.confirm.store');

    Route::get('/user/confirmed-password-status', [ConfirmedPasswordStatusController::class, 'show'])
        ->name('password.confirmation');
});

// Registrasi publik Lokamitra menggunakan validasi dan pembuatan profil custom.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
});

// Semua dashboard wajib login dan tidak disimpan dalam cache browser.
Route::middleware(['auth', PreventBackHistory::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/admin/dashboard', AdminDashboardController::class)
        ->middleware('role:admin')
        ->name('admin.dashboard');

    // Pengelolaan dan verifikasi pendaftaran hanya dapat diakses Admin.
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/pengajuan', [PengajuanController::class, 'index'])
            ->name('pengajuan.index');

        Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'show'])
            ->whereNumber('pengajuan')
            ->name('pengajuan.show');

        Route::get('/events', [AdminEventController::class, 'index'])
            ->name('events.index');

        // Pemeriksaan informasi publik event sebelum/sesudah diverifikasi.
        Route::get('/events/{event}', [AdminEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        Route::get('/events/{event}/dokumen/{dokumen}', [AdminEventController::class, 'unduhDokumen'])
            ->whereNumber(['event', 'dokumen'])
            ->name('events.dokumen.unduh');

        Route::get('/events/{event}/dokumen/{dokumen}/pratinjau', [AdminEventController::class, 'pratinjauDokumen'])
            ->whereNumber(['event', 'dokumen'])
            ->name('events.dokumen.pratinjau');

        Route::post('/events/{event}/arsipkan', [AdminEventController::class, 'arsipkan'])
            ->whereNumber('event')
            ->name('events.archive');

        Route::get('/riwayat', [RiwayatAktivitasController::class, 'index'])
            ->name('riwayat.index');

        // PBI-091: Pencarian data event dan aktivitas untuk Pengelola Platform.
        Route::get('/pencarian', [AdminPencarianController::class, 'index'])
            ->name('pencarian.index');

        // PBI-080: tinjauan laporan aktivitas keseluruhan untuk Pengelola Platform.
        Route::get('/laporan', [AdminLaporanAktivitasController::class, 'index'])
            ->name('laporan.index');

    });

    Route::get('/eo/dashboard', EoDashboardController::class)
        ->middleware('role:eo')
        ->name('eo.dashboard');

    Route::prefix('eo')->name('eo.')->middleware('role:eo')->group(function () {
        Route::get('/events', [EoEventController::class, 'index'])->name('events.index');
        Route::get('/events/buat', [EoEventController::class, 'create'])->name('events.create');
        Route::get('/events/{event}', [EoEventController::class, 'show'])->whereNumber('event')->name('events.show');
        Route::get('/events/{event}/ubah', [EoEventController::class, 'edit'])->whereNumber('event')->name('events.edit');
        // PBI-058: EO mengunduh dokumen kesepakatan Vendor.
        Route::get(
            '/events/{event}/dokumen-kesepakatan/{dokumen}/download',
            [EoEventController::class, 'downloadDokumenKesepakatan']
        )
            ->whereNumber(['event', 'dokumen'])
            ->name('events.dokumen-kesepakatan.download');

        // PBI-079: EO melihat laporan evaluasi event miliknya.
        Route::get('/laporan', [EoLaporanEvaluasiController::class, 'index'])
            ->name('laporan.index');

        Route::get('/laporan/{event}', [EoLaporanEvaluasiController::class, 'show'])
            ->whereNumber('event')
            ->name('laporan.show');

        Route::get('/timeline', [EoTimelineController::class, 'index'])->name('timeline.index');
        // PBI-057: EO mengunduh surat izin yang telah diproses Pemda.
        Route::get(
            '/events/{event}/surat-izin/{dokumen}/download',
            [EoEventController::class, 'downloadSuratIzin']
        )
            ->whereNumber(['event', 'dokumen'])
            ->name('events.surat-izin.download');
        // PBI-061: Pengelolaan tugas operasional.
        Route::get('/tugas', [EoTugasController::class, 'index'])
            ->name('tugas.index');

        // PBI-090: Pencarian dokumen, tugas, dan riwayat pesan.
        Route::get('/pencarian', [EoPencarianController::class, 'index'])
            ->name('pencarian.index');

        Route::get('/tugas/buat', [EoTugasController::class, 'create'])
            ->name('tugas.create');

        // Direktori stakeholder
        Route::get('/stakeholders', [EoStakeholderController::class, 'index'])
            ->name('stakeholders.index');

        // Keputusan kerja sama (F-08 / PBI-051): status ajakan yang dikirim EO.
        Route::get('/kerja-sama', [EoPartnershipController::class, 'index'])
            ->name('kerja-sama.index');

        // Detail stakeholder
        Route::get('/stakeholders/{type}/{user}', [EoStakeholderController::class, 'show'])
            ->whereIn('type', ['pemda', 'vendor', 'komunitas', 'akademisi', 'media'])
            ->whereNumber('user')
            ->name('stakeholders.show');
    });

    Route::get('/vendor/dashboard', VendorDashboardController::class)
        ->middleware('role:vendor')
        ->name('vendor.dashboard');

    // Informasi event publik untuk Vendor/UMKM (F-06 / PBI-039):
    // hanya event yang sudah dipublikasikan dan belum berakhir.
    Route::prefix('vendor')->name('vendor.')->middleware('role:vendor')->group(function () {
        Route::get('/events', [VendorEventController::class, 'index'])
            ->name('events.index');

        // Pencarian Event dan Tugas Vendor (F-15 / PBI-093).
        Route::get('/pencarian', [VendorPencarianController::class, 'index'])
            ->name('pencarian.index');

        Route::get('/events/{event}', [VendorEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        Route::get('/events/{event}', [VendorEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        // Timeline & Kalender: rundown dan jadwal event yang diikuti (F-11 / PBI-072)
        Route::get('/timeline', [MitraTimelineController::class, 'index'])
            ->name('timeline.index');

        // Keputusan kerja sama (F-08 / PBI-051): terima/tolak ajakan EO.
        Route::get('/kerja-sama', [VendorPartnershipController::class, 'index'])
            ->name('kerja-sama.index');
    });

    Route::get('/pemda/dashboard', PemdaDashboardController::class)
        ->middleware('role:pemda')
        ->name('pemda.dashboard');

    // Informasi event publik untuk Pemerintah Daerah (F-06 / PBI-038):
    // hanya event yang sudah dipublikasikan dan belum berakhir.
    Route::prefix('pemda')->name('pemda.')->middleware('role:pemda')->group(function () {
        Route::get('/events', [PemdaEventController::class, 'index'])
            ->name('events.index');

        Route::get('/pencarian', [PemdaPencarianController::class, 'index'])
            ->name('pencarian.index');

        Route::get('/events/{event}', [PemdaEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        Route::get('/events/{event}/dokumen-permohonan-izin/{dokumen}/download', [PemdaEventController::class, 'downloadPermohonanIzin'])
            ->whereNumber(['event', 'dokumen'])
            ->name('events.dokumen-permohonan-izin');
    });

    Route::get('/komunitas/dashboard', KomunitasDashboardController::class)
        ->middleware('role:komunitas')
        ->name('komunitas.dashboard');

    // Informasi event publik untuk Komunitas Lokal (F-06 / PBI-040):
    // hanya event yang sudah dipublikasikan dan belum berakhir.
    Route::prefix('komunitas')->name('komunitas.')->middleware('role:komunitas')->group(function () {
        Route::get('/events', [KomunitasEventController::class, 'index'])
            ->name('events.index');

        Route::get('/events/{event}', [KomunitasEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        // PBI-094: Pencarian informasi event, jadwal, dan tugas Komunitas Lokal.
        Route::get('/pencarian', [KomunitasPencarianController::class, 'index'])
            ->name('pencarian.index');

        // Timeline & Kalender: jadwal dan tenggat event yang diikuti (F-11 / PBI-069)
        Route::get('/timeline', [MitraTimelineController::class, 'index'])
            ->name('timeline.index');
    });

    Route::get('/akademisi/dashboard', AkademisiDashboardController::class)
        ->middleware('role:akademisi')
        ->name('akademisi.dashboard');

    // Informasi event publik untuk Akademisi (F-06 / PBI-041):
    // hanya event yang sudah dipublikasikan dan belum berakhir.
    Route::prefix('akademisi')->name('akademisi.')->middleware('role:akademisi')->group(function () {
        Route::get('/events', [AkademisiEventController::class, 'index'])
            ->name('events.index');

        Route::get('/events/{event}', [AkademisiEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        // PBI-095: Pencarian dokumen dan informasi kegiatan Akademisi.
        Route::get('/pencarian', [AkademisiPencarianController::class, 'index'])
            ->name('pencarian.index');

        // Timeline & Kalender: jadwal kegiatan dan tenggat tugas (F-11 / PBI-073)
        Route::get('/timeline', [MitraTimelineController::class, 'index'])
            ->name('timeline.index');

        // PBI-086: halaman riwayat dokumen dan pendampingan.
        Route::inertia('/riwayat', 'akademisi/riwayat/Index')
            ->name('riwayat.index');
    });

    Route::get('/media/dashboard', MediaDashboardController::class)
        ->middleware('role:media')
        ->name('media.dashboard');

    // Informasi event publik untuk Media (F-06 / PBI-042):
    // hanya event yang sudah dipublikasikan dan belum berakhir.
    Route::prefix('media')->name('media.')->middleware('role:media')->group(function () {
        Route::get('/events', [MediaEventController::class, 'index'])
            ->name('events.index');

        Route::get('/events/{event}', [MediaEventController::class, 'show'])
            ->whereNumber('event')
            ->name('events.show');

        // PBI-096: Pencarian informasi event dan materi publikasi Media.
        Route::get('/pencarian', [MediaPencarianController::class, 'index'])
            ->name('pencarian.index');

        // Timeline & Kalender: jadwal dan rundown pelaksanaan event (F-11 / PBI-074)
        Route::get('/timeline', [MitraTimelineController::class, 'index'])
            ->name('timeline.index');

        // PBI-087: halaman riwayat materi publikasi dan koordinasi.
        Route::inertia('/riwayat', 'media/riwayat/Index')
            ->name('riwayat.index');
    });

    // Forum Diskusi (F-07): satu halaman bersama untuk enam peran mitra.
    // Nama rute per role diperlukan agar menu sidebar RoleMenuService aktif.
    foreach (['eo', 'vendor', 'pemda', 'komunitas', 'akademisi', 'media'] as $forumRole) {
        Route::prefix($forumRole)
            ->name($forumRole.'.')
            ->middleware('role:'.$forumRole)
            ->group(function () {
                Route::get('/forum', [HalamanForumController::class, 'index'])
                    ->name('forum.index');

                Route::get('/forum/{event}', [HalamanForumController::class, 'show'])
                    ->whereNumber('event')
                    ->name('forum.show');
            });
    }

    // Group Chat event/divisi (F-08 / PBI-049): satu halaman bersama untuk
    // enam peran. Hanya EO yang boleh membuat ruang baru.
    foreach (['eo', 'vendor', 'pemda', 'komunitas', 'akademisi', 'media'] as $chatRole) {
        Route::prefix($chatRole)
            ->name($chatRole.'.')
            ->middleware('role:'.$chatRole)
            ->group(function () {
                Route::get('/chat', [HalamanChatController::class, 'index'])
                    ->name('chat.index');

                Route::get('/chat/{grup}', [HalamanChatController::class, 'show'])
                    ->whereNumber('grup')
                    ->name('chat.show');
            });
    }

    Route::post('/eo/chat', [HalamanChatController::class, 'store'])
        ->middleware('role:eo')
        ->name('eo.chat.store');

    Route::delete('/eo/chat/{grup}', [HalamanChatController::class, 'destroy'])
        ->whereNumber('grup')
        ->middleware('role:eo')
        ->name('eo.chat.destroy');

    Route::get('/pengunjung/dashboard', PengunjungDashboardController::class)
        ->middleware('role:pengunjung')
        ->name('pengunjung.dashboard');

    // Profil organisasi hanya dapat diubah oleh akun mitra dengan status aktif.
    Route::middleware('role:eo,vendor,pemda,komunitas,akademisi,media')->group(function () {
        Route::get('/profil-peran', [RoleProfileController::class, 'edit'])
            ->name('role-profile.edit');
    });
});

require __DIR__.'/settings.php';
