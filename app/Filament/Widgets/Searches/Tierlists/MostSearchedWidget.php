<?php

namespace App\Filament\Widgets\Searches\Tierlists;

use App\Enums\CrateEntityType;
use App\Enums\TierlistType;
use App\Filament\Concerns\ListsMostSearched;
use Filament\Widgets\TableWidget;

class MostSearchedWidget extends TableWidget
{
    use ListsMostSearched;

    protected function searchDomain(): CrateEntityType
    {
        return CrateEntityType::TIERLIST;
    }

    /**
     * Each type's own entries, plus the playlists a track list imports from.
     */
    protected function entityTypes(): array
    {
        return [...array_column(TierlistType::cases(), 'value'), 'playlist'];
    }
}
