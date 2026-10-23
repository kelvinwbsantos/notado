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
        Schema::table('users', function (Blueprint $table) {
            $table->date('hired_on')->nullable()->after('job_title');
            // "MM-DD" only: the year isn't needed to celebrate a birthday.
            $table->char('birthday', 5)->nullable()->after('hired_on');
        });

        Schema::table('recognition_triggers', function (Blueprint $table) {
            // Occasions (birthday, work anniversary) aren't tied to a contribution kind.
            $table->string('kind')->nullable()->change();
            $table->date('due_on')->nullable()->after('summary');

            $table->unique(['user_id', 'rule', 'due_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recognition_triggers', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'rule', 'due_on']);
            $table->dropColumn('due_on');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['hired_on', 'birthday']);
        });
    }
};
