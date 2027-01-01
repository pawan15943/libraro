<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Blog extends Model
{
    use HasFactory;
    
    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'views_count' => 'integer',
        'reading_time' => 'integer',
    ];

    /**
     * Scope for blogs that are live on the website. A scheduled post counts as live
     * from its date on, so no cron job is needed. Keep in step with getLiveStatusAttribute().
     */
    public function scopePublished($query)
    {
        return $query->where(function ($q) {
            $q->where(function ($p) {
                $p->where('status', 'published')
                  ->where(fn ($d) => $d->whereNull('published_at')->orWhere('published_at', '<=', now()));
            })->orWhere(fn ($s) => $s->where('status', 'scheduled')->where('published_at', '<=', now()));
        });
    }

    /** What visitors get right now: published, scheduled (waiting for its date) or draft. */
    public function getLiveStatusAttribute(): string
    {
        if ($this->status === 'scheduled') {
            return $this->published_at && $this->published_at->lte(now()) ? 'published' : 'scheduled';
        }
        if ($this->status === 'published') {
            return $this->published_at && $this->published_at->gt(now()) ? 'scheduled' : 'published';
        }

        return 'draft';
    }

    /**
     * Scope for featured blogs
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', 1);
    }

    /**
     * Helper to calculate reading time in minutes
     */
    public static function calculateReadingTime($content)
    {
        $wordCount = str_word_count(strip_tags($content ?? ''));
        return max(1, (int) ceil($wordCount / 200));
    }

    /**
     * Get tags array safely
     */
    public function getTagsArrayAttribute()
    {
        if (is_array($this->tags)) {
            return $this->tags;
        }
        $decoded = json_decode($this->tags, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (!empty($this->tags)) {
            return array_map('trim', explode(',', $this->tags));
        }
        return [];
    }

    /**
     * Get Categories models safely
     */
    public function getCategoriesModelsAttribute()
    {
        $categoryIds = is_array($this->categories_id) 
            ? $this->categories_id 
            : (json_decode($this->categories_id, true) ?? []);

        if (!empty($categoryIds)) {
            return Category::whereIn('id', $categoryIds)->get();
        }
        return collect();
    }

    /**
     * Plain-text summary for cards: the excerpt, or else the first paragraph of the
     * content, with HTML entities (&nbsp; etc.) decoded and whitespace collapsed.
     */
    public function cardExcerpt(int $limit = 160): string
    {
        $text = $this->excerpt;
        if (!$text) {
            $text = preg_match('/<p[^>]*>(.*?)<\/p>/is', (string) $this->page_content, $m)
                ? $m[1]
                : (string) $this->page_content;
        }
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)));

        return \Illuminate\Support\Str::limit($text, $limit);
    }

    /** Minutes to read, from the current content (the stored reading_time can be stale). */
    public function getReadMinutesAttribute(): int
    {
        return self::calculateReadingTime($this->page_content);
    }

    /** First category, for the badge on cards and the article header. */
    public function getPrimaryCategoryAttribute()
    {
        return $this->categories_models->first(fn ($c) => $c->display_name !== '');
    }

    /** "Dec 26, 2026" from updated_at, or null when it was never edited after publishing. */
    public function getUpdatedDateAttribute(): ?string
    {
        $published = $this->published_at ?? $this->created_at;
        if (!$this->updated_at || ($published && $this->updated_at->isSameDay($published))) {
            return null;
        }

        return $this->updated_at->format('M d, Y');
    }

    /**
     * Formatted publication date
     */
    public function getFormattedDateAttribute()
    {
        $date = $this->published_at ?? $this->created_at;
        return $date ? $date->format('M d, Y') : '';
    }

    /**
     * Get image URL with fallback to local blog image or dynamic SVG placeholder
     */
    public function getHeaderImageUrlAttribute()
    {
        if (!empty($this->header_image) && file_exists(upload_file_path($this->header_image))) {
            return upload_url($this->header_image);
        }
        if (file_exists(public_path('img/blog.png'))) {
            return asset('public/img/blog.png');
        }
        return 'https://placehold.co/800x450/1e3c72/ffffff?text=' . urlencode($this->page_title ?: 'Libraro Blog');
    }

    /**
     * Return JSON-LD Schema array for SEO
     */
    public function getJsonLdSchemaAttribute()
    {
        $imageUrl = $this->header_image ? upload_url($this->header_image) : asset('public/img/blog.png');
        $url = route('blog-detail', ['slug' => $this->page_slug]);

        return [
            '@context' => 'https://schema.org',
            '@type' => $this->schema_type ?: 'BlogPosting',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'headline' => $this->meta_title ?: $this->page_title,
            'description' => $this->meta_description ?: ($this->excerpt ?: substr(strip_tags($this->page_content), 0, 160)),
            'image' => [
                '@type' => 'ImageObject',
                'url' => $imageUrl,
            ],
            'datePublished' => $this->published_at ? $this->published_at->toIso8601String() : $this->created_at->toIso8601String(),
            'dateModified' => $this->updated_at ? $this->updated_at->toIso8601String() : $this->created_at->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $this->author_name ?: 'Libraro Team',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name', 'Libraro'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('public/img/favicon.ico'),
                ],
            ],
        ];
    }
}

