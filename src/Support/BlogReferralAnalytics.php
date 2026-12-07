<?php

declare(strict_types=1);

namespace Nikv\Blog\Support;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Nikv\Blog\Models\BlogPost;

final class BlogReferralAnalytics
{
    public const REPORT_LIMIT = 50;

    public function record(BlogPost $post, Request $request): void
    {
        if (! $request->isMethod('GET') || $request->ip() === null
            || str_contains(strtolower($request->header('Sec-Purpose', '')), 'prefetch')
            || strtolower($request->header('Purpose', '')) === 'prefetch') {
            return;
        }

        $query = $request->query();
        $source = self::normalize($query['utm_source'] ?? null);
        $campaign = self::normalize($query['utm_campaign'] ?? '', optional: true);
        $key = (string) config('app.key');

        if ($source === null || $campaign === null || $key === '') {
            return;
        }

        $date = now()->toDateString();

        try {
            DB::table('blog_post_referrals')->insertOrIgnore([
                'post_id'     => $post->id,
                'source'      => $source,
                'campaign'    => $campaign,
                'date'        => $date,
                'visitor_key' => hash_hmac('sha256', "blog-referral|{$post->id}|{$date}|{$request->ip()}", $key),
            ]);
        } catch (QueryException) {
            // Optional analytics must not prevent reading the article (e.g. before migration).
        }
    }

    /** @return list<array{source: string, campaign: string, visits: int}>|null */
    public function report(BlogPost $post): ?array
    {
        try {
            return DB::table('blog_post_referrals')
                ->where('post_id', $post->id)
                ->select('source', 'campaign')
                ->selectRaw('count(*) as visits')
                ->groupBy('source', 'campaign')
                ->orderByDesc('visits')
                ->orderBy('source')
                ->orderBy('campaign')
                ->limit(self::REPORT_LIMIT)
                ->get()
                ->map(fn (object $row) => ['source' => $row->source, 'campaign' => $row->campaign, 'visits' => (int) $row->visits])
                ->all();
        } catch (QueryException) {
            return null;
        }
    }

    private static function normalize(mixed $value, bool $optional = false): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $tag = strtolower(trim($value));

        return ($optional && $tag === '') || preg_match('/\A[a-z0-9][a-z0-9._-]{0,79}\z/', $tag)
            ? $tag
            : null;
    }
}
