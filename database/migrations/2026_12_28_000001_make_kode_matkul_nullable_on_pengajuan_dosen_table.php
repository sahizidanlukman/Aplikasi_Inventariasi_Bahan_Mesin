<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('pengajuan_dosen', function (Blueprint $table) {
                $table->string('kode_matkul', 20)->nullable()->change();
            });

            return;
        }

        Schema::table('pengajuan_dosen', function (Blueprint $table) {
            $table->dropForeign('FK_PDSN_MK');
        });

        Schema::table('pengajuan_dosen', function (Blueprint $table) {
            $table->string('kode_matkul', 20)->nullable()->change();
        });

        Schema::table('pengajuan_dosen', function (Blueprint $table) {
            $table->foreign('kode_matkul', 'FK_PDSN_MK')
                ->references('kode')->on('master_matkul')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('pengajuan_dosen', function (Blueprint $table) {
                $table->string('kode_matkul', 20)->nullable(false)->change();
            });

            return;
        }

        Schema::table('pengajuan_dosen', function (Blueprint $table) {
            $table->dropForeign('FK_PDSN_MK');
        });

        Schema::table('pengajuan_dosen', function (Blueprint $table) {
            $table->string('kode_matkul', 20)->nullable(false)->change();
        });

        Schema::table('pengajuan_dosen', function (Blueprint $table) {
            $table->foreign('kode_matkul', 'FK_PDSN_MK')
                ->references('kode')->on('master_matkul')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }
};
