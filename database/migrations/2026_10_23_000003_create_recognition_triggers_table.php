<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recognition_triggers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('rule');
            $table->string('title');
            $table->text('summary');
            $table->timestamp('deferred_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'resolved_at']);
        });

        Schema::create('contribution_recognition_trigger', function (Blueprint $table) {
            $table->foreignId('contribution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recognition_trigger_id')->constrained()->cascadeOnDelete();

            $table->primary(['contribution_id', 'recognition_trigger_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contribution_recognition_trigger');
        Schema::dropIfExists('recognition_triggers');
    }
};
