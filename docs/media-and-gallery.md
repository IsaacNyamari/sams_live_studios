# Image optimization, media library & gallery: implementation report

## 1. What was built

**Pipeline and services**
- `config/images.php`: every limit, quality setting, variant width, the queue switch and trash retention.
- `app/Services/Media/ImageOptimizer.php`: the one pipeline every upload goes through (validate → verify content → dimensions → EXIF orientation → resize → strip → compress → WebP + fallback → variants).
- `app/Services/Media/MediaLibrary.php`: store (dedupe), process, replace, usages ("where used"), delete (blocked when referenced), force-delete (detaches first), restore.
- `app/Jobs/ProcessMedia.php`: runs optimization on the queue when `IMAGES_QUEUE=true`, otherwise in the request.
- Supporting classes: `ImageInspection`, `ImageValidationException`, `MediaInUseException`, `StoreResult`.

**Data**
- Migrations: `media`, `mediables` (polymorphic attachments), `albums`, `album_media` (pivot with caption/description/title overrides, `sort_order`, `is_cover`, `is_published`, unique `(album_id, media_id)`, indexes per spec), and minimal CMS tables (`posts`, `projects`, `services`, `testimonials`, `pages`, `site_settings`). Spatie permission tables.
- Models: `Media`, `Album`, `AlbumImage` (the pivot), `Post`, `Project`, `Service`, `Testimonial`, `Page`, `SiteSetting`; trait `Models\Concerns\HasMedia` (`getMedia`, `firstMedia`, `mediaIds`, `syncMedia`).
- Factories `MediaFactory` and `AlbumFactory`. `RolesAndPermissionsSeeder` (roles `admin`, `editor`). `DemoGallerySeeder` (local demo only, clearly labelled "Demo").

**Admin (Livewire 4 SFCs, Flux UI)**
- `/admin/media`: library with search, filters (all/unused/processing/failed/trash), details panel (preview, sizes per variant, MIME, where used), editable alt/title/caption, Replace, Reprocess, Delete, Restore, Delete permanently.
- `/admin/gallery`: albums list with drag reorder, publish toggle, trash/restore/permanent delete, create.
- `/admin/gallery/albums/{id}`: album settings, bulk uploader, "Select from media library", drag reorder, per-image editor (alt text required, per-album title/caption/description, publish), set cover, bulk publish/unpublish/remove/move-to-album, draft preview link.
- `/admin/{posts|projects|services|testimonials}`: generic list/edit driven by `app/Support/ContentTypes.php`.
- `/admin/pages/{home|about}` and `/admin/settings` (logo).
- Shared components: `media-uploader` (bulk upload with progress for each file), `media-picker` (choose from the library), `media-field` (the image slot used by every CMS form), `<x-media.picture>` (responsive `<picture>`).

**Public**
- `GalleryController`, `resources/views/gallery/{index,show}.blade.php`, and `components/gallery/layout` (uses the site layout `layouts::site`, or a minimal fallback).

**Routes:** `routes/admin.php` (new) and `gallery.index` / `gallery.show` in `routes/web.php`.

**Commands:** `media:optimize` (backfill), `media:prune` (scheduled daily at 03:15), `user:grant-role {email} {role}`.

## 2. Pre-flight audit and assumptions

| Item | Finding |
|---|---|
| Laravel / PHP / Node | Laravel 13.46, PHP 8.4.28 (ZTS, Windows), Node 26, Vite+ build |
| Livewire / Flux | Livewire 4.4.12 (SFC pages), Flux 2.22 (free) |
| Image library | Not installed → installed **Intervention Image v4.4** (v4 API, not v3) |
| Driver | GD with WebP/JPEG/PNG. No Imagick. |
| EXIF | `ext-exif` was disabled; **enabled in php.ini** (backup: `php.ini.bak-before-exif` next to it) |
| Existing media/gallery/roles | None. A bare starter kit with no CMS and no roles. |
| Queue | `QUEUE_CONNECTION=database`, but no worker is guaranteed → synchronous by default |
| PHP limits | upload_max_filesize 20M, post_max_size 40M, memory_limit 128M, max_execution_time 0 |
| Livewire temp uploads | Default 12 MB, any file → now images only, 15 MB, `throttle:120,1` |

**Assumptions:**
- Storage is the local `public` disk served via `storage:link` (link created). Originals live on the private `local` disk. No CDN.
- Filenames are generated: `media/YYYY/MM/{uuid}/{random8}-{variant}.{ext}`. The client filename is kept only as metadata.
- The test suite needs `memory_limit=512M` (set in `phpunit.xml`); GD fixtures and processing exceed 128M.

## 3. Ambiguities resolved (and why)

1. **No CMS existed.** You chose to build minimal CMS modules, so every listed upload point exists (blog featured/content, project thumbnail/gallery, service image, testimonial photo, home/about hero/images, logo).
2. **No roles system.** You chose spatie/laravel-permission. Permissions: `media.view|upload|edit|delete|force-delete`, `gallery.manage|publish`, `content.manage`, `settings.manage`. `editor` lacks force-delete and settings.
3. **Gallery categories.** No reference URL was provided, so albums are the categories and none are seeded. The demo seeder is opt-in and labelled "Demo". (The redesign session notes the reference site calls this section "Portfolio"; the nav link uses that label.)
4. **Alt text "required".** Required in the image editor. Images without alt text stay unpublished, and publish actions refuse them.
5. **Sort order.** Integer, renumbered 0..n on every drag. Albums are small, so this is cheap and avoids fractional drift.
6. **Replacement.** The same Media row keeps every reference; new files go to a new directory with new names, which also busts caches. Old files are deleted once the new ones exist.
7. **Queue vs sync.** `IMAGES_QUEUE=false` by default. Bulk upload never processes the whole batch in one request: each file is uploaded and optimized in its own request, so one slow or bad file can't block or fail the batch.
8. **Memory guard.** Images over `max_pixels` (40 MP) are rejected before decoding, and `memory_limit` is raised to 512M only while processing.
9. **SVG.** Rejected (XSS risk, can't be optimized with GD). Logos must be PNG/WebP/JPEG.
10. **Animated GIF.** The original GIF is kept as the master (animation preserved). Thumbnails and medium/large are static WebP/PNG stills; the lightbox shows the animated master.
11. **Already-optimized skip.** Applies to JPEG/WebP within the size limits with no EXIF and ≤ 0.35 bytes per pixel. The master bytes are kept; variants are still generated.
12. **Grid style.** Masonry via CSS columns: no cropping, never stretched, intrinsic width/height so there's no layout shift. The trade-off is that visual order runs down each column.
13. **Pagination over load-more.** It works without JS and suits SEO. Albums: 12 per page; images: 24 per page. The lightbox moves through the current page.
14. **Covers.** `albums.cover_media_id` is the source of truth and the pivot's `is_cover` mirrors it. "Featured image" in an album means its cover.
15. **Deleting an album.** Soft delete to trash. Permanent delete removes only the album and its placements, never the shared Media.
16. **Media in use.** References from albums in the trash still count, labelled "(in trash)". This is the conservative choice.
17. **Lightbox in plain JS.** The site layout (another session) may not load Alpine, so the lightbox doesn't depend on it.

## 4. Acceptance criteria: status and how to check by hand

| # | Criterion | Status | How to check |
|---|---|---|---|
| 1 | All CMS uploads optimized | Met | Upload via any form or the library; the details panel shows sizes for each variant |
| 2 | Oversized resized, aspect kept | Met | Upload a 4000×3000 image → master is 2560×1920 |
| 3 | WebP + transparency + fallbacks | Met | Transparent PNG → WebP with alpha plus a PNG fallback; opaque → JPEG fallback |
| 4 | Quality acceptable | Met | WebP q80 / JPEG q82 progressive; inspect the variant links in the details panel |
| 5 | thumb/medium/large generated | Met | 480 / 1024 / 1920 px wide, never upscaled |
| 6 | Bulk upload with per-file feedback | Met | Album page: drop several files, including a renamed .txt; each row shows its own status |
| 7 | Album CRUD + publish | Met | `/admin/gallery` |
| 8 | Reorder, caption, publish, reassign | Met | Drag tiles; image menu; bulk "Move to album…" |
| 9 | Public shows only published content | Met | Drafts 404 for guests; hidden images are excluded |
| 10 | Lightbox: next/prev, keyboard, captions, focus | Met | Arrow keys, Esc, Tab focus trap, `aria-modal`, focus returns to the photo |
| 11 | Reuse across content | Met | Pick the same image in a post and an album; "Used in" lists both |
| 12 | Deleting doesn't break content | Met | Delete is blocked while referenced; permanent delete detaches first |
| 13 | Responsive | Met | 2 columns on mobile, 3–4 on desktop (checked at 375 px) |
| 14 | Efficient delivery | Met | Grid loads `-thumb.webp`, lazy below the fold, width/height set; lightbox uses medium/large |
| 15 | EXIF orientation; GIF/SVG policy | Met | Covered by tests (orientation 6 → portrait; GIF kept animated; SVG rejected) |
| 16 | Dedupe | Met | Upload the same file twice → "reused" and one row |

Checked by hand in the browser: the media library, the details panel, blocked delete, the album editor, a bulk upload of 3 files (one fake JPEG rejected), the public listing and album pages, the lightbox (keys, focus return, WebP variants), a 375 px mobile layout, and a CMS form saving an image picked from the library.

## 5. Final test run

`php artisan test`: **110 passed, 388 assertions**, about 34 s. That includes the 70+ new tests in `tests/Feature/{Media,Gallery,Admin}`:
- Optimizer: variants, resize, no upscale, smaller output, alpha preserved, EXIF orientation, optimized-image skip, animated GIF, private originals, safe filenames, invalid inputs, pixel/byte limits, failure handling.
- Media: dedupe, restore-on-reupload, reuse across content, ordered sync, delete blocked, force-delete detaches and removes files, content deletion keeps media, replace, queueing, unused scope, `media:optimize`, `media:prune`.
- Gallery: publish filtering, 404 vs draft preview, ordering, caption override, thumb in grid and large/medium in lightbox (never the original), accessible dialog, pagination, admin CRUD, sorting, library add, alt-text enforcement, bulk actions, move, bulk upload with independent per-file validation, duplicates, non-image rejection, rate limit.
- Admin: authorization for guests, users without a role, and editors; every admin page renders.

Pint passes on all files from this work. PHPStan (level 7) passes for this work; its 4 remaining errors are in `app/Support/Portfolio.php` (the redesign session's file).

## 6. Deviations from the spec

- **Original kept separately.** `media.path` holds the optimized master; the untouched upload is in `original_disk` / `original_path`, kept privately so images can be reprocessed and are never served publicly. Added columns: `status`, `error`, `is_animated`, `has_alpha`, `original_size`, `uploaded_by`, `processed_at`.
- **Variants storage.** Stored as JSON on `media`, not a separate table (the spec allows either).
- **Alt text location.** Alt text is stored on Media and shared everywhere that image appears. Only title, caption and description can be overridden per album.
- **Public scope.** Only the gallery is public here. Public pages for posts, projects and services are part of the separate site redesign.
- **Executable uploads.** Blocked by the content check plus generated extensions (`.jpg/.png/.webp/.gif` only). For production on Apache or nginx, also disable PHP execution under `/storage`.
