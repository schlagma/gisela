<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns referencing another table, and what happens to their rows when the referenced row is deleted.
     *
     * @var list<array{table: literal-string, column: literal-string, on: literal-string, delete: 'restrict'|'cascade'|'set null'}>
     */
    private array $keys = [
        ['table' => 'items', 'column' => 'group', 'on' => 'groups', 'delete' => 'restrict'],
        ['table' => 'items', 'column' => 'category', 'on' => 'categories', 'delete' => 'restrict'],
        ['table' => 'items', 'column' => 'place', 'on' => 'places', 'delete' => 'restrict'],
        ['table' => 'items', 'column' => 'parent_item', 'on' => 'items', 'delete' => 'set null'],
        ['table' => 'lending_requests', 'column' => 'group_id', 'on' => 'groups', 'delete' => 'restrict'],
        ['table' => 'lending_items', 'column' => 'item', 'on' => 'items', 'delete' => 'restrict'],
        ['table' => 'inventory_images', 'column' => 'item_id', 'on' => 'items', 'delete' => 'restrict'],
        ['table' => 'inventory_attachments', 'column' => 'item_id', 'on' => 'items', 'delete' => 'restrict'],
        ['table' => 'item_edit_history', 'column' => 'item', 'on' => 'items', 'delete' => 'restrict'],
        ['table' => 'group_roles', 'column' => 'group', 'on' => 'groups', 'delete' => 'cascade'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->abortOnMissingReferences();

        foreach ($this->keys as $key) {
            match ($key['delete']) {
                'cascade' => $this->orphans($key)->delete(),
                'set null' => DB::table($key['table'])->whereIn('id', $this->orphans($key)->pluck('id'))->update([$key['column'] => null]),
                'restrict' => null,
            };

            // MySQL and MariaDB require the same type as the referenced column
            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->unsignedBigInteger($key['column'])->nullable($key['delete'] === 'set null')->change();
            });

            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->foreign($key['column'])->references('id')->on($key['on'])->onDelete($key['delete']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_reverse($this->keys) as $key) {
            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->dropForeign([$key['column']]);
            });

            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->integer($key['column'])->nullable($key['delete'] === 'set null')->change();
            });
        }
    }

    /**
     * Inventory and lendings are not deleted because of a missing reference. Checked
     * before the first change, as MySQL and MariaDB cannot roll back schema changes.
     */
    private function abortOnMissingReferences(): void
    {
        $errors = [];
        foreach ($this->keys as $key) {
            if ($key['delete'] !== 'restrict') {
                continue;
            }

            foreach ($this->orphans($key)->get(['id', $key['column'].' as reference']) as $row) {
                $errors[] = "{$key['table']} {$row->id}: {$key['column']} {$row->reference} does not exist in {$key['on']}";
            }
        }

        if ($errors !== []) {
            throw new RuntimeException("Assign these rows to an existing record or delete them, then migrate again:\n".implode("\n", $errors));
        }
    }

    /**
     * Rows whose referenced row does not exist.
     *
     * @param  array{table: literal-string, column: literal-string, on: literal-string, delete: string}  $key
     */
    private function orphans(array $key): Builder
    {
        return DB::table($key['table'])
            ->whereNotNull($key['column'])
            ->whereNotIn($key['column'], DB::table($key['on'])->select('id'));
    }
};
