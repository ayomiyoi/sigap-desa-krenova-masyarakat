<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_warga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warga_id')
                ->constrained('warga')
                ->cascadeOnDelete();
            $table->enum('tipe', ['lahir', 'wafat', 'pindah_masuk', 'pindah_keluar']);
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['warga_id', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_warga');
    }
};
