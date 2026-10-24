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
        // The OAuth grant linking this Notado installation to one Jira Cloud site.
        Schema::create('jira_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('account_name')->nullable();
            $table->string('cloud_id')->nullable();
            $table->string('site_url')->nullable();
            $table->string('site_name')->nullable();
            $table->json('available_sites')->nullable();
            $table->text('access_token');
            $table->text('refresh_token');
            $table->timestamp('expires_at');
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jira_connections');
    }
};
