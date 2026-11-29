<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ttd_path')->nullable()->after('rt_id');
            $table->timestamp('ttd_updated_at')->nullable()->after('ttd_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ttd_path', 'ttd_updated_at']);
        });
    }
};
