<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('keycloak_id', 'sub');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('sub')->nullable()->change();
            $table->longText('id_token')->nullable()->change();
            $table->dropColumn(['keycloak_token', 'keycloak_refresh_token']);
        });

        // Existing users get their "sub" assigned on their next login
        DB::table('users')->update(['sub' => null]);

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('sub');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['sub']);
        });

        DB::table('users')->whereNull('sub')->update(['sub' => '']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('sub')->nullable(false)->change();
            $table->longText('id_token')->nullable(false)->change();
            $table->longText('keycloak_token')->nullable();
            $table->longText('keycloak_refresh_token')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('sub', 'keycloak_id');
        });
    }
};
