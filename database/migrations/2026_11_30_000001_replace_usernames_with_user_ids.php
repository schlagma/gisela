<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns referencing a user by username, with the column holding the
     * display name stored alongside, and the new user ID column.
     *
     * @var list<array{table: literal-string, username: literal-string, name: literal-string, userId: literal-string}>
     */
    private array $columns = [
        ['table' => 'lending_requests', 'username' => 'username', 'name' => 'name', 'userId' => 'user_id'],
        ['table' => 'lending_requests', 'username' => 'ab_username', 'name' => 'ab_name', 'userId' => 'ab_user_id'],
        ['table' => 'lending_requests', 'username' => 'hv_username', 'name' => 'hv_name', 'userId' => 'hv_user_id'],
        ['table' => 'lending_requests', 'username' => 'deposit_paid_username', 'name' => 'deposit_paid_name', 'userId' => 'deposit_paid_user_id'],
        ['table' => 'lending_requests', 'username' => 'issued_username', 'name' => 'issued_name', 'userId' => 'issued_user_id'],
        ['table' => 'lending_requests', 'username' => 'returned_username', 'name' => 'returned_name', 'userId' => 'returned_user_id'],
        ['table' => 'lending_messages', 'username' => 'username', 'name' => 'name', 'userId' => 'user_id'],
        ['table' => 'lending_edit_history', 'username' => 'username', 'name' => 'name', 'userId' => 'user_id'],
        ['table' => 'item_edit_history', 'username' => 'username', 'name' => 'name', 'userId' => 'user_id'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Users from the OpenID Connect provider do not necessarily have an email address
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
        });

        foreach ($this->columns as $column) {
            Schema::table($column['table'], function (Blueprint $table) use ($column): void {
                $table->foreignId($column['userId'])->nullable()->constrained('users')->nullOnDelete();
            });
        }

        $this->createPlaceholderUsers();

        foreach ($this->columns as $column) {
            DB::table($column['table'])->update([
                $column['userId'] => DB::raw("(select id from users where users.username = {$column['table']}.{$column['username']})"),
            ]);
        }

        foreach ($this->columns as $column) {
            Schema::table($column['table'], function (Blueprint $table) use ($column): void {
                $table->dropColumn($column['username']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->columns as $column) {
            $required = $column['table'] !== 'lending_requests' || $column['username'] === 'username';

            Schema::table($column['table'], function (Blueprint $table) use ($column): void {
                $table->string($column['username'])->nullable();
            });

            DB::table($column['table'])->update([
                $column['username'] => DB::raw("(select username from users where users.id = {$column['table']}.{$column['userId']})"),
            ]);

            if ($required) {
                DB::table($column['table'])->whereNull($column['username'])->update([$column['username'] => '']);

                Schema::table($column['table'], function (Blueprint $table) use ($column): void {
                    $table->string($column['username'])->nullable(false)->change();
                });
            }

            Schema::table($column['table'], function (Blueprint $table) use ($column): void {
                $table->dropConstrainedForeignId($column['userId']);
            });
        }
    }

    /**
     * Create users for usernames that are referenced but have never logged in.
     * They are linked to their account at the provider on their first login.
     */
    private function createPlaceholderUsers(): void
    {
        $known = DB::table('users')->pluck('username')->flip();
        $missing = [];

        foreach ($this->columns as $column) {
            $rows = DB::table($column['table'])
                ->select($column['username'].' as username', $column['name'].' as name')
                ->whereNotNull($column['username'])
                ->where($column['username'], '!=', '')
                ->get();

            foreach ($rows as $row) {
                if (! $known->has($row->username)) {
                    $missing[$row->username] ??= $row->name ?: $row->username;
                }
            }
        }

        foreach ($missing as $username => $name) {
            DB::table('users')->insert([
                'username' => $username,
                'name' => $name,
                'email' => null,
                'groups' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
