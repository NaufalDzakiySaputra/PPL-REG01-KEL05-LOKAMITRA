<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // PBI-051: keputusan vendor disimpan pada ajakan kerja sama yang sama.
    public function up(): void
    {
        Schema::table('permintaan_kerja_sama', function (Blueprint $table) {
            $table->timestamp('tanggal_respons')->nullable()->after('status');
            $table->text('catatan_respons')->nullable()->after('tanggal_respons');
        });
    }

    public function down(): void
    {
        Schema::table('permintaan_kerja_sama', function (Blueprint $table) {
            $table->dropColumn(['tanggal_respons', 'catatan_respons']);
        });
    }
};
