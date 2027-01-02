<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->bigIncrements('id_pengguna');
            $table->foreignId('id_usaha')->constrained('usaha', 'id_usaha')->cascadeOnDelete();
            $table->text('email_terenkripsi');
            $table->string('email_hash')->unique();
            $table->string('google_id')->nullable()->unique();
            $table->string('nama');
            $table->enum('peran', ['pemilik'])->default('pemilik');
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};
