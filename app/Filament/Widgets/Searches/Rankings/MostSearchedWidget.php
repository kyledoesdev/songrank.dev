<?php

namespace App\Filament\Widgets\Searches\Rankings;

use App\Enums\CrateEntityType;
use App\Enums\RankingType;
use App\Filament\Concerns\ListsMostSearched;
use Filament\Widgets\TableWidget;

class MostSearchedWidget extends TableWidget
{
    use ListsMostSearched;

    protected function searchDomain(): CrateEntityType
    {
        return CrateEntityType::RANKING;
    }

    protected function entityTypes(): array
    {
        return array_column(RankingType::cases(), 'value');
    }
}
