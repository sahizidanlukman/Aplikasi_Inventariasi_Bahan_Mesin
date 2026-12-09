<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_mhs', function (Blueprint $table) {
            $table->string('id_permintaan', 30)->primary();
            $table->string('nim', 20);
            $table->string('id_pengajuan_dosen', 30);
            $table->date('tanggal_permintaan');
            $table->string('tipe_ambil', 30);
            $table->decimal('total_jatah', 10, 2)->nullable();
            $table->decimal('jumlah', 10, 2);
            $table->decimal('sisa_ambil', 10, 2)->nullable();
            $table->decimal('jatah_minus', 10, 2)->nullable();
            $table->string('jenis_kompensasi', 50)->nullable();
            $table->decimal('kompensasi', 12, 2)->nullable();
            $table->text('alasan_overlimit')->nullable();
            $table->string('kelas', 20)->nullable();
            $table->string('sub_praktikum', 100)->nullable();
            $table->string('status', 50);
            $table->text('catatan')->nullable();

            $table->foreign('nim', 'FK_PMHS_MHS')
                ->references('nim')->on('mahasiswa')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('id_pengajuan_dosen', 'FK_PMHS_PDSN')
                ->references('id_pengajuan_dosen')->on('pengajuan_dosen')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('form_pengambilan', function (Blueprint $table) {
            $table->string('id_form', 30)->primary();
            $table->string('id_permintaan', 30)->nullable()->unique('UQ_form_pengambilan_id_permintaan');
            $table->string('nip_dosen', 30)->nullable();
            $table->string('nip_teknisi', 30);
            $table->string('nomor_form', 50)->unique('UQ_form_pengambilan_nomor_form');
            $table->date('tanggal_ambil');
            $table->string('status_serah_terima', 50);
            $table->text('catatan')->nullable();

            $table->foreign('id_permintaan', 'FK_FRM_PMHS')
                ->references('id_permintaan')->on('permintaan_mhs')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_dosen', 'FK_FRM_DSN')
                ->references('nip')->on('dosen')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_teknisi', 'FK_FRM_TEK')
                ->references('nip')->on('teknisi')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('detail_pengambilan', function (Blueprint $table) {
            $table->string('id_form', 30);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_diambil');
            $table->string('kondisi_barang', 100)->nullable();
            $table->primary(['id_form', 'kode_barang']);

            $table->foreign('id_form', 'FK_DFRM_FRM')
                ->references('id_form')->on('form_pengambilan')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_DFRM_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('pemasukan', function (Blueprint $table) {
            $table->string('id_pemasukan', 30)->primary();
            $table->string('nip_teknisi', 30);
            $table->date('tanggal_masuk');
            $table->string('sumber_masuk', 100);
            $table->text('catatan')->nullable();
            $table->boolean('dicek_plp')->nullable();

            $table->foreign('nip_teknisi', 'FK_MSK_TEK')
                ->references('nip')->on('teknisi')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('detail_pemasukan', function (Blueprint $table) {
            $table->string('id_pemasukan', 30);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_masuk');
            $table->primary(['id_pemasukan', 'kode_barang']);

            $table->foreign('id_pemasukan', 'FK_DMSK_MSK')
                ->references('id_pemasukan')->on('pemasukan')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_DMSK_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->string('id_pengeluaran', 30)->primary();
            $table->string('nip_teknisi', 30);
            $table->date('tanggal_keluar');
            $table->string('keperluan', 100);
            $table->text('catatan')->nullable();
            $table->boolean('dicek_plp')->nullable();

            $table->foreign('nip_teknisi', 'FK_KLR_TEK')
                ->references('nip')->on('teknisi')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('detail_pengeluaran', function (Blueprint $table) {
            $table->string('id_pengeluaran', 30);
            $table->string('kode_barang', 20);
            $table->integer('jumlah_keluar');
            $table->integer('gagal_potong')->nullable();
            $table->primary(['id_pengeluaran', 'kode_barang']);

            $table->foreign('id_pengeluaran', 'FK_DKLR_KLR')
                ->references('id_pengeluaran')->on('pengeluaran')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('kode_barang', 'FK_DKLR_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('stock_opname', function (Blueprint $table) {
            $table->string('id_opname', 30)->primary();
            $table->string('kode_barang', 20);
            $table->string('nip_teknisi', 30);
            $table->string('nip_plp', 30)->nullable();
            $table->date('tanggal_opname');
            $table->integer('stok_sistem');
            $table->integer('stok_fisik');
            $table->integer('selisih');
            $table->string('kondisi', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 50);
            $table->text('catatan_plp')->nullable();

            $table->foreign('kode_barang', 'FK_OPN_BRG')
                ->references('kode_barang')->on('barang')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_teknisi', 'FK_OPN_TEK')
                ->references('nip')->on('teknisi')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('nip_plp', 'FK_OPN_PLP')
                ->references('nip')->on('plp')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname');
        Schema::dropIfExists('detail_pengeluaran');
        Schema::dropIfExists('pengeluaran');
        Schema::dropIfExists('detail_pemasukan');
        Schema::dropIfExists('pemasukan');
        Schema::dropIfExists('detail_pengambilan');
        Schema::dropIfExists('form_pengambilan');
        Schema::dropIfExists('permintaan_mhs');
    }
};
