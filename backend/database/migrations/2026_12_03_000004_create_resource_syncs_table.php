<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_syncs', function (Blueprint $table) {
            $table->id();
            $table->string('resource_key', 64)->unique();
            $table->timestamp('last_synced_at');
            $table->unsignedInteger('records_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_syncs');
    }
};
