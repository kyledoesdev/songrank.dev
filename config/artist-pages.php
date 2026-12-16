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
    | skits and alternate versions.
    */

    'min_appearance_share' => 0.25,

    'min_appearances' => 2,

    /*
    | "Top 10" and "bottom 10" only mean something in a long list, so they are
    | counted in rankings of at least this many songs.
    */

    'top_ten_min_songs' => 10,

    /*
    | How many months of ranking counts each page keeps for its chart, ending
    | with the current one. Months are counted in UTC.
    */

    'monthly_rankings_months' => 36,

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

    /*
    | The community page. `tracks_preview` songs show before "Show all", and
    | each kind of record loads `records_per_page` at a time up to `records_cap`.
    */

    'page' => [
        'tracks_preview' => 10,
        'top_ten_chart' => 10,
        'records_per_page' => 4,
        'records_cap' => 24,
        'seo_schema_tracks' => 50,
        'contributors_shown' => 100,
    ],

    /*
    | The Artists directory. Shelves and chart cards load more a page at a
    | time up to their cap. The agree and split lists only count artists with
    | enough rankings for agreement to mean something.
    */

    'directory' => [
        'spotlight_tracks' => 5,
        'shelf_per_page' => 10,
        'shelf_cap' => 30,
        'fresh_days' => 7,
        'chart_per_page' => 10,
        'chart_cap' => 50,
        'chart_bars' => 6,
        'card_per_page' => 5,
        'card_cap' => 25,
        'agreement_min_rankings' => 5,
    ],

];
