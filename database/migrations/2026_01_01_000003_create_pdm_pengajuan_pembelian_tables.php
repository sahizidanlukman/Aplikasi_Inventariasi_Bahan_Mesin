<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_plp', function (Blueprint $table) {
            $table->string('id_pengajuan_plp', 30)->primary();
            $table->string('nip_plp', 30);
            $table->string('nip_kalab', 30)->nullable();
            $table->date('tanggal_pengajuan');
            $table->string('jenis_pengajuan', 50);
            $table->integer('minimum_baru')->nullable();
            $table->integer('stok_saat_itu')->nullable();
            $table->integer('pesan')->nullable();
            $table->string('status', 50);
            $table->string('status_persetujuan', 50)->nullable();
            $table->date('tanggal_persetujuan')->nullable();
            $table->text('catatan')->nullable();

            $table->foreign('nip_plp', 'FK_PPLP_PLP')
                ->references('nip')->on('plp')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_kalab', 'FK_PPLP_KLB')
                ->references('nip')->on('kalab')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('pengajuan_dosen', function (Blueprint $table) {
            $table->string('id_pengajuan_dosen', 30)->primary();
            $table->string('nip_dosen', 30);
            $table->string('kode_matkul', 20);
            $table->string('nip_plp', 30)->nullable();
            $table->string('id_pengajuan_plp', 30)->nullable();
            $table->date('tanggal_pengajuan');
            $table->string('jenis_pengajuan', 50);
            $table->string('kelas', 20)->nullable();
            $table->string('sub_praktikum', 100)->nullable();
            $table->string('lab', 100);
            $table->decimal('ukuran_pcs', 10, 2)->nullable();
            $table->decimal('ukuran_per_mhs', 10, 2)->nullable();
            $table->integer('jml_mhs')->nullable();
            $table->string('status', 50);
            $table->string('keputusan', 30)->nullable();
            $table->text('alasan_ditolak')->nullable();
            $table->date('tanggal_keputusan')->nullable();
            $table->text('catatan')->nullable();

            $table->foreign('nip_dosen', 'FK_PDSN_DSN')
                ->references('nip')->on('dosen')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_matkul', 'FK_PDSN_MK')
                ->references('kode')->on('master_matkul')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_plp', 'FK_PDSN_PLP')
                ->references('nip')->on('plp')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('id_pengajuan_plp', 'FK_PDSN_PPLP')
                ->references('id_pengajuan_plp')->on('pengajuan_plp')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('detail_pengajuan_dosen', function (Blueprint $table) {
            $table->string('id_pengajuan_dosen', 30);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_diminta');
            $table->primary(['id_pengajuan_dosen', 'kode_barang']);

            $table->foreign('id_pengajuan_dosen', 'FK_DPD_PDSN')
                ->references('id_pengajuan_dosen')->on('pengajuan_dosen')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_DPD_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('pembelian', function (Blueprint $table) {
            $table->string('id_pembelian', 30)->primary();
            $table->string('id_pengajuan_plp', 30);
            $table->string('nip_plp', 30);
            $table->date('tanggal_pembelian');
            $table->date('tanggal_diterima')->nullable();

            $table->foreign('id_pengajuan_plp', 'FK_PMB_PPLP')
                ->references('id_pengajuan_plp')->on('pengajuan_plp')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_plp', 'FK_PMB_PLP')
                ->references('nip')->on('plp')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('detail_pembelian', function (Blueprint $table) {
            $table->string('id_pembelian', 30);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_dibeli');
            $table->string('satuan', 30);
            $table->primary(['id_pembelian', 'kode_barang']);

            $table->foreign('id_pembelian', 'FK_DPMB_PMB')
                ->references('id_pembelian')->on('pembelian')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_DPMB_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pembelian');
        Schema::dropIfExists('pembelian');
        Schema::dropIfExists('detail_pengajuan_dosen');
        Schema::dropIfExists('pengajuan_dosen');
        Schema::dropIfExists('pengajuan_plp');
    }
};
