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
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->longText('condition')->nullable();
            $table->integer('category');
            $table->integer('place');
            $table->integer('group');
            $table->integer('number');
            $table->date('date_of_receipt')->nullable();
            $table->date('date_of_retirement')->nullable();
            $table->date('date_of_accounting')->nullable();
            $table->decimal('acquisition_cost', total: 8, places: 2)->nullable();
            $table->json('project');
            $table->json('receipt');
            $table->string('supplier')->nullable();
            $table->date('guarantee_until')->nullable();
            $table->date('next_technical_inspection')->nullable();
            $table->boolean('borrowable');
            $table->json('image');
            $table->integer('parent_item')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
