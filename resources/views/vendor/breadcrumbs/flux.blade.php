@unless ($breadcrumbs->isEmpty())
    <flux:breadcrumbs class="breadcrumbs">
        <flux:breadcrumbs.item wire:navigate href="{{ route('home') }}" title="Home"><flux:icon.house variant="mini" class="text-zinc-600! dark:text-white!" /></flux:breadcrumbs.item>
        @foreach ($breadcrumbs as $breadcrumb)
            @if ($breadcrumb->url && !$loop->last)
                <flux:breadcrumbs.item wire:navigate href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item class="text-zinc-600!">{{ $breadcrumb->title }}</flux:breadcrumbs.item>
            @endif
        @endforeach
    </flux:breadcrumbs>
@endunless
