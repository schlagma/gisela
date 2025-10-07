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
        Schema::create('lending_requests', function (Blueprint $table) {
            $table->id('id');
            $table->string('username');
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('address');
            $table->string('organization')->nullable();
            $table->string('project_name');
            $table->longText('project_description');
            $table->date('project_begin');
            $table->date('project_end');
            $table->dateTime('pickup');
            $table->dateTime('return');
            $table->longText('notes')->nullable();
            $table->boolean('terms_accepted');
            $table->integer('group_id');
            $table->string('status');
            $table->decimal('deposit', total: 8, places: 2)->nullable();
            $table->dateTime('deposit_paid_date')->nullable();
            $table->string('deposit_paid_name')->nullable();
            $table->dateTime('ab_ok_date')->nullable();
            $table->string('ab_name')->nullable();
            $table->dateTime('hv_ok_date')->nullable();
            $table->string('hv_name')->nullable();
            $table->dateTime('reject_date')->nullable();
            $table->string('reject_name')->nullable();
            $table->longText('reject_reason')->nullable();
            $table->json('messages')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lending_requests');
    }
};
