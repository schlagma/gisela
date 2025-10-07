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
        Schema::table('users', function($table) {
            $table->string('keycloak_id');
            $table->longText('keycloak_token');
            $table->longText('keycloak_refresh_token');
            $table->dropColumn('email_verified_at');
            $table->dropColumn('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function($table) {
            $table->dropColumn('keycloak_id');
            $table->dropColumn('keycloak_token');
            $table->dropColumn('keycloak_refresh_token');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
        });
    }
};
