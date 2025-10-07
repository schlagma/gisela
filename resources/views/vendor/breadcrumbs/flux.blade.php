@unless ($breadcrumbs->isEmpty())
    <flux:breadcrumbs class="breadcrumbs">
        <flux:breadcrumbs.item wire:navigate href="{{ route('home') }}"><flux:icon.house variant="mini" class="dark:text-white!" /></flux:breadcrumbs.item>
        @foreach ($breadcrumbs as $breadcrumb)
            @if ($breadcrumb->url && !$loop->last)
                <flux:breadcrumbs.item wire:navigate href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item>{{ $breadcrumb->title }}</flux:breadcrumbs.item>
            @endif
        @endforeach
    </flux:breadcrumbs>
@endunless
