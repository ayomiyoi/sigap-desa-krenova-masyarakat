<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->string('instruksi_penanggung_jawab', 100)->nullable()->after('catatan_kades');
            $table->date('instruksi_target_selesai')->nullable()->after('instruksi_penanggung_jawab');
            $table->text('alasan_peninjauan')->nullable()->after('instruksi_target_selesai');
            $table->string('bukti_peninjauan')->nullable()->after('alasan_peninjauan');
            $table->text('catatan_validasi')->nullable()->after('bukti_peninjauan');
        });
    }

    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->dropColumn([
                'instruksi_penanggung_jawab',
                'instruksi_target_selesai',
                'alasan_peninjauan',
                'bukti_peninjauan',
                'catatan_validasi',
            ]);
        });
    }
};
