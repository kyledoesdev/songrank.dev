{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<feed xmlns="http://www.w3.org/2005/Atom">
    <title>{{ config('app.name') }} Blog</title>
    <id>{{ route('blog') }}</id>
    <link href="{{ route('blog') }}"/>
    <link rel="self" type="application/atom+xml" href="{{ route('blog.feed') }}"/>
    <updated>{{ ($posts->max('updated_at') ?? now())->toAtomString() }}</updated>
    @foreach ($posts as $post)
        <entry>
            <title>{{ $post->title }}</title>
            <id>{{ $post->url() }}</id>
            <link href="{{ $post->url() }}"/>
            <published>{{ $post->published_at->toAtomString() }}</published>
            <updated>{{ $post->updated_at->toAtomString() }}</updated>
            <author><name>{{ $post->user->name }}</name></author>
            <summary>{{ $post->excerpt }}</summary>
            <content type="html">{{ $post->body_html }}</content>
        </entry>
    @endforeach
</feed>
