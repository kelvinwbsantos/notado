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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('jira_project_key')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('job_title')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('job_title');
            $table->string('jira_account_id')->nullable()->unique()->after('avatar');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('name')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
            $table->dropUnique(['jira_account_id']);
            $table->dropColumn(['job_title', 'avatar', 'jira_account_id']);
        });

        Schema::dropIfExists('teams');
    }
};
