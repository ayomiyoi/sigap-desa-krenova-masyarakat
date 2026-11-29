<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_penomoran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_surat_id')
                ->constrained('jenis_surat')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('counter')->default(0);
            $table->timestamps();

            $table->unique(['jenis_surat_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_penomoran');
    }
};
