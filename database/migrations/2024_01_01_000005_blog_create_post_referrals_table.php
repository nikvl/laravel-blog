<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_post_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('blog_posts')->cascadeOnDelete();
            $table->string('source', 80);
            $table->string('campaign', 80);
            $table->date('date');
            $table->char('visitor_key', 64);
            $table->unique(['post_id', 'source', 'campaign', 'date', 'visitor_key'], 'blog_referrals_daily_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_referrals');
    }
};
