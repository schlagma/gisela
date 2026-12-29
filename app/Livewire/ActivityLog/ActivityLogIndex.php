<?php

namespace App\Livewire\ActivityLog;

use App\Models\ActivityLog;
use App\Support\ActivityLogFormatter;
use DateTimeImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every logged change, for the administrators.
 */
class ActivityLogIndex extends Component
{
    use WithPagination;

    /** Pages of the subjects, by subject type. */
    private const array SUBJECT_ROUTES = [
        'item' => 'items-view',
        'lending' => 'lending-view',
        'group' => 'groups-view',
        'place' => 'places-view',
        'category' => 'categories-edit',
    ];

    #[Url]
    public string $search = '';

    #[Url]
    public string $actor = '';

    /** @var list<string> */
    #[Url]
    public array $actions = [];

    #[Url]
    public string $from = '';

    #[Url]
    public string $until = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorize('activity-log.view');

        $logs = $this->query()->latest()->orderByDesc('id')->paginate(25);

        return view('livewire.activity-log.activity-log-index', [
            'logs' => $logs,
            'subjectUrls' => $this->subjectUrls($logs),
            'actionOptions' => ActivityLog::query()->distinct()->pluck('action')
                ->mapWithKeys(fn (string $action): array => [$action => ActivityLogFormatter::action($action)])
                ->sort(),
        ])->title(__('activity_log.title'));
    }

    /** @return Builder<ActivityLog> */
    private function query(): Builder
    {
        return ActivityLog::query()
            ->when($this->actions !== [], fn (Builder $q) => $q->whereIn('action', $this->actions))
            ->when($this->search !== '', fn (Builder $q) => $q->whereLike('subject_label', '%'.$this->search.'%'))
            ->when($this->actor !== '', fn (Builder $q) => $q->whereLike('actor_name', '%'.$this->actor.'%'))
            ->when($this->date($this->from), fn (Builder $q, Carbon $from) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($this->date($this->until), fn (Builder $q, Carbon $until) => $q->where('created_at', '<', $until->addDay()->startOfDay()));
    }

    /** A date as the date input sends it; null when empty or invalid. */
    private function date(string $value): ?Carbon
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date === false ? null : Date::instance($date);
    }

    /**
     * Links to the subjects that still exist, by log id.
     *
     * @param  LengthAwarePaginator<int, ActivityLog>  $logs
     * @return array<int, string>
     */
    private function subjectUrls(LengthAwarePaginator $logs): array
    {
        $logs = collect($logs->items());

        $urls = [];
        foreach (self::SUBJECT_ROUTES as $type => $route) {
            $class = Relation::getMorphedModel($type);
            $entries = $logs->where('subject_type', $type);
            if ($class === null || $entries->isEmpty()) {
                continue;
            }

            /** @var class-string<Model> $class */
            $existing = $class::query()->whereKey($entries->pluck('subject_id')->unique()->all())->pluck('id')
                ->map(fn (mixed $id): string => (string) $id)->flip();
            foreach ($entries as $log) {
                if ($log->subject_id !== null && $existing->has($log->subject_id)) {
                    $urls[$log->id] = route($route, ['id' => $log->subject_id]);
                }
            }
        }

        return $urls;
    }
}
