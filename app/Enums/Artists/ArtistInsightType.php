<?php

namespace App\Enums\Artists;

enum ArtistInsightType: string
{
    case FAN_FAVORITE = 'fan_favorite';
    case CONSENSUS_NUMBER_ONE = 'consensus_number_one';
    case MOST_DIVISIVE = 'most_divisive';
    case DEEP_CUT = 'deep_cut';
    case CONSENSUS = 'consensus';
    case TRENDING = 'trending';
}
