<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Several create migrations were changed after they had already run on
 * existing installations, so those installations differ from the schema the
 * migrations describe:
 *
 * - the timestamps of these tables were added, so the columns are missing
 *   there while Eloquent writes them on every create and update;
 * - lending_requests.messages and lending_requests.edit_history were removed,
 *   so the unused columns are still there. Messages and the edit history live
 *   in their own tables now, and no installation has lending requests yet.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = ['items', 'categories', 'places', 'groups', 'lending_requests'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                if (! Schema::hasColumn($table, 'created_at')) {
                    $blueprint->timestamp('created_at')->nullable();
                }

                if (! Schema::hasColumn($table, 'updated_at')) {
                    $blueprint->timestamp('updated_at')->nullable();
                }
            });
        }

        foreach (['messages', 'edit_history'] as $column) {
            if (Schema::hasColumn('lending_requests', $column)) {
                Schema::table('lending_requests', function (Blueprint $blueprint) use ($column): void {
                    $blueprint->dropColumn($column);
                });
            }
        }
    }
};
