<?php

namespace App\Providers;

use App\Models\DokumenEvent;
use App\Models\Forum;
use App\Models\LampiranForum;
use App\Models\PermintaanKerjaSama;
use App\Models\PesanForum;
use App\Models\Tugas;
use App\Observers\PencatatAktivitasObserver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        foreach ([
            Forum::class,
            PesanForum::class,
            LampiranForum::class,
            DokumenEvent::class,
            PermintaanKerjaSama::class,
            Tugas::class,
        ] as $model) {
            $model::observe(PencatatAktivitasObserver::class);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
