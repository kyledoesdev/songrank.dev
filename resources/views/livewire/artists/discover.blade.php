@use('App\Enums\Artists\ArtistShelf')

<div class="space-y-4">
    @foreach (ArtistShelf::cases() as $shelf)
        <livewire:artists.shelf :shelf="$shelf" :first="$loop->first" :key="'shelf-'.$shelf->value" />
    @endforeach
</div>
