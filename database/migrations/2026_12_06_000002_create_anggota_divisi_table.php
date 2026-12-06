<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_divisi', function (Blueprint $table) {
            $table->id('anggota_divisi_id');

            $table->foreignId('divisi_event_id')
                ->constrained('divisi_event', 'divisi_event_id')
                ->cascadeOnDelete();

            $table->foreignId('akun_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['divisi_event_id', 'akun_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_divisi');
    }
};
