<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HomeContent extends Model
{
    protected $table = 'home_content';

    protected $fillable = [
        'section',
        'category_label',
        'title',
        'slug',
        'subtitle',
        'content',
        'image',
        'icon',
        'order_index',
        'is_active',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'order_index'  => 'integer',
        'published_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSection($query, string $section)
    {
        return $query->where('section', $section);
    }

    public function scopeAbout($query)
    {
        return $query->where('section', 'about');
    }

    public function scopeArticles($query)
    {
        return $query->where('section', 'article');
    }

    public function scopeLocation($query)
    {
        return $query->where('section', 'location');
    }

    /**
     * Render peta yang aman dari section location.
     * `content` berisi URL/embed peta, `subtitle` berisi alamat.
     */
    public function getCleanMapIframeAttribute(): ?string
    {
        return \App\Helpers\MapEmbedHelper::iframe($this->content);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index')->orderByDesc('id');
    }

    /**
     * Get uploaded CMS cover/section image URL.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        if (Storage::disk('public')->exists('cms/' . $this->image)) {
            return asset('storage/cms/' . $this->image);
        }

        return null;
    }

    /**
     * Get Bootstrap icon class safely with sensible fallback.
     */
    public function getIconClassAttribute(): string
    {
        $icon = trim((string) $this->icon);

        if ($icon !== '' && preg_match('/^bi-[a-z0-9-]+$/i', $icon)) {
            return 'bi ' . $icon;
        }

        return $this->section === 'article' ? 'bi bi-journal-richtext' : 'bi bi-building-check';
    }

    /**
     * Estimated reading time in minutes for articles.
     */
    public function getReadTimeMinutesAttribute(): int
    {
        $words = str_word_count(strip_tags((string) ($this->subtitle . ' ' . $this->content)));
        return max(1, (int) ceil($words / 180));
    }

    /**
     * Generate a unique slug for CMS pages/articles.
     */
    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'konten';
        $slug = $base;
        $counter = 2;

        while (
            static::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
