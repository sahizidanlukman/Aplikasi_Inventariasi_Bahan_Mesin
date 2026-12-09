<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_matkul', function (Blueprint $table) {
            $table->string('kode', 20)->primary();
            $table->string('nama', 150);
            $table->string('prodi', 100);
            $table->integer('semester');
            $table->string('lab', 100);
            $table->string('jobsheet', 255)->nullable();
        });

        Schema::create('dosen_matkul', function (Blueprint $table) {
            $table->string('nip_dosen', 30);
            $table->string('kode_matkul', 20);
            $table->primary(['nip_dosen', 'kode_matkul']);

            $table->foreign('nip_dosen', 'FK_DM_DSN')
                ->references('nip')->on('dosen')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_matkul', 'FK_DM_MK')
                ->references('kode')->on('master_matkul')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('kategori_barang', function (Blueprint $table) {
            $table->string('kode_kategori', 10)->primary();
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->string('kode_barang', 20)->primary();
            $table->string('kode_kategori', 10);
            $table->string('nama', 150);
            $table->string('ukuran', 100);
            $table->string('spesifikasi', 255)->nullable();
            $table->string('satuan', 30);
            $table->decimal('ukuran_pcs', 10, 2)->nullable();
            $table->integer('minimum');
            $table->integer('stok');
            $table->string('lab', 100);
            $table->string('foto', 255)->nullable();

            $table->foreign('kode_kategori', 'FK_BRG_KAT')
                ->references('kode_kategori')->on('kategori_barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('area', function (Blueprint $table) {
            $table->string('id_area', 20)->primary();
            $table->string('nama_area', 150);
        });

        Schema::create('lemari', function (Blueprint $table) {
            $table->string('id_area', 20);
            $table->string('nomor_lemari', 20);
            $table->string('nama_lemari', 100);
            $table->primary(['id_area', 'nomor_lemari']);

            $table->foreign('id_area', 'FK_LMR_AREA')
                ->references('id_area')->on('area')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('rak', function (Blueprint $table) {
            $table->string('id_area', 20);
            $table->string('nomor_lemari', 20);
            $table->string('nomor_rak', 20);
            $table->integer('kapasitas');
            $table->primary(['id_area', 'nomor_lemari', 'nomor_rak']);

            $table->foreign(['id_area', 'nomor_lemari'], 'FK_RAK_LMR')
                ->references(['id_area', 'nomor_lemari'])->on('lemari')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rak');
        Schema::dropIfExists('lemari');
        Schema::dropIfExists('area');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('kategori_barang');
        Schema::dropIfExists('dosen_matkul');
        Schema::dropIfExists('master_matkul');
    }
};
