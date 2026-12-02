<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk tabel statistik kunjungan halaman ringan.
     */
    public function up(): void
    {
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255)->index();
            $table->string('visitor_hash', 64)->index();
            $table->string('device_type', 20)->default('desktop');
            $table->string('referrer', 500)->nullable();
            $table->timestamp('visited_at')->useCurrent()->index();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};
