<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('satuan_pakai', 30)->nullable()->after('satuan');
            $table->decimal('harga_satuan', 14, 2)->nullable()->after('foto');
            $table->date('harga_diperbarui')->nullable()->after('harga_satuan');
            $table->string('catatan_harga', 255)->nullable()->after('harga_diperbarui');
        });

        Schema::table('detail_pengajuan_dosen', function (Blueprint $table) {
            $table->string('id_pengajuan_plp', 30)->nullable()->after('jumlah_diminta');

            $table->foreign('id_pengajuan_plp', 'FK_DPD_PPLP')
                ->references('id_pengajuan_plp')->on('pengajuan_plp')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        $pengajuanTertaut = DB::table('pengajuan_dosen')
            ->whereNotNull('id_pengajuan_plp')
            ->select(['id_pengajuan_dosen', 'id_pengajuan_plp'])
            ->get();

        foreach ($pengajuanTertaut as $baris) {
            DB::table('detail_pengajuan_dosen')
                ->where('id_pengajuan_dosen', $baris->id_pengajuan_dosen)
                ->update(['id_pengajuan_plp' => $baris->id_pengajuan_plp]);
        }

        Schema::table('pengajuan_plp', function (Blueprint $table) {
            $table->decimal('harga_satuan', 14, 2)->nullable()->after('pesan');
            $table->integer('pesan_tambahan')->default(0)->after('harga_satuan');
            $table->text('catatan_kalab')->nullable()->after('catatan');
            $table->string('nip_kajur', 30)->nullable()->after('catatan_kalab');
            $table->string('keputusan_kajur', 30)->nullable()->after('nip_kajur');
            $table->date('tanggal_keputusan_kajur')->nullable()->after('keputusan_kajur');
            $table->text('catatan_kajur')->nullable()->after('tanggal_keputusan_kajur');

            $table->foreign('nip_kajur', 'FK_PPLP_KJR')
                ->references('nip')->on('dosen')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_plp', function (Blueprint $table) {
            $table->dropForeign('FK_PPLP_KJR');
            $table->dropColumn([
                'harga_satuan',
                'pesan_tambahan',
                'catatan_kalab',
                'nip_kajur',
                'keputusan_kajur',
                'tanggal_keputusan_kajur',
                'catatan_kajur',
            ]);
        });

        Schema::table('detail_pengajuan_dosen', function (Blueprint $table) {
            $table->dropForeign('FK_DPD_PPLP');
            $table->dropColumn('id_pengajuan_plp');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn([
                'satuan_pakai',
                'harga_satuan',
                'harga_diperbarui',
                'catatan_harga',
            ]);
        });
    }
};
