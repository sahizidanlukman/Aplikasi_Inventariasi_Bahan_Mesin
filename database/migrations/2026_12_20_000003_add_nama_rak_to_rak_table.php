<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rak', function (Blueprint $table) {
            $table->string('nama_rak', 100)->nullable()->after('nomor_rak');
        });
    }

    public function down(): void
    {
        Schema::table('rak', function (Blueprint $table) {
            $table->dropColumn('nama_rak');
        });
    }
};
