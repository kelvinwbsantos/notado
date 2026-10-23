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
        Schema::create('jira_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('jira_id')->unique();
            $table->string('key')->unique();
            $table->string('summary');
            $table->string('status');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // A fact about who did what on an issue: delivered, reviewed, tested or helped.
        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('jira_issue_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('confirmed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind');
            $table->string('description');
            $table->string('external_id')->nullable()->unique();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['user_id', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contributions');
        Schema::dropIfExists('jira_issues');
    }
};
