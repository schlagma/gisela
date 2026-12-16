<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables whose rows belong to a lending request.
     *
     * @var list<literal-string>
     */
    private array $tables = ['lending_items', 'lending_messages', 'lending_edit_history'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            // Left over from deleted lending requests; the foreign key could not be added with them
            DB::table($table)->whereNotExists(function (Builder $query) use ($table): void {
                $query->from('lending_requests')->whereColumn('lending_requests.id', $table.'.lending');
            })->delete();

            // MySQL and MariaDB require the same type as the referenced column
            Schema::table($table, function (Blueprint $table): void {
                $table->unsignedBigInteger('lending')->change();
            });

            Schema::table($table, function (Blueprint $table): void {
                $table->foreign('lending')->references('id')->on('lending_requests')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropForeign(['lending']);
            });

            Schema::table($table, function (Blueprint $table): void {
                $table->integer('lending')->change();
            });
        }
    }
};
