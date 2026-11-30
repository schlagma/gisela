<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The id_token belongs to one login and is kept in its session now, so a
 * second login on another device no longer overwrites the one the first needs
 * to log out. The remember token was never used: logins come from the OpenID
 * Connect provider and are not remembered.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['id_token', 'remember_token']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->longText('id_token')->nullable();
            $table->rememberToken();
        });
    }
};
