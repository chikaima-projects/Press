<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Support\VideoUrl;
use Closure;
use Illuminate\Validation\Rule;

/**
 * A YouTube or Vimeo video. Nothing is loaded from the provider until the
 * visitor presses play, and embeds use the providers' privacy modes.
 */
class VideoBlock extends BlockType
{
    public function type(): string
    {
        return 'video';
    }

    public function name(): string
    {
        return 'Video';
    }

    public function description(): string
    {
        return 'A YouTube or Vimeo video that only loads when the visitor presses play.';
    }

    public function icon(): string
    {
        return 'heroicon-o-play-circle';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['url' => '', 'title' => '', 'caption' => null, 'aspect_ratio' => '16:9'];
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail): void {
                if (VideoUrl::parse($value) === null) {
                    $fail('Enter a YouTube or Vimeo video address starting with https://.');
                }
            }],
            'title' => ['required', 'string', 'max:160'],
            'caption' => ['nullable', 'string', 'max:300'],
            'aspect_ratio' => ['required', Rule::in(['16:9', '4:3', '1:1', '9:16'])],
        ];
    }

    public function plainText(array $data): string
    {
        return trim(($data['title'] ?? '').' '.($data['caption'] ?? ''));
    }
}
