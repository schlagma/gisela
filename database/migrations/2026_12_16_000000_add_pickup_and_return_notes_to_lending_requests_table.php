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
            $table->longText('pickup_notes')->nullable()->after('pickup');
            $table->longText('return_notes')->nullable()->after('return');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lending_requests', function (Blueprint $table): void {
            $table->dropColumn(['pickup_notes', 'return_notes']);
        });
    }
};
