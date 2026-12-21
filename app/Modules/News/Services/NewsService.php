<?php

namespace App\Modules\News\Services;

use App\Enums\NewsStatus;
use App\Modules\News\Models\NewsPost;
use App\Modules\News\Models\NewsPostTranslation;
use App\Support\Locale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Mews\Purifier\Facades\Purifier;

class NewsService
{
    public function create(array $data): NewsPost
    {
        return $this->save(new NewsPost, $data);
    }

    public function update(NewsPost $post, array $data): NewsPost
    {
        return $this->save($post, $data);
    }

    private function save(NewsPost $post, array $data): NewsPost
    {
        $attributes = $this->commonData($data);
        if (! $post->exists) {
            $attributes['author_id'] = auth()->id();
        }
        $path = null;
        if ($file = $data['featured_image'] ?? null) {
            try {
                $webp = ImageManager::gd(decodeAnimation: false, strip: true)
                    ->read($file->getRealPath())->scaleDown(width: 1920, height: 1920)->toWebp(quality: 82);
                $path = 'news/'.Str::random(40).'.webp';
                if (! Storage::disk('public')->put($path, (string) $webp)) {
                    throw new \RuntimeException('No se pudo escribir la portada.');
                }
                $attributes['featured_image'] = $path;
            } catch (\Throwable $error) {
                report($error);
                throw ValidationException::withMessages(['featured_image' => 'No se pudo guardar la portada. Revisa la imagen e inténtalo de nuevo.']);
            }
        }
        try {
            return DB::transaction(function () use ($post, $data, $attributes) {
                $post->fill($attributes)->save();
                $this->syncTranslations($post, $data);
                $this->refreshReadingTime($post);

                return $post->fresh(['translations', 'category', 'author']);
            });
        } catch (\Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }
    }

    private function commonData(array $data): array
    {
        $status = NewsStatus::from($data['status']);
        $publishedAt = filled($data['published_at'] ?? null) ? $data['published_at'] : null;
        if ($status === NewsStatus::Published && ! $publishedAt) {
            $publishedAt = now();
        }

        return [
            'category_id' => $data['category_id'] ?? null,
            'status' => $status,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'published_at' => $publishedAt,
        ];
    }

    private function syncTranslations(NewsPost $post, array $data): void
    {
        foreach (Locale::codes() as $locale) {
            $title = $data["title_{$locale}"] ?? null;
            if (blank($title)) {
                $post->translations()->where('locale', $locale)->delete();

                continue;
            }

            $existing = $post->translations()->where('locale', $locale)->first();
            $slugInput = $data["slug_{$locale}"] ?? null;
            $slug = filled($slugInput)
                ? $this->uniqueSlug($slugInput, $locale, $existing?->id)
                : ($existing?->slug ?? $this->uniqueSlug($title, $locale));

            $post->translations()->updateOrCreate(['locale' => $locale], [
                'title' => $title,
                'slug' => $slug,
                'excerpt' => $data["excerpt_{$locale}"] ?? null,
                'content' => Purifier::clean($data["content_{$locale}"] ?? ''),
                'meta_title' => $data["meta_title_{$locale}"] ?? null,
                'meta_description' => $data["meta_description_{$locale}"] ?? null,
            ]);
        }
    }

    private function uniqueSlug(string $value, string $locale, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;
        while (NewsPostTranslation::where('locale', $locale)->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function refreshReadingTime(NewsPost $post): void
    {
        $words = $post->translations()->get()->max(fn ($translation) => str_word_count(strip_tags($translation->content))) ?: 0;
        $post->update(['reading_time' => min(65535, max(1, (int) ceil($words / 200)))]);
    }
}
