<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table): void {
            $table->bigIncrements('id_laporan');
            $table->foreignId('id_usaha')->constrained('usaha', 'id_usaha')->cascadeOnDelete();
            $table->enum('jenis', ['laba-rugi', 'arus kas']);
            $table->string('periode', 20);
            $table->string('berkas');
            $table->timestamp('waktu_dibuat');
            $table->timestamps();
            $table->index(['id_usaha', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
