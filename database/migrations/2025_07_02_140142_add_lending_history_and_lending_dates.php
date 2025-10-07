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
        Schema::table('lending_requests', function (Blueprint $table) {
            $table->json('edit_history')->nullable();
            $table->string('issued_name')->nullable();
            $table->datetime('issued_date')->nullable();
            $table->string('returned_name')->nullable();
            $table->datetime('returned_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lending_requests', function($table) {
            $table->dropColumn('edit_history');
            $table->dropColumn('issued_name');
            $table->dropColumn('issued_date');
            $table->dropColumn('returned_name');
            $table->dropColumn('returned_date');
        });
    }
};
