<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan', function (Blueprint $table): void {
            $table->bigIncrements('id_persetujuan');
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('versi_pemberitahuan');
            $table->timestamp('waktu_persetujuan');
            $table->enum('status', ['setuju', 'ditarik']);
            $table->timestamps();
            $table->index(['id_pengguna', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan');
    }
};
