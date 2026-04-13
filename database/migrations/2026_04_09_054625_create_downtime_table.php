<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('downtime', function (Blueprint $table) {
            $table->id();

            // station (insert, timbang, packing)
            $table->string('station');

            // jam produksi (08, 09, dst)
            $table->string('jam');

            // alasan downtime
            $table->string('alasan');

            // durasi downtime dalam menit
            $table->integer('durasi');

            // komentar tambahan
            $table->text('komentar')->nullable();

            // tanggal (penting untuk laporan harian)
            $table->date('tanggal')->default(now());

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('downtime');
    }
};