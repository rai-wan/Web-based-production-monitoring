<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trackings', function (Blueprint $table) {
            $table->longText('foto')->nullable()->after('keterangan');
            $table->string('defect_type')->nullable()->after('foto');
            $table->float('confidence')->nullable()->after('defect_type');
        });
    }

    public function down(): void
    {
        Schema::table('trackings', function (Blueprint $table) {
            $table->dropColumn('foto');
            $table->dropColumn('defect_type');
            $table->dropColumn('confidence');
        });
    }
};
