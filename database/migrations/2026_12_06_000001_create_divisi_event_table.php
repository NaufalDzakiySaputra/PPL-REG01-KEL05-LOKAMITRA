<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisi_event', function (Blueprint $table) {
            $table->id('divisi_event_id');

            $table->foreignId('event_id')
                ->constrained('event', 'event_id')
                ->cascadeOnDelete();

            $table->string('nama_divisi');

            $table->timestamps();

            $table->unique(['event_id', 'nama_divisi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('divisi_event');
    }
};
