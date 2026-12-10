<?php

namespace App\Filament\Resources\CommentResource\Pages;

use App\Enums\CommentStatus;
use App\Filament\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Setting;
use App\Services\Comments\Comments;
use App\Support\Features;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListComments extends ListRecords
{
    protected static string $resource = CommentResource::class;

    public function getSubheading(): string
    {
        return 'Approve, reply to or remove what people say under your posts.';
    }

    public function getTabs(): array
    {
        $count = fn (CommentStatus $status) => Comment::query()->where('status', $status)->count();

        return [
            'pending' => Tab::make('Waiting')
                ->icon('heroicon-o-clock')
                ->badge(fn () => $count(CommentStatus::Pending) ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CommentStatus::Pending)),
            'approved' => Tab::make('Approved')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CommentStatus::Approved)),
            'spam' => Tab::make('Spam')
                ->icon('heroicon-o-no-symbol')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CommentStatus::Spam)),
            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string
    {
        return Comment::query()->pending()->exists() ? 'pending' : 'all';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label('Settings')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->authorize(fn () => (bool) Auth::user()?->can('viewAny', Comment::class))
                ->modalHeading('Comment settings')
                ->modalWidth('lg')
                ->fillForm(fn () => [
                    'enabled' => Features::enabled(Features::COMMENTS),
                    'approval' => app(Comments::class)->approval(),
                    'guests' => app(Comments::class)->guestsAllowed(),
                    'notify' => app(Comments::class)->notifies(),
                ])
                ->schema([
                    Toggle::make('enabled')
                        ->label('Allow comments on posts')
                        ->helperText('Off hides comments on every post. Each post can also turn them off.'),
                    Radio::make('approval')
                        ->label('New comments')
                        ->options(Comments::APPROVAL_OPTIONS)
                        ->required(),
                    Toggle::make('guests')
                        ->label('Let visitors without an account comment')
                        ->helperText('They give a name and email. Otherwise people sign in first.'),
                    Toggle::make('notify')
                        ->label('Email moderators about new comments')
                        ->helperText('Sent to everyone who can moderate comments, at most once every '.Comments::NOTIFY_EVERY_MINUTES.' minutes.'),
                ])
                ->action(function (array $data): void {
                    $save = fn (string $key, string $value, string $type, string $group) => Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type, 'group' => $group]);
                    $save(Features::COMMENTS, $data['enabled'] ? 'true' : 'false', 'boolean', 'features');
                    $save(Comments::APPROVAL, (string) $data['approval'], 'string', 'comments');
                    $save(Comments::GUESTS, $data['guests'] ? 'true' : 'false', 'boolean', 'comments');
                    $save(Comments::NOTIFY, ($data['notify'] ?? true) ? 'true' : 'false', 'boolean', 'comments');

                    Notification::make()->title('Comment settings saved')->success()->send();
                }),
        ];
    }
}
