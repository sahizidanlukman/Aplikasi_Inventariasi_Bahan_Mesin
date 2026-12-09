<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatan_rak', function (Blueprint $table) {
            $table->string('id_area', 20);
            $table->string('nomor_lemari', 20);
            $table->string('nomor_rak', 20);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_di_rak');
            $table->primary(['id_area', 'nomor_lemari', 'nomor_rak', 'kode_barang']);

            $table->foreign(['id_area', 'nomor_lemari', 'nomor_rak'], 'FK_PRAK_RAK')
                ->references(['id_area', 'nomor_lemari', 'nomor_rak'])->on('rak')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_PRAK_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('penempatan_lemari', function (Blueprint $table) {
            $table->string('id_area', 20);
            $table->string('nomor_lemari', 20);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_di_lemari');
            $table->primary(['id_area', 'nomor_lemari', 'kode_barang']);

            $table->foreign(['id_area', 'nomor_lemari'], 'FK_PLMR_LMR')
                ->references(['id_area', 'nomor_lemari'])->on('lemari')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_PLMR_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('penempatan_area', function (Blueprint $table) {
            $table->string('id_area', 20);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_di_area');
            $table->primary(['id_area', 'kode_barang']);

            $table->foreign('id_area', 'FK_PAREA_AREA')
                ->references('id_area')->on('area')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_PAREA_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatan_area');
        Schema::dropIfExists('penempatan_lemari');
        Schema::dropIfExists('penempatan_rak');
    }
};
