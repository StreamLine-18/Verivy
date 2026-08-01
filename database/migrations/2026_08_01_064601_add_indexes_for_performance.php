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
        Schema::table('projects', function (Blueprint $table) {
            $table->index('status');
            $table->index('year');
            $table->index('user_id');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->index('project_id');
        });

        Schema::table('approval_histories', function (Blueprint $table) {
            $table->index('project_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['year']);
            $table->dropIndex(['user_id']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
        });

        Schema::table('approval_histories', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
        });
    }
};
