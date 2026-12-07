<?php

declare(strict_types=1);

namespace Nikv\Blog\Tests\Feature;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Schema;
use Nikv\Blog\BlogServiceProvider;
use Nikv\Blog\Models\BlogPost;
use Orchestra\Testbench\TestCase;

final class BlogReferralTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [BlogServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('blog.analytics', 'simple');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }

    public function test_report_groups_tagged_visits_and_deduplicates_reloads(): void
    {
        $post = $this->makePost();
        $link = '/blog/example?utm_source=Habr&utm_campaign=Launch';
        $this->visitArticle($link);
        $this->visitArticle($link);
        $this->visitArticle($link, '192.0.2.5');
        $this->visitArticle('/blog/example?utm_source=vc.ru');
        $this->visitArticle('/blog/example');
        $this->visitArticle(route('blog.show', ['slug' => $this->makePost('other')->slug, 'utm_source' => 'habr']));

        $this->assertDatabaseCount('blog_post_referrals', 4);
        $this->withoutMiddleware(Authenticate::class);
        $this->get('/admin/blog/'.$post->id.'/edit', ['X-Inertia' => 'true'])
            ->assertOk()
            ->assertJsonPath('props.referralUrl', route('blog.show', ['slug' => $post->slug]))
            ->assertJsonPath('props.referralStats', [
                ['source' => 'habr', 'campaign' => 'launch', 'visits' => 2],
                ['source' => 'vc.ru', 'campaign' => '', 'visits' => 1],
            ]);
    }

    public function test_new_day_and_different_campaign_allow_new_visits(): void
    {
        $this->makePost();
        $this->visitArticle('/blog/example?utm_source=habr');
        $this->visitArticle('/blog/example?utm_source=habr&utm_campaign=launch');
        $this->travel(1)->day();
        $this->visitArticle('/blog/example?utm_source=habr');

        $this->assertDatabaseCount('blog_post_referrals', 3);
    }

    public function test_invalid_tags_and_non_navigation_requests_are_ignored(): void
    {
        $this->makePost();
        $this->visitArticle('/blog/example?utm_source[]=habr');
        $this->visitArticle('/blog/example?utm_source=habr&utm_campaign[]=launch');
        $this->visitArticle('/blog/example?utm_source='.str_repeat('a', 81));
        $this->visitArticle('/blog/example?utm_source=habr&utm_campaign=bad%20tag');
        $this->call('HEAD', '/blog/example?utm_source=habr', [], [], [], ['HTTP_X_INERTIA' => 'true'])->assertOk();
        $this->get('/blog/example?utm_source=habr', ['X-Inertia' => 'true', 'Purpose' => 'prefetch'])->assertOk();

        $this->assertDatabaseCount('blog_post_referrals', 0);
    }

    public function test_draft_has_no_referral_url_and_admin_report_requires_authentication(): void
    {
        $post = $this->makePost();
        $post->update(['published_at' => null]);

        $this->get('/blog/example?utm_source=habr', ['X-Inertia' => 'true'])->assertNotFound();
        $this->assertDatabaseCount('blog_post_referrals', 0);
        $this->getJson('/admin/blog/'.$post->id.'/edit')->assertUnauthorized();

        $this->withoutMiddleware(Authenticate::class);
        $this->get('/admin/blog/'.$post->id.'/edit', ['X-Inertia' => 'true'])
            ->assertOk()->assertJsonPath('props.referralUrl', null);
    }

    public function test_disabled_analytics_does_not_record_or_offer_referral_links(): void
    {
        $post = $this->makePost();
        config(['blog.analytics' => null]);
        $this->visitArticle('/blog/example?utm_source=habr');
        $this->assertDatabaseCount('blog_post_referrals', 0);

        $this->withoutMiddleware(Authenticate::class);
        $this->get('/admin/blog/'.$post->id.'/edit', ['X-Inertia' => 'true'])
            ->assertOk()->assertJsonPath('props.referralUrl', null);
    }

    public function test_article_and_editor_still_open_before_referral_migration(): void
    {
        $post = $this->makePost();
        Schema::drop('blog_post_referrals');

        $this->visitArticle('/blog/example?utm_source=habr');
        $this->assertDatabaseCount('blog_post_views', 1);
        $this->withoutMiddleware(Authenticate::class);
        $this->get('/admin/blog/'.$post->id.'/edit', ['X-Inertia' => 'true'])
            ->assertOk()->assertJsonPath('props.referralStats', null);
    }

    private function makePost(string $slug = 'example'): BlogPost
    {
        return BlogPost::create(['slug' => $slug, 'title' => 'Example', 'body' => '<p>Example</p>', 'published_at' => now()]);
    }

    private function visitArticle(string $url, string $ip = '192.0.2.4'): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])->get($url, ['X-Inertia' => 'true'])->assertOk();
    }
}
