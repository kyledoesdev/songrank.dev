<?php

return [

    /*
    | How a track's score is built. Every ranking places a song on a 0 to 1
    | scale (first is 1, last is 0), and the mean across rankings is pulled
    | toward the middle by `shrinkage_weight` phantom rankings, so a song one
    | person ranked first cannot top the chart on its own.
    */

    'shrinkage_weight' => 2,

    /*
    | A song is listed once it appears in this share of the artist's rankings,
    | and never in fewer than `min_appearances`. Rankers leave out intros,
    | skits and alternate versions, and a song nobody else ranked says little.
    */

    'min_appearance_share' => 0.25,

    'min_appearances' => 2,

    /*
    | "Top 10" and "bottom 10" only mean something in a long list, so they are
    | counted in rankings of at least this many songs.
    */

    'top_ten_min_songs' => 20,

    'insights' => [

        'fan_favorite' => [
            'min_eligible' => 3,
            'min_top_ten_rate' => 0.6,
        ],

        'consensus_number_one' => [
            'min_firsts' => 3,
            'min_first_rate' => 0.25,
        ],

        'most_divisive' => [
            'min_appearances' => 5,
            'min_spread' => 0.30,
            'min_each_end' => 2,
        ],

        'deep_cut' => [
            'max_inclusion_rate' => 0.5,
            'min_appearances' => 3,
            'min_score' => 0.75,
        ],

        'consensus' => [
            'min_rankings' => 3,
            'min_agreement' => 0.6,
        ],

        'trending' => [
            'days' => 30,
            'min_rankings' => 3,
        ],

    ],

];
