<?php

namespace App\Actions\Blog;

use App\Models\BlogPost;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Query;

final class RenderPostBody
{
    public function handle(string $markdown): string
    {
        return (new MarkdownConverter($this->environment()))->convert($markdown)->getContent();
    }

    private function environment(): Environment
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'heading_permalink' => [
                'insert' => 'none',
                'apply_id_to_heading' => true,
                'id_prefix' => '',
                'fragment_prefix' => '',
                'min_heading_level' => 2,
                'max_heading_level' => 3,
            ],
            'external_link' => [
                'internal_hosts' => parse_url(config('app.url'), PHP_URL_HOST),
                'open_in_new_window' => true,
            ],
        ]);

        return $environment
            ->addExtension(new CommonMarkCoreExtension)
            ->addExtension(new GithubFlavoredMarkdownExtension)
            ->addExtension(new HeadingPermalinkExtension)
            ->addExtension(new ExternalLinkExtension)
            ->addEventListener(DocumentParsedEvent::class, $this->prepareImages(...));
    }

    /**
     * Images wait until they are scrolled to, and carry their size so the text
     * below doesn't jump when they arrive.
     */
    private function prepareImages(DocumentParsedEvent $event): void
    {
        $images = (new Query)->where(Query::type(Image::class))->findAll($event->getDocument());

        foreach ($images as $image) {
            $image->data->set('attributes', ['loading' => 'lazy', ...$this->dimensions($image->getUrl())]);
        }
    }

    /**
     * @return array{width?: string, height?: string}
     */
    private function dimensions(string $url): array
    {
        $root = BlogPost::disk()->url('');

        if (! str_starts_with($url, $root)) {
            return [];
        }

        $contents = BlogPost::disk()->get(ltrim(Str::after($url, $root), '/'));
        $size = $contents ? getimagesizefromstring($contents) : false;

        return $size ? ['width' => (string) $size[0], 'height' => (string) $size[1]] : [];
    }
}
