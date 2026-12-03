<?php

namespace App\Filament\Widgets\Searches\Reviews;

use App\Enums\CrateEntityType;
use App\Enums\ReviewType;
use App\Filament\Concerns\ListsMostSearched;
use Filament\Widgets\TableWidget;

class MostSearchedWidget extends TableWidget
{
    use ListsMostSearched;

    protected function searchDomain(): CrateEntityType
    {
        return CrateEntityType::REVIEW;
    }

    protected function entityTypes(): array
    {
        return array_column(ReviewType::cases(), 'value');
    }
}
