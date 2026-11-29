<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_verifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_id')
                ->constrained('surat')
                ->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('scanned_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_verifikasi');
    }
};
