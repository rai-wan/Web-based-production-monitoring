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
        Schema::create('trackings', function (Blueprint $table) {
            $table->id();

            // KODE PRODUK (hasil scan barcode)
            $table->string('kode_produk');

            // NAMA STATION (insert, timbang, packing, finish)
            $table->string('station');

            // STATUS PRODUK (process, finish, reject)
            $table->string('status')->default('process');

            // WAKTU OTOMATIS
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trackings');
    }
};