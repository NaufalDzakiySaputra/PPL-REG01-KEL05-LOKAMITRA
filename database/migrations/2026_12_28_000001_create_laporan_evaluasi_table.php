<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PBI-078: laporan evaluasi event yang disusun EO setelah event ditutup.
        Schema::create('laporan_evaluasi', function (Blueprint $table) {
            $table->id('laporan_evaluasi_id');

            $table->foreignId('event_id')
                ->unique()
                ->constrained('event', 'event_id')
                ->cascadeOnDelete();

            // Identitas EO yang menyusun laporan.
            $table->foreignId('eo_id')
                ->constrained('eo', 'eo_id')
                ->cascadeOnDelete();

            $table->string('ringkasan');
            $table->text('evaluasi');
            $table->text('kendala')->nullable();
            $table->text('rekomendasi')->nullable();

            // Penanda waktu penyimpanan laporan.
            $table->dateTime('tanggal_disimpan');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_evaluasi');
    }
};
