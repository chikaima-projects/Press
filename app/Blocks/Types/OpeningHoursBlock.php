<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

/**
 * One entry per weekday, Monday first. Today's row is highlighted in the
 * site's time zone.
 */
class OpeningHoursBlock extends BlockType
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function type(): string
    {
        return 'opening_hours';
    }

    public function name(): string
    {
        return 'Opening hours';
    }

    public function description(): string
    {
        return 'Opening times for each day of the week, with today highlighted.';
    }

    public function icon(): string
    {
        return 'heroicon-o-clock';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return [
            'heading' => null,
            'note' => null,
            'days' => array_map(fn (string $day) => [
                'day' => $day,
                'closed' => in_array($day, ['saturday', 'sunday'], true),
                'opens' => '09:00',
                'closes' => '17:00',
            ], self::DAYS),
        ];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:300'],
            'days' => ['required', 'array', 'list', 'size:7'],
            'days.*' => ['array:day,closed,opens,closes'],
            'days.*.day' => ['required', Rule::in(self::DAYS)],
            'days.*.closed' => ['boolean'],
            'days.*.opens' => ['nullable', 'date_format:H:i'],
            'days.*.closes' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function validateData(array $data): array
    {
        $errors = [];

        foreach ($data['days'] ?? [] as $index => $day) {
            if (($day['day'] ?? null) !== (self::DAYS[$index] ?? null)) {
                $errors["days.{$index}.day"] = 'List the days from Monday to Sunday.';

                continue;
            }

            if (! ($day['closed'] ?? false) && (blank($day['opens'] ?? null) || blank($day['closes'] ?? null))) {
                $errors["days.{$index}.opens"] = 'Add opening and closing times, or mark the day as closed.';
            } elseif (! ($day['closed'] ?? false) && $day['closes'] <= $day['opens']) {
                $errors["days.{$index}.closes"] = 'The closing time must be after the opening time.';
            }
        }

        return $errors;
    }

    public function plainText(array $data): string
    {
        return trim(($data['heading'] ?? '').' '.($data['note'] ?? ''));
    }
}
