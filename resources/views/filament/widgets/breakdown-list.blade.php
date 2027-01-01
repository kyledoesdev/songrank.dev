<ul class="breakdown-list" tabindex="0" aria-label="Users by group">
    @foreach ($rows as $row)
        <li>
            <span class="breakdown-list-color" style="background-color: {{ $row['color'] }}"></span>
            <span class="breakdown-list-label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
            <span class="breakdown-list-share">{{ $row['share'] }}</span>
            <span class="breakdown-list-users">{{ $row['users'] }}</span>
        </li>
    @endforeach

    @if ($unlisted > 0)
        <li class="breakdown-list-more">and {{ Number::format($unlisted) }} more</li>
    @endif
</ul>
