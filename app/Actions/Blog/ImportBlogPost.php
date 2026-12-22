<?php

namespace App\Actions\Blog;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use League\CommonMark\Extension\FrontMatter\Data\SymfonyYamlFrontMatterParser;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;
use League\CommonMark\Extension\FrontMatter\FrontMatterParser;

final class ImportBlogPost
{
    private const string LOCAL_IMAGE = '/!\[(?<alt>[^\]]*)\]\((?!https?:)(?<path>[^)\s]+)(?<title>[^)]*)\)/';

    /**
     * Turns a Markdown file and its images into a draft. Importing a draft
     * again replaces it, and a post that is already live is never touched.
     *
     * @param  array<int, UploadedFile>  $images
     *
     * @throws ValidationException
     */
    public function handle(User $author, string $markdown, array $images = []): BlogPost
    {
        [$frontMatter, $body] = $this->parse($markdown);

        $post = BlogPost::withTrashed()->firstOrNew(['slug' => $frontMatter['slug']]);
        $images = collect($images)->keyBy(fn (UploadedFile $image) => $image->getClientOriginalName());

        $this->guardAgainstReplacing($post);
        $this->guardAgainstBrokenImages($body, $frontMatter['cover'] ?? null, $images);

        $paths = $images->map(fn (UploadedFile $image) => $this->store($image, $post->slug));

        $post->fill([
            ...Arr::except($frontMatter, 'cover'),
            'user_id' => $post->user_id ?? $author->getKey(),
            'body' => $this->linkImages($body, $paths),
            'cover_path' => isset($frontMatter['cover']) ? $paths[basename($frontMatter['cover'])] : null,
        ])->save();

        return $post;
    }

    /**
     * @return array{0: array<string, mixed>, 1: string}
     */
    private function parse(string $markdown): array
    {
        try {
            $file = (new FrontMatterParser(new SymfonyYamlFrontMatterParser))->parse($markdown);
        } catch (InvalidFrontMatterException $exception) {
            $this->fail("The front matter can't be read: {$exception->getPrevious()?->getMessage()}");
        }

        $frontMatter = Validator::make((array) $file->getFrontMatter(), [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', ...BlogPost::slugRules()],
            'type' => ['required', Rule::enum(BlogPostType::class)],
            'version' => ['nullable', 'string', 'max:20'],
            'excerpt' => ['required', 'string', 'max:300'],
            'cover' => ['nullable', 'string'],
            'cover_alt' => ['required_with:cover', 'nullable', 'string', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:300'],
        ])->validate();

        return [$frontMatter, trim($file->getContent())];
    }

    private function guardAgainstReplacing(BlogPost $post): void
    {
        if ($post->trashed()) {
            $this->fail("\"{$post->slug}\" belongs to a deleted post. Restore it or pick another slug.");
        }

        if ($post->isLive()) {
            $this->fail("\"{$post->slug}\" is already live. Edit it here instead.");
        }
    }

    /**
     * @param  Collection<string, UploadedFile>  $images
     */
    private function guardAgainstBrokenImages(string $body, ?string $cover, Collection $images): void
    {
        preg_match_all(self::LOCAL_IMAGE, $body, $used);

        $missing = collect([...$used['path'], $cover])
            ->filter()
            ->map(fn (string $path) => basename($path))
            ->unique()
            ->diff($images->keys());

        if ($missing->isNotEmpty()) {
            $this->fail("These images weren't uploaded: {$missing->join(', ')}.");
        }

        $undescribed = collect($used['path'])->filter(fn (string $path, int $index) => blank($used['alt'][$index]));

        if ($undescribed->isNotEmpty()) {
            $this->fail("These images need alt text: {$undescribed->join(', ')}.");
        }
    }

    private function store(UploadedFile $image, string $slug): string
    {
        $name = Str::slug(pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME));

        return $image->storeAs("blog/{$slug}", "{$name}.{$image->extension()}", ['disk' => config('blog.disk')]);
    }

    /**
     * @param  Collection<string, string>  $paths
     */
    private function linkImages(string $body, Collection $paths): string
    {
        return preg_replace_callback(
            self::LOCAL_IMAGE,
            fn (array $image): string => "![{$image['alt']}](".BlogPost::disk()->url($paths[basename($image['path'])])."{$image['title']})",
            $body,
        );
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['post' => $message]);
    }
}
