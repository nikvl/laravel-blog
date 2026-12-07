# nikv/blog

Laravel blog package with Inertia/React frontend.

## Installation

```bash
composer require nikv/blog
php artisan blog:install
php artisan migrate
```

Or manually publish assets:

```bash
php artisan vendor:publish --tag=blog-config
php artisan vendor:publish --tag=blog-migrations
php artisan vendor:publish --tag=blog-views
php artisan migrate
```

## Editor dependencies

In the host Laravel application's frontend directory, install the Tiptap 2 dependencies before building:

```bash
npm install @tiptap/core@^2 @tiptap/pm@^2 @tiptap/react@^2 @tiptap/starter-kit@^2 \
  @tiptap/extension-placeholder@^2 @tiptap/extension-image@^2 @tiptap/extension-code-block@^2 tiptap-markdown@^0.8
npm run build
```

## Updating an existing installation

```bash
composer update nikv/blog
php artisan vendor:publish --tag=blog-migrations
php artisan migrate
```

Published React pages do not update automatically. For UTM tracking, merge `Admin/BlogEdit.tsx` and copy `Admin/BlogReferrals.tsx` from `vendor/nikv/blog/resources/js/Pages/` into your application's `resources/js/Pages/`. If upgrading from before the media editor changes, also merge the updated public post page and copy its supporting components and the editor helpers (`BlogPreviewFrame.tsx`, `Admin/BlogMediaDialog.tsx`, `Admin/BlogMediaExtensions.tsx` and `Admin/blogMedia.ts`).

If the pages are unmodified, you can run `php artisan vendor:publish --tag=blog-views --force` instead. Both that command and `blog:install` overwrite customized pages. Rebuild the host frontend after merging the pages, including the SSR bundle if enabled.

## Tracking visits from other sites

Set `'analytics' => 'simple'` in the host application's `config/blog.php` and run the published migrations. In the editor for a published post, open **Ссылки для размещения и переходы**. Enter a platform (`utm_source`, required) and optionally a campaign (`utm_campaign`), then click **Скопировать ссылку**. Post the resulting URL on the external site:

```text
https://example.com/blog/my-post?utm_source=habr&utm_campaign=spring-release
```

- The link opens the article directly. Tags are normalized to lowercase and accept 1–80 ASCII letters, digits, dots, hyphens or underscores, starting with a letter or digit. Do not put personal information in tags. Use different campaign values to distinguish placements on the same site.
- The panel shows up to 50 source/campaign combinations with the most recorded visits over all time. The source comes from the URL, not a verified referrer. Untagged requests do not appear in the report.
- The server counts one visit per IP, post, source and campaign per day. The UTM table stores a keyed daily hash rather than a raw IP, and counting does not require cookies or JavaScript. Configure Laravel's trusted proxies if applicable. Shared IPs, cached responses and automated requests can affect the count.

## Images and SVG / HTML previews

- **Изображение** inserts an image at the current cursor position: upload JPEG, PNG, WebP or GIF (up to 4 MB), or enter an HTTP(S) URL / root-relative path. An optional alt description is saved with the image.
- Uploads use `blog.image_disk` and the `blog-images` directory. For the `public` disk, run `php artisan storage:link` in the host app. Private disks use the same one-year temporary URL behavior as covers.
- **SVG / HTML** opens a source editor with a live preview. Inserted blocks can be edited or deleted from the article; undo is supported.
- Previews run in sandboxed iframes with a restrictive CSP: no JavaScript, external resources, form submissions or link navigation. Use inline CSS/SVG and data-URI images inside previews. Frames are transparent and size to their content within the available width; SVGs without explicit dimensions use their `viewBox` size.
- Images and preview source survive Markdown import, saving and reopening. Ordinary `html` / `svg` code fences remain code, and raw HTML outside explicit preview fences is still stripped.

Markdown preview syntax:

````markdown
Before the diagram.

![Diagram description](/storage/blog-images/diagram.png)

```html-preview
<style>.note { padding: 24px; background: #e0f2fe; }</style>
<div class="note">Rendered HTML or inline SVG</div>
```

After the diagram.
````

## Development checks

```bash
composer install
composer test
npm install
npm test
```

PHP tests use Orchestra Testbench and cover Markdown rendering, media uploads and UTM tracking. Frontend tests use Vitest and cover editor behavior and preview isolation. This repository is a package, so a full app build and end-to-end checks require a host Laravel application. No standalone `build`, lint or PHPStan configuration is included.

## Config

`config/blog.php`:

```php
return [
    'admin_prefix'     => 'admin',
    'admin_middleware' => ['auth'],

    'image_disk' => env('BLOG_IMAGE_DISK', 'public'),
    'image_path' => 'blog-covers',

    'tags'     => null, // null | 'spatie-tags'
    'comments' => null, // null | 'beyondcode'
    'comments_require_auth' => true,  // require auth to post a comment
    'comments_moderation'   => true,  // comments need approval before showing

    'seo'     => null, // null | 'artesaos'
    'seo_ssr' => false, // false = Inertia props → <Head>; true = middleware injects into <head>

    'analytics' => null, // null | 'simple'  (views, outbound link clicks and inbound UTM visits)
];
```

## Feature integrations

Tags and comments are disabled by default; their libraries are installed by Composer with `nikv/blog`. Install `artesaos/seotools` separately only if enabling that SEO integration.

| Config value | Package |
|---|---|
| `tags => 'spatie-tags'` | `spatie/laravel-tags` |
| `comments => 'beyondcode'` | `beyondcode/laravel-comments` |
| `seo => 'artesaos'` | `artesaos/seotools` |

## Features

- Public blog routes (list, single post) and admin CRUD
- WYSIWYG editor (Tiptap) with Markdown output and `.txt` / `.md` import
- Images inside article text: file upload, URL and alt descriptions
- Sandboxed SVG / HTML previews with editable Markdown source
- Post covers via `public` disk or S3
- **Tags** — `spatie/laravel-tags` (optional)
- **Comments** — `beyondcode/laravel-comments` with auth guard and moderation queue (optional)
- **SEO** — `artesaos/seotools`, supports both Inertia `<Head>` and SSR injection (optional)
- **Analytics** — built-in view counter, outbound link clicks, and UTM link generation and inbound visit reporting (optional)

## Requirements

- PHP 8.2+ with the DOM extension
- Laravel 11 or 12
- Inertia.js (Laravel adapter ^2|^3)
- A host Inertia/React application with Tailwind CSS and an `@/Layouts/AppLayout` component for the published pages
