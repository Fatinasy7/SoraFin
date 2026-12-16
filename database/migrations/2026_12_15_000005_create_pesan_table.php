<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan', function (Blueprint $table): void {
            $table->bigIncrements('id_pesan');
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('id_klien', 100);
            $table->enum('sumber', ['web_suara', 'web_teks']);
            $table->enum('tipe', ['audio', 'teks']);
            $table->text('isi_teks_transkrip')->nullable();
            $table->timestamp('waktu');
            $table->timestamps();
            $table->unique(['id_pengguna', 'id_klien']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan');
    }
};
