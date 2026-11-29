<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->longText('template_html')->nullable()->after('template_isi');
            $table->json('form_fields')->nullable()->after('template_html');
            $table->json('template_settings')->nullable()->after('form_fields');
            $table->string('source_pdf_path')->nullable()->after('template_settings');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->dropColumn([
                'template_html',
                'form_fields',
                'template_settings',
                'source_pdf_path',
            ]);
        });
    }
};
