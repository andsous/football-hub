<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resource_syncs', function (Blueprint $table) {
            $table->date('window_from')->nullable()->after('records_count');
            $table->date('window_to')->nullable()->after('window_from');
            $table->json('synced_ids')->nullable()->after('window_to');
        });
    }

    public function down(): void
    {
        Schema::table('resource_syncs', function (Blueprint $table) {
            $table->dropColumn(['window_from', 'window_to', 'synced_ids']);
        });
    }
};
