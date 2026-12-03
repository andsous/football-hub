<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->foreignId('championship_id')
                ->constrained('championships')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('home_team_id')
                ->constrained('teams')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('away_team_id')
                ->constrained('teams')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('scheduled_at');
            $table->string('status', 32);
            $table->string('venue', 255)->nullable();
            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['championship_id', 'status', 'scheduled_at']);
            $table->index(['home_team_id', 'status', 'scheduled_at']);
            $table->index(['away_team_id', 'status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
