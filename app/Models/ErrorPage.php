<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * The text shown on one of the website's error pages. There is exactly one
 * per status in STATUSES: they are made with default text when the site is
 * set up (or when the Error pages list is first opened) and can be edited
 * but not deleted. Without a row, the default text is shown.
 *
 * @property int $status
 * @property string $heading
 * @property string $message
 * @property string|null $button_label
 * @property string|null $button_url
 */
class ErrorPage extends Model
{
    /** In the order the admin list shows them. */
    public const STATUSES = [404, 403, 429, 500, 503];

    protected $fillable = ['status', 'heading', 'message', 'button_label', 'button_url', 'updated_by'];

    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * What the page is for, as the admin list names it.
     */
    public static function purpose(int $status): string
    {
        return match ($status) {
            403 => __('Access denied'),
            404 => __('Page not found'),
            429 => __('Too many requests'),
            503 => __('Down for maintenance'),
            default => __('Something went wrong'),
        };
    }

    /**
     * @return array{heading: string, message: string, button_label: string|null, button_url: string|null}
     */
    public static function defaults(int $status): array
    {
        $home = ['button_label' => __('Back to the homepage'), 'button_url' => '/'];

        return match ($status) {
            403 => ['heading' => __('Access denied'), 'message' => __('You do not have permission to view this page.'), ...$home],
            404 => ['heading' => __('Page not found'), 'message' => __('The page you are looking for does not exist or has moved.'), ...$home],
            429 => ['heading' => __('Too many requests'), 'message' => __('Please wait a moment and try again.'), ...$home],
            503 => ['heading' => __('Down for maintenance'), 'message' => __('We are making some improvements and will be back soon.'), 'button_label' => null, 'button_url' => null],
            default => ['heading' => __('Something went wrong'), 'message' => __('An unexpected error occurred on our side. Please try again shortly.'), ...$home],
        };
    }

    /**
     * Make any missing error page with its default text. Edited ones are left alone.
     */
    public static function ensureAll(): void
    {
        $existing = static::query()->pluck('status')->all();

        foreach (array_diff(self::STATUSES, $existing) as $status) {
            static::query()->create(['status' => $status, ...self::defaults($status)]);
        }
    }

    /**
     * What to show for a status: the saved text, or the default if there is
     * none or the database cannot be read (the error may be the database).
     *
     * @return array{heading: string, message: string, button_label: string|null, button_url: string|null}
     */
    public static function contentFor(int $status): array
    {
        $status = in_array($status, self::STATUSES, true) ? $status : 500;

        try {
            $page = static::query()->where('status', $status)->first();
        } catch (Throwable) {
            $page = null;
        }

        if ($page === null) {
            return self::defaults($status);
        }

        return [
            'heading' => $page->heading,
            'message' => $page->message,
            'button_label' => filled($page->button_label) && filled($page->button_url) ? $page->button_label : null,
            'button_url' => filled($page->button_label) && filled($page->button_url) ? $page->button_url : null,
        ];
    }

    /**
     * Put the default text back.
     */
    public function restoreDefaults(?User $editor = null): void
    {
        $this->fill([...self::defaults($this->status), 'updated_by' => $editor?->getKey()])->save();
    }

    public function isDefault(): bool
    {
        $defaults = self::defaults($this->status);

        return $this->heading === $defaults['heading']
            && $this->message === $defaults['message']
            && $this->button_label === $defaults['button_label']
            && $this->button_url === $defaults['button_url'];
    }
}
