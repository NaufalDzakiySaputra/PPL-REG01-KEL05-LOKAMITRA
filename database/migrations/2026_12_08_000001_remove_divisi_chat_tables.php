<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom divisi_event_id di grup_chat harus dilepas lebih dulu karena
        // foreign key-nya menahan penghapusan tabel divisi_event.
        if (Schema::hasColumn('grup_chat', 'divisi_event_id')) {
            Schema::table('grup_chat', function (Blueprint $table) {
                $table->dropConstrainedForeignId('divisi_event_id');
            });
        }

        // Hapus tabel anggota_divisi dan divisi_event.
        Schema::dropIfExists('anggota_divisi');
        Schema::dropIfExists('divisi_event');
    }

    public function down(): void
    {
        // Recreate divisi_event table
        Schema::create('divisi_event', function (Blueprint $table) {
            $table->id('divisi_event_id');
            $table->foreignId('event_id')
                ->constrained('event', 'event_id')
                ->cascadeOnDelete();
            $table->string('nama_divisi');
            $table->timestamps();
            $table->unique(['event_id', 'nama_divisi']);
        });

        // Recreate anggota_divisi table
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

        // Add divisi_event_id back to grup_chat
        Schema::table('grup_chat', function (Blueprint $table) {
            $table->foreignId('divisi_event_id')
                ->nullable()
                ->after('event_id')
                ->constrained('divisi_event', 'divisi_event_id')
                ->cascadeOnDelete();
        });
    }
};
