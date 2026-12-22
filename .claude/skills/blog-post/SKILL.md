---
name: blog-post
description: Draft a songrank.dev blog post as a Markdown file with a cover and screenshots, ready for Kyle to review and import in the admin panel. Use for the monthly release post, for a one-off article, or when Kyle says "write the blog post", "draft this month's post" or "release notes". Never publishes anything.
metadata:
  customized-for: songrank.dev
---

# Blog Post

Writes a draft to `~/Projects/songrank/marketing/blog/<YYYY-MM>/`. Kyle edits it, uploads it with **Import** on the Blog Posts admin page, checks the preview and picks the publish date.

**Stop at the files.** Never upload, import on production, publish, commit, push or email. If the folder already has a `post.md`, don't overwrite it: it may hold Kyle's edits. Say so and stop.

## 1. Find out what shipped

A monthly post covers the calendar month before today, unless told otherwise. `git fetch origin` first, then read what reached `master`, because that is what users got:

```bash
git log origin/master --first-parent --since=2027-01-01 --until=2027-02-01 --date=short --format='%ad %h %s'
```

Titles and PR descriptions are often thin or empty, so open the diffs of anything user-facing (`git diff <merge>^1 <merge> -- resources/views app/Livewire`). Work merged into a feature branch has not shipped until that branch reaches `master`. Tier lists were built in September 2026 and reached users in October.

Leave out:

- privacy policy and terms changes, always
- dependency bumps, refactors, tests, admin panel and analytics work
- security fixes, beyond "fixed some bugs"
- anything about a named user, and numbers about users, unless Kyle gives them

Nothing user-facing shipped? Say so and suggest folding the month into the next post.

## 2. Write it

First person, as Kyle. Short sentences, plain words, American spelling, the way Kyle would tell a friend. The global writing rules apply: no em or en dashes, no arrows, no hype, no closing recap.

- Open with the best thing in it, in one or two sentences. No "welcome to the blog".
- One `##` heading per feature, biggest first, named for what people can now do. Say what it does, where to find it, and why it is worth trying.
- Small fixes go in one short list at the end.
- Link features to their pages with full `https://songrank.dev/...` addresses.
- 250 to 600 words. A quiet month gets a short post.
- Check every limit, price and name against the code (`config/billing.php`, the views). Don't describe it from memory.
- Kyle's opinions, reasons and music taste are Kyle's. Never invent them or look for them in the Obsidian vault. Leave a `[bracketed prompt]`, two at most, and list them in the reply.

## 3. Format

`post.md` starts with front matter. Quote the version, or YAML turns `2026.10` into `2026.1` and the import refuses it.

```markdown
---
title: "SongRank in October 2026: tier lists, reviews and Pro"
slug: october-2026
type: release
version: "2026.10"
excerpt: One or two sentences, 300 characters at most. Also the search result description.
cover: cover.webp
cover_alt: What the cover shows
---

Body starts here. No H1, the page adds the title.

![Alt text saying what the picture shows](tier-list.webp)
```

`type` is `release` or `article` (articles have no version). Optional: `seo_title`, `seo_description`. Slugs are lowercase words and hyphens, and can't change once live. Images sit beside `post.md` and are linked by filename. Raw HTML is stripped.

## 4. Pictures

Make the cover, 1200 by 630:

```bash
.claude/skills/blog-post/make-cover.sh "October 2026" "Tier lists, reviews and Pro" ~/Projects/songrank/marketing/blog/2026-10/cover.webp
```

Screenshots come from the local site at `https://song-ranker.test`, zero to three per post:

- The local database is a copy of production. Only show Kyle's own records, demo records or pages with no people on them. Check every picture for other users' names, avatars and comments.
- Look at each picture before using it. No local environment badge, debug bar or half-loaded covers.
- Save as WebP, 1600 pixels wide at most, under 300 KB: `magick in.png -resize '1600x>' -quality 82 out.webp`.
- If a page needs a sign-in, or nothing good is available, skip it and name the missing shot in the reply.
- Never show today's page as if it were an older version.

## 5. Check and hand over

- Every image in `post.md` exists and has alt text
- No em or en dashes: `grep -nP '\x{2013}|\x{2014}|\x{2192}' post.md` finds nothing
- Every link opens

Reply with the file path, what the post covers, the brackets to fill, any picture still needed, and anything you weren't sure had shipped. Then remind Kyle of the steps that are theirs: edit, import, preview, publish, and for a release post set the same version in App Settings.
