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
        Schema::table('teams', function (Blueprint $table) {
            // Which workflow statuses mean review or test, e.g. {"Code Review": "review"}.
            $table->json('jira_status_roles')->nullable()->after('jira_project_key');
            $table->timestamp('jira_synced_at')->nullable()->after('jira_status_roles');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['jira_status_roles', 'jira_synced_at']);
        });
    }
};
