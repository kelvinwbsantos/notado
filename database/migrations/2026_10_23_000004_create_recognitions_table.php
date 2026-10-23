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
        Schema::create('culture_values', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('recognitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('trigger_id')->nullable()->constrained('recognition_triggers')->nullOnDelete();
            $table->string('title')->nullable();
            $table->text('message');
            $table->string('visibility');
            $table->timestamps();

            $table->index(['visibility', 'created_at']);
            $table->index(['recipient_id', 'created_at']);
        });

        Schema::create('culture_value_recognition', function (Blueprint $table) {
            $table->foreignId('culture_value_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recognition_id')->constrained()->cascadeOnDelete();

            $table->primary(['culture_value_id', 'recognition_id']);
        });

        Schema::create('recognition_celebrations', function (Blueprint $table) {
            $table->foreignId('recognition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['recognition_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recognition_celebrations');
        Schema::dropIfExists('culture_value_recognition');
        Schema::dropIfExists('recognitions');
        Schema::dropIfExists('culture_values');
    }
};
