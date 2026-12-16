<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table): void {
            $table->bigIncrements('id_audit');
            $table->foreignId('id_transaksi')->constrained('transaksi', 'id_transaksi')->cascadeOnDelete();
            $table->foreignId('id_pengubah')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru');
            $table->timestamp('waktu');
            $table->timestamps();
            $table->index(['id_transaksi', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
