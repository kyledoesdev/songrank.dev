<?php

use App\Enums\Blog\BlogPostStatus;
use App\Enums\Blog\BlogPostType;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use App\Models\BlogPost;
use App\Models\BlogSettings;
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
            ->assertTableColumnStateSet('status', BlogPostStatus::DRAFT, $draft)
            ->assertTableColumnStateSet('status', BlogPostStatus::SCHEDULED, $scheduled)
            ->assertTableColumnStateSet('status', BlogPostStatus::LIVE, $live);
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

describe('the settings button', function () {
    it('starts from the defaults and saves to the same row every time', function () {
        $defaults = new BlogSettings;

        $page = Livewire::actingAs(kyle())
            ->test(ListBlogPosts::class)
            ->mountAction('settings')
            ->assertSchemaStateSet(['posts_per_page' => $defaults->posts_per_page])
            ->setActionData(['posts_per_page' => 6, 'bots' => ['chrome']])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        expect(BlogSettings::current())
            ->posts_per_page->toBe(6)
            ->bots->toBe(['chrome'])
            ->words_per_minute->toBe($defaults->words_per_minute);

        $page->callAction('settings', ['posts_per_page' => 9])->assertHasNoActionErrors();

        expect(BlogSettings::query()->sole()->posts_per_page)->toBe(9)
            ->and(BlogSettings::current()->posts_per_page)->toBe(9);
    });

    it('turns down a page size of zero', function () {
        Livewire::actingAs(kyle())
            ->test(ListBlogPosts::class)
            ->callAction('settings', ['posts_per_page' => 0])
            ->assertHasActionErrors(['posts_per_page']);

        expect(BlogSettings::query()->count())->toBe(0);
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
