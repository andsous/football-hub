<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
            }

            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->string('name', 255);
            $table->string('short_name', 255)->nullable();
            $table->string('crest_url', 512)->nullable();
            $table->timestamps();
            $table->index('name');
            $table->index('short_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
