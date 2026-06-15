<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trackings', function (Blueprint $table) {
            $table->decimal('berat', 5, 2)->nullable()->after('status');
            $table->string('keterangan')->nullable()->after('berat');
        });
    }

    public function down(): void
    {
        Schema::table('trackings', function (Blueprint $table) {
            $table->dropColumn('berat');
            $table->dropColumn('keterangan');
        });
    }
};
