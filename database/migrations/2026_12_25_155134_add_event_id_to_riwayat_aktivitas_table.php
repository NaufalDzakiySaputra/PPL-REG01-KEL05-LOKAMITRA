<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_aktivitas', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('akun_id')
                ->constrained('event', 'event_id')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_aktivitas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });
    }
};
