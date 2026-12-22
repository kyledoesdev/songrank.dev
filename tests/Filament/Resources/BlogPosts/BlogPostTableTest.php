<?php

use App\Enums\Blog\BlogPostType;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use App\Models\BlogPost;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

describe('the posts table', function () {
    it('shows every post with its status', function () {
        $draft = BlogPost::factory()->create();
        $scheduled = BlogPost::factory()->scheduled()->create();
        $live = BlogPost::factory()->live()->create();

        Livewire::actingAs(kyle())
            ->test(ListBlogPosts::class)
            ->assertCanSeeTableRecords([$draft, $scheduled, $live])
            ->assertTableColumnStateSet('status', $draft->statusLabel(), $draft)
            ->assertTableColumnStateSet('status', $scheduled->statusLabel(), $scheduled)
            ->assertTableColumnStateSet('status', $live->statusLabel(), $live);

        expect(collect([$draft, $scheduled, $live])->map->statusLabel()->unique())->toHaveCount(3);
    });

    it('filters by type', function () {
        $release = BlogPost::factory()->release()->create();
        $article = BlogPost::factory()->create();

        Livewire::actingAs(kyle())
            ->test(ListBlogPosts::class)
            ->filterTable('type', BlogPostType::RELEASE->value)
            ->assertCanSeeTableRecords([$release])
            ->assertCanNotSeeTableRecords([$article]);
    });
});

describe('the import button', function () {
    beforeEach(function () {
        Storage::fake(config('blog.disk'));
    });

    it('opens the new draft', function () {
        Livewire::actingAs(kyle())
            ->test(ListBlogPosts::class)
            ->callAction('import', ['post' => uploadedBlogPost('With ![A pic](pic.png)'), 'images' => [UploadedFile::fake()->image('pic.png')]])
            ->assertHasNoActionErrors()
            ->assertRedirect(BlogPostResource::getUrl('edit', ['record' => BlogPost::query()->sole()]));
    });

    it('says why a post was refused', function () {
        Livewire::actingAs(kyle())
            ->test(ListBlogPosts::class)
            ->callAction('import', ['post' => uploadedBlogPost('With ![A pic](pic.png)')])
            ->assertNotified();

        expect(BlogPost::query()->count())->toBe(0);
    });
});

function uploadedBlogPost(string $body): UploadedFile
{
    return UploadedFile::fake()->createWithContent('post.md', "---\ntitle: Imported\nslug: imported\ntype: article\nexcerpt: Short\n---\n\n{$body}");
}
