<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preferensi_klasifikasi', function (Blueprint $table): void {
            $table->bigIncrements('id_preferensi');
            $table->foreignId('id_usaha')->constrained('usaha', 'id_usaha')->cascadeOnDelete();
            $table->string('kata_kunci_item');
            $table->enum('klasifikasi', ['usaha', 'pribadi']);
            $table->unsignedInteger('jumlah_koreksi')->default(1);
            $table->timestamps();
            $table->unique(['id_usaha', 'kata_kunci_item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preferensi_klasifikasi');
    }
};
