<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a visitor sent through a form, with the fields as they were then.
 *
 * @property int $id
 * @property int|null $form_id
 * @property string $form_name
 * @property int $form_version
 * @property list<array{key: string, label: string, type: string}> $fields
 * @property array<string, mixed> $data
 * @property string $status
 * @property Carbon|null $consented_at
 * @property string|null $consent_text
 * @property string|null $page_url
 * @property string $fingerprint
 * @property string $notification_status
 * @property string|null $notification_error
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Form|null $form
 */
class FormSubmission extends Model
{
    public const STATUSES = ['new' => 'New', 'read' => 'Read', 'archived' => 'Archived'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'data' => 'array',
            'consented_at' => 'datetime',
            'read_at' => 'datetime',
            'form_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /**
     * The answer to one field, as text.
     */
    public function answer(string $key): string
    {
        $value = $this->data[$key] ?? null;

        return match (true) {
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => implode(', ', array_map('strval', $value)),
            default => (string) $value,
        };
    }

    /**
     * Limit a query to submissions whose answers or form name contain the text.
     *
     * @template TQuery of Builder<FormSubmission>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function whereMatches(Builder $query, string $term): Builder
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';

        return $query->where(fn (Builder $q) => $q
            ->whereRaw("LOWER(data) LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("LOWER(form_name) LIKE ? ESCAPE '!'", [$like]));
    }
}
