<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table): void {
            $table->bigIncrements('id_transaksi');
            $table->foreignId('id_usaha')->constrained('usaha', 'id_usaha')->cascadeOnDelete();
            $table->foreignId('id_pesan')->constrained('pesan', 'id_pesan')->cascadeOnDelete();
            $table->foreignId('id_pencatat')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->date('tanggal')->nullable();
            $table->string('item')->nullable();
            $table->decimal('jumlah', 15, 3)->nullable();
            $table->string('satuan')->nullable();
            $table->unsignedBigInteger('harga_total')->nullable();
            $table->enum('jenis', ['pemasukan', 'pengeluaran'])->nullable();
            $table->enum('klasifikasi', ['usaha', 'pribadi'])->nullable();
            $table->enum('status', ['Menunggu Konfirmasi', 'Tersimpan', 'Dibatalkan', 'Kedaluwarsa'])
                ->default('Menunggu Konfirmasi');
            $table->unsignedInteger('versi')->default(1);
            $table->timestamp('kedaluwarsa_pada')->nullable()->index();
            $table->timestamps();
            $table->index(['id_usaha', 'status', 'tanggal']);
            $table->index(['id_pencatat', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
