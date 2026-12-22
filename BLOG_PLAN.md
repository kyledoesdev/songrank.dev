# Blog plan for songrank.dev

December 21, 2026, updated with Kyle's decisions. No blog code has been written yet.

## The short version

| Question | Recommendation |
|---|---|
| Prezet or our own? | Our own: a `blog_posts` table with Markdown bodies and a Filament resource |
| `blog.songrank.dev` or `/blog`? | `songrank.dev/blog` |
| Modular app or monolith? | Stay a monolith with domain namespaces, the way Billing already works |
| Comments | The Spatie comments we have, for signed-in users only. Anyone can read them |
| Views | Counted by a small browser request after a few seconds, once per visitor per day |
| Monthly post | A Claude Desktop scheduled task writes a draft folder. You upload, review and publish it |
| Versions | Date style, like `2026.12`, for posts and the app |
| 2026 backfill | 8 release posts that cover all 12 months, dated honestly |

## 1. Why not Prezet

Prezet v1.4 would install here without conflicts. It's a good fit when posts are files in a git repo. You want to edit posts in Filament, and that's where it stops fitting.

- **Two sources of truth.** Prezet reads Markdown files and builds a separate SQLite index from them. A Filament editor would have to write files, then reindex. LifeOS does this today with an upload and an `Artisan::call('prezet:index')`.
- **Comments and views live in MySQL, posts wouldn't.** In LifeOS, views point at a `document_id` in another database, with no real link between them. Renaming a file gives the post a new id and orphans its views.
- **Content isn't in the main database.** LifeOS ignores `/prezet/*` in git, so its posts exist only on the server. Rows in our database are covered by the same backups as everything else.
- **We'd replace most of it anyway.** You want a custom front end, and we already have better SEO tools here.

What we'd lose is small, because the parts are already installed:

| Prezet gives | We already have |
|---|---|
| Markdown rendering | `league/commonmark`, which Laravel itself requires |
| Meta tags and schema | `laravel/head`, which includes `BlogPosting` schema and feed links, and our `app/Seo` classes |
| Sitemap | `SitemapController` |
| Front matter | CommonMark's front matter extension, plus `symfony/yaml` (see the note below) |
| Social share images | One uploaded cover per post, falling back to `og.png` |

**Dependency to approve:** `symfony/yaml` is only installed through dev packages today. It would work locally and in CI, then fail in production if production installs with `--no-dev`. It needs to be a direct requirement.

Three LifeOS habits not to copy: it counts every request as a view (bots included), it stores raw IP addresses, and it attaches uploaded images to whichever document has the newest date, which may not be the one you just uploaded.

## 2. Why songrank.dev/blog

What others do, checked today:

| Site | Where the blog lives | Worth borrowing |
|---|---|---|
| Laravel | `laravel.com/blog`. `blog.laravel.com` now redirects there | Categories, authors, RSS |
| Filament | `filamentphp.com/insights` | |
| Flux (Caleb Porzio) | `fluxui.dev/blog`, titled "The Changelog" | One page for blog and changelog, short posts |
| Oh Dear | `/news-and-updates` and `/changelog` | New, improvements, security and fixes sections |
| Flare (Spatie) | `/blog` and `/changelog` | Permanent page for each release |
| Tailwind | `tailwindcss.com/blog` | |

All of them use a folder on the main domain. Laravel, Flux and Oh Dear also link a plain Markdown copy of their pages, which is handy for AI tools.

Google says subdomains and folders both work, so SEO alone doesn't settle it. These do:

- Your login session belongs to `songrank.dev`. On a subdomain, readers would look logged out and couldn't comment without changing cookie settings.
- One sitemap, one Search Console property, one HeyCatch setup, one deploy.
- Links to a post help the same site you want people to sign up on.

Flux's approach suits a solo app best: one blog, with release posts and articles as two types.

## 3. Architecture

Keep the monolith. Billing isn't really shoved in: it has its own folder in each layer (`Actions/Billing`, `Livewire/Billing`, `Enums/Billing`), and so do Reviews, Tier Lists and Catalog. A module package would give the blog different rules from everything else, and it needs the shared layout, users, comments and sitemap anyway.

```
app/Actions/Blog/            StoreBlogPost, UpdateBlogPost, ImportBlogPost,
                             RenderPostBody, RecordPostView
app/Enums/Blog/              BlogPostType (RELEASE, ARTICLE)
app/Filament/Resources/BlogPosts/   Pages, Schemas, Tables, RelationManagers
app/Http/Controllers/Blog/   FeedController, MarkdownController, PostViewController
app/Livewire/Blog/           BlogIndex, BlogPostShow
app/Models/                  BlogPost, BlogPostView
app/QueryBuilders/           BlogPostQueryBuilder
app/Seo/                     BlogIndexPage, BlogPostPage
config/blog.php              disk, page size, view delay, bot patterns
routes/blog.php
tests/Feature/Blog/  and  tests/Filament/Resources/BlogPosts/
```

### Tables

**blog_posts**

| Column | Notes |
|---|---|
| `user_id` | The author, you by default |
| `type` | Release or article |
| `title`, `slug` | Slug is unique and locks once the post is live |
| `version` | Like `2026.12`. Release posts have one, articles don't |
| `excerpt` | Shown on cards and used as the meta description |
| `body` | Markdown, the source of truth |
| `body_html` | Rendered on save, so page views do no parsing |
| `cover_path`, `cover_alt` | Card and share image |
| `seo_title`, `seo_description` | Optional, fall back to title and excerpt |
| `comments_enabled` | On by default |
| `views_count` | Running total |
| `published_at` | Empty is a draft, future is scheduled, past is live |
| timestamps, soft deletes | |

One date column does the job of a status, so a post can't be "published" with no date.

**blog_post_views**: `blog_post_id`, `visitor_hash`, `viewed_on`, unique across all three. Rows are pruned after 60 days. The total stays on the post.

### Routes

| URL | What |
|---|---|
| `/blog` | Index, with `?type=release` as a filter |
| `/blog/feed` | Atom feed |
| `/blog/{slug}.md` | Plain Markdown copy |
| `/blog/{slug}` | The post |
| `POST /blog/{slug}/views` | View counter, throttled |

A draft opens at its real URL for you only, marked noindex. Everyone else gets a 404.

## 4. Front end

Mobile first, built from our own cards, buttons and dark mode palette.

- **Index:** newest post large at the top, then cards. Type filter, RSS link, and a "Follow along" block that reuses the social links from App Settings plus Discord. That block makes it the connection hub.
- **Post:** title, version badge, author, date, reading time, cover, then the body in `prose`. Contents list on longer posts, share buttons (`x-share-buttons`), previous and next, a sign up prompt for guests, then comments.
- Blog link in the footer and the nav.

## 5. Comments

Signed-in users only, with the same comments component that rankings, tier lists and reviews use. Guests can read every comment and see a prompt to sign in with Spotify where the form would be.

- `allow_anonymous_comments` stays off. It's a global setting, so turning it on would open every ranking, tier list and review to guests.
- You get the usual bell notification for a new comment, and moderate from the Comments page in Filament.
- `comments_enabled` turns comments off for a single post.

`CommentObserver`, `NewComment`, `CommentsTable` and `CommentInfolist` only know about rankings, tier lists and reviews, so each needs to learn about blog posts.

## 6. Views without bots

1. The page sends one request after about 5 seconds of being visible. Crawlers that don't run JavaScript never get that far.
2. The server skips known bot user agents, prefetches, and you.
3. The visitor is a keyed hash of IP, browser and the date. The raw IP is never stored, and the hash changes daily.
4. The unique index makes it one view per visitor per post per day.

No counter is perfect, since some bots run real browsers. This gives an honest estimate, and HeyCatch gives a second opinion.

## 7. Writing and publishing

**In Filament:** a Posts resource with list, create, edit and view. The form uses the Markdown editor with image uploads, SEO fields, a publish date and a Preview button.

**Import:** an action that takes one `.md` file and its images. It:

- reads the front matter and creates a draft, never a live post
- stores images in the post's own folder and fixes their links
- stops with a clear message if an image is missing or has no alt text
- updates an existing draft with the same slug, and refuses if that post is already live

Raw HTML in the Markdown is stripped.

```yaml
---
title: "What's new in SongRank: December 2026"
slug: whats-new-december-2026
type: release
version: "2026.12" # keep the quotes, or it is read as a number and 2026.10 becomes 2026.1
excerpt: "Artist pages, dark mode and removing songs mid-ranking."
cover: images/cover.webp
cover_alt: "An artist page with its community ranking"
---
```

Images go on the `public` disk through one config key, so a move to S3 is a config change. Images aren't part of the database backup, so the draft folders below double as the image backup.

## 8. The monthly draft

**A `blog-post` skill in the repo** (`.claude/skills/blog-post/`), so it's version controlled. It holds the voice rules, the format, the screenshot steps and a checklist.

**A Claude Desktop scheduled task** on the 1st at 9 AM, covering the month before. Each run:

1. Lists what merged to `master` that month and reads the actual changes. Many of our PRs have an empty description, so titles aren't enough.
2. Keeps what a user would notice. Drops privacy and terms updates, dependency bumps, admin-only work, refactors, and security details.
3. Writes `post.md` in your voice: what's new, what's better, what's fixed.
4. Takes screenshots and saves them as WebP.
5. Saves it all to `~/Projects/songrank/marketing/blog/2026-12/` with short notes: which PRs it used, what it left out, and `[brackets]` where only you know the story.
6. Stops. It never uploads, commits or publishes.

If nothing worth reading shipped, it says so instead of padding a post.

Two things to know:

- Desktop tasks only run while the app is open and the computer is awake. A missed run happens at the next launch, unless it's more than 7 days late.
- **Screenshots without you there are unproven.** I tried Pest's browser plugin, which would be ideal because it can log in as a made-up user with no Spotify login. The Playwright browser isn't installed on this computer, so the test couldn't run. Your local site also holds production data, so screenshots must use demo records or your own, never other users'.

## 9. SEO and AI search

- `BlogPosting` schema with you as author, breadcrumbs, canonical link, cover as the share image, and real published and updated dates
- Live posts in the sitemap, a feed link in the page head, and the blog added to `llms.txt`
- Submit the blog in Google Search Console and Bing Webmaster Tools once it's live

**ChatGPT.** Cloudflare is adding its own rules to our `robots.txt`. They block `GPTBot`, `ClaudeBot`, `Google-Extended` and others from training. Those rules don't block `OAI-SearchBot`, which is the one that decides whether you show up in ChatGPT search, so search isn't blocked there. If you also want models to learn about SongRank, that's a switch in Cloudflare. Check that Cloudflare's bot protection lets `OAI-SearchBot` through too.

**Expectations.** Release notes build trust and give Google something fresh, but few people search for them. Articles that answer a real question ("how to rank every Radiohead album") are what bring in strangers. That's why there are two post types.

**AI writing.** Google allows it, but treats lots of low-value AI pages as spam. Your review, real screenshots and real opinions are what keep this on the right side. If it goes out under your name, edit it until it's yours.

## 10. Backfilling 2026

Eight posts cover the whole year. May and June were nearly all dependency bumps, so the quieter months share a post.

| Post | Version | Main things to cover |
|---|---|---|
| January to March | `2026.03` | Ranking progress view, FAQ and support pages, notification bell, new landing page |
| April to June | `2026.06` | Ranking podcasts, playlist fixes, link previews when sharing |
| July | `2026.07` | Leaderboards, new explore page, featured songs in artist rankings |
| August | `2026.08` | Undo a pick, album filters, bringing back removed tracks |
| September | `2026.09` | Building tier lists (they went live October 17) |
| October | `2026.10` | Tier lists, reviews, the Catalog and Song Rank Pro, all live October 17 |
| November | `2026.11` | Tier list entry removal and undo, Pro badges |
| December | `2026.12` | Artist pages, dark mode, removing songs mid-ranking, faster picks, confetti |

This comes from merge history, so check it against your memory. December is written by the first scheduled run on January 1.

**Versions:** `year.month`, using the last month a post covers. The app moves to the same scheme: type `2026.12` over `3.00` in App Settings. It's a plain text field and nothing on the site shows it today, so no code changes. The monthly checklist includes updating it when a release post goes live.

**Dates:** use the real publish date and put the month in the title and version. Google asks that the date describe the page, not the events in it. A line like "I'm writing this in December, looking back" also reads better than pretending.

Publish a couple a week rather than all at once, so each gets a proper edit.

## 11. Fix first

I found these along the way. They're separate from the blog and should go out on their own.

1. **Redirect song-rank.com to songrank.dev.** Both serve the same Forge app, and each names itself as the original. Steps are below.
2. **Guests can add a reaction to comments.** The button is hidden, but the server accepts the request. I confirmed it in a test. Low harm, small fix.
3. **`league/commonmark` 2.10.15 has a known medium-severity flaw** where crafted Markdown uses up memory. Our comments accept Markdown. Fixed in 2.11.1.

### Redirecting song-rank.com

Check these before switching it on:

- **Stripe.** If the webhook endpoint in the Stripe dashboard uses song-rank.com, change it to songrank.dev first. Stripe doesn't follow redirects, so purchases would stop unlocking Pro.
- **Spotify.** Login builds its return address from whichever domain you're on. Confirm `https://songrank.dev/login/spotify/callback` is in the Spotify app's list.
- **Forge.** Confirm production's `APP_URL` is `https://songrank.dev`. Signed links, like newsletter unsubscribe, only work on the domain they were made for.

Then, in Cloudflare under the song-rank.com zone, add a Redirect Rule:

| Setting | Value |
|---|---|
| When | Hostname is `song-rank.com` or `www.song-rank.com` |
| Type | Dynamic |
| Expression | `concat("https://songrank.dev", http.request.uri.path)` |
| Status | 301 |
| Preserve query string | On |

Leave the DNS records proxied, because the rule only runs on traffic that goes through Cloudflare. Leave the domain on the Forge site as a fallback. Test a ranking link and one with a query string.

Anyone signed in on song-rank.com will need to sign in once more on songrank.dev.

Afterward, remove song-rank.com from `robots.txt`, `llms.txt`, `llms-full.txt` and `ai.txt`, and use the Change of Address tool in Google Search Console.

## 12. Build order

Each step is its own pull request with tests.

1. **Fix first:** section 11.
2. **Posts:** tables, model, query builder, factory, rendering, Filament resource, preview. Nothing public.
3. **Public pages:** index, post, SEO, feed, Markdown copy, sitemap, `llms.txt`. No nav link yet.
4. **Import:** the upload action, tried with one real backfill post.
5. **Comments:** the existing component on posts, plus the four places that need to learn about them.
6. **Views:** the counter, and a views column in Filament.
7. **Skill and backfill:** write the skill on the July post, fix what reads badly, then do the rest.
8. **Launch:** nav and footer links, Search Console and Bing, then turn on the monthly task.

If you want it live sooner, steps 2 to 4 plus the links are enough. Comments and views can follow.

**Tests that matter most:** drafts and scheduled posts are a 404 for everyone but you and stay out of the feed, sitemap and Markdown route. Guests can read comments but can't post one. Bots and repeat visits don't count. An import never publishes and never touches a live post. Script tags don't survive rendering.

**Left out of version one:** tags, search, post revision history, guest comments, automatic social posts, a separate blog email. The monthly newsletter could link the latest post later.

## 13. Decisions made

1. No guest comments.
2. 8 backfill posts.
3. `2026.12` style versions from here on.
4. song-rank.com redirects to songrank.dev through Cloudflare.

Still needs your OK when we build: adding `symfony/yaml` as a direct dependency (section 1).

## Sources

- [Google: add a byline date](https://developers.google.com/search/docs/appearance/publication-dates)
- [Google: using generative AI content](https://developers.google.com/search/docs/fundamentals/using-gen-ai-content)
- [Google: spam policies](https://developers.google.com/search/docs/essentials/spam-policies)
- [OpenAI: crawlers](https://developers.openai.com/api/docs/bots)
- [Mueller on subdomains and folders](https://www.searchenginejournal.com/google-treats-subdomains-subdirectories-john-mueller-says/254687/) (secondhand report)
- [Laravel blog](https://laravel.com/blog), [Filament insights](https://filamentphp.com/insights), [Flux blog](https://fluxui.dev/blog), [Oh Dear changelog](https://ohdear.app/changelog), [Flare changelog](https://flareapp.io/changelog), [Tailwind blog](https://tailwindcss.com/blog)
