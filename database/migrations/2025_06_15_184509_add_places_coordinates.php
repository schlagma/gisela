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
        Schema::table('places', function (Blueprint $table): void {
            $table->decimal('latitude', total: 9, places: 6)->nullable();
            $table->decimal('longitude', total: 9, places: 6)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('places', function ($table): void {
            $table->dropColumn('latitude');
            $table->dropColumn('longitude');
        });
    }
};
