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
        Schema::table('lending_requests', function (Blueprint $table): void {
            $table->string('ab_username')->nullable();
            $table->string('hv_username')->nullable();
            $table->string('deposit_paid_username')->nullable();
            $table->string('issued_username')->nullable();
            $table->string('returned_username')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lending_requests', function ($table): void {
            $table->dropColumn('ab_username');
            $table->dropColumn('hv_username');
            $table->dropColumn('deposit_paid_username');
            $table->dropColumn('issued_username');
            $table->dropColumn('returned_username');
        });
    }
};
