<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user', function (Blueprint $table) {
            $table->string('id_user', 30)->primary();
            $table->string('username', 100)->unique('UQ_user_username');
            $table->string('password_hash', 255);
            $table->string('nama', 150);
            $table->string('email', 150)->unique('UQ_user_email');
            $table->string('role', 30);
        });

        Schema::create('jabatan', function (Blueprint $table) {
            $table->string('id_jabatan', 20)->primary();
            $table->string('nama_jabatan', 100);
        });

        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->string('nim', 20)->primary();
            $table->string('id_user', 30)->unique('UQ_mahasiswa_id_user');
            $table->string('prodi', 100);
            $table->string('kelas', 20);

            $table->foreign('id_user', 'FK_MHS_USER')
                ->references('id_user')->on('user')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('dosen', function (Blueprint $table) {
            $table->string('nip', 30)->primary();
            $table->string('id_user', 30)->unique('UQ_dosen_id_user');
            $table->string('id_jabatan', 20);
            $table->string('prodi', 100);
            $table->string('lab', 100)->nullable();

            $table->foreign('id_user', 'FK_DSN_USER')
                ->references('id_user')->on('user')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign('id_jabatan', 'FK_DSN_JAB')
                ->references('id_jabatan')->on('jabatan')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('kalab', function (Blueprint $table) {
            $table->string('nip', 30)->primary();

            $table->foreign('nip', 'FK_KLB_DSN')
                ->references('nip')->on('dosen')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('plp', function (Blueprint $table) {
            $table->string('nip', 30)->primary();
            $table->string('id_user', 30)->unique('UQ_plp_id_user');
            $table->string('lab', 100);

            $table->foreign('id_user', 'FK_PLP_USER')
                ->references('id_user')->on('user')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('teknisi', function (Blueprint $table) {
            $table->string('nip', 30)->primary();
            $table->string('id_user', 30)->unique('UQ_teknisi_id_user');
            $table->string('lab', 100);

            $table->foreign('id_user', 'FK_TEK_USER')
                ->references('id_user')->on('user')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teknisi');
        Schema::dropIfExists('plp');
        Schema::dropIfExists('kalab');
        Schema::dropIfExists('dosen');
        Schema::dropIfExists('mahasiswa');
        Schema::dropIfExists('jabatan');
        Schema::dropIfExists('user');
    }
};
