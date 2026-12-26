@props(['review'])

<x-prose :attributes="$attributes">{!! $review->body !!}</x-prose>
