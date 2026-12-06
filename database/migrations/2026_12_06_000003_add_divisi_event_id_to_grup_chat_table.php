<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grup_chat', function (Blueprint $table) {
            // Null = ruang untuk seluruh event, terisi = ruang khusus divisi.
            $table->foreignId('divisi_event_id')
                ->nullable()
                ->after('event_id')
                ->constrained('divisi_event', 'divisi_event_id')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('grup_chat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('divisi_event_id');
        });
    }
};
