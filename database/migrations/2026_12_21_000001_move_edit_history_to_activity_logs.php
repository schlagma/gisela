<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves the edit histories of items and lending requests into the activity log, which replaces them.
 */
return new class extends Migration
{
    /**
     * The old actions of each history and their activity log action.
     *
     * @var array<literal-string, array{subject: literal-string, column: literal-string, on: literal-string, label: literal-string, actions: array<string, string>}>
     */
    private array $histories = [
        'item_edit_history' => [
            'subject' => 'item',
            'column' => 'item',
            'on' => 'items',
            'label' => 'title',
            'actions' => [
                'create' => 'item.created',
                'update' => 'item.updated',
                'retire' => 'item.retired',
                'add_image' => 'item.image_added',
                'remove_image' => 'item.image_removed',
                'add_attachment' => 'item.attachment_added',
                'update_attachment' => 'item.attachment_updated',
                'remove_attachment' => 'item.attachment_removed',
            ],
        ],
        'lending_edit_history' => [
            'subject' => 'lending',
            'column' => 'lending',
            'on' => 'lending_requests',
            'label' => 'project_name',
            'actions' => [
                'create' => 'lending.created',
                'update' => 'lending.updated',
                'change_status' => 'lending.status_changed',
                'set_deposit' => 'lending.deposit_set',
            ],
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->histories as $table => $history) {
            DB::table($table)
                ->leftJoin($history['on'], $history['on'].'.id', '=', $table.'.'.$history['column'])
                ->select($table.'.*', $history['on'].'.'.$history['label'].' as subject_label')
                ->orderBy($table.'.id')
                ->chunk(500, function ($entries) use ($history): void {
                    DB::table('activity_logs')->insert($entries->map(fn (object $entry): array => [
                        'user_id' => $entry->user_id,
                        'actor_name' => $entry->name,
                        'action' => $history['actions'][$entry->action] ?? $history['subject'].'.updated',
                        'subject_type' => $history['subject'],
                        'subject_id' => (string) $entry->{$history['column']},
                        'subject_label' => $entry->subject_label,
                        'created_at' => $entry->date,
                    ])->all());
                });

            Schema::drop($table);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->histories as $table => $history) {
            Schema::create($table, function (Blueprint $blueprint) use ($history): void {
                $blueprint->id();
                $blueprint->unsignedBigInteger($history['column']);
                $blueprint->string('name');
                $blueprint->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $blueprint->string('action');
                $blueprint->dateTime('date');
                $blueprint->timestamps();

                $foreign = $blueprint->foreign($history['column'])->references('id')->on($history['on']);
                $history['subject'] === 'lending' ? $foreign->cascadeOnDelete() : $foreign->restrictOnDelete();
            });

            $actions = array_flip($history['actions']);
            DB::table('activity_logs')
                ->where('subject_type', $history['subject'])
                ->whereIn('action', array_keys($actions))
                ->orderBy('id')
                ->chunk(500, function ($entries) use ($table, $history, $actions): void {
                    // entries of deleted subjects would violate the foreign key
                    $existing = DB::table($history['on'])->whereIn('id', $entries->pluck('subject_id')->map(intval(...)))->pluck('id')->map(intval(...))->all();
                    $entries = $entries->filter(fn (object $entry): bool => in_array((int) $entry->subject_id, $existing, true));

                    DB::table($table)->insert($entries->map(fn (object $entry): array => [
                        $history['column'] => (int) $entry->subject_id,
                        'name' => $entry->actor_name ?? '',
                        'user_id' => $entry->user_id,
                        'action' => $actions[$entry->action],
                        'date' => $entry->created_at,
                    ])->all());
                });

            DB::table('activity_logs')->where('subject_type', $history['subject'])->whereIn('action', array_keys($actions))->delete();
        }
    }
};
