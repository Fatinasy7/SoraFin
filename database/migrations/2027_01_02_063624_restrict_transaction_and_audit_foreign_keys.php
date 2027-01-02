<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table): void {
            $table->dropForeign(['id_usaha']);
            $table->dropForeign(['id_pesan']);
            $table->dropForeign(['id_pencatat']);

            $table->foreign('id_usaha')->references('id_usaha')->on('usaha')->restrictOnDelete();
            $table->foreign('id_pesan')->references('id_pesan')->on('pesan')->restrictOnDelete();
            $table->foreign('id_pencatat')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });

        Schema::table('audit_log', function (Blueprint $table): void {
            $table->dropForeign(['id_transaksi']);
            $table->dropForeign(['id_pengubah']);

            $table->foreign('id_transaksi')->references('id_transaksi')->on('transaksi')->restrictOnDelete();
            $table->foreign('id_pengubah')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table): void {
            $table->dropForeign(['id_transaksi']);
            $table->dropForeign(['id_pengubah']);

            $table->foreign('id_transaksi')->references('id_transaksi')->on('transaksi')->cascadeOnDelete();
            $table->foreign('id_pengubah')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
        });

        Schema::table('transaksi', function (Blueprint $table): void {
            $table->dropForeign(['id_usaha']);
            $table->dropForeign(['id_pesan']);
            $table->dropForeign(['id_pencatat']);

            $table->foreign('id_usaha')->references('id_usaha')->on('usaha')->cascadeOnDelete();
            $table->foreign('id_pesan')->references('id_pesan')->on('pesan')->cascadeOnDelete();
            $table->foreign('id_pencatat')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
        });
    }
};
