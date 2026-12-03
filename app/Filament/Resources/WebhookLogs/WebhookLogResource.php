<?php

declare(strict_types=1);

namespace App\Filament\Resources\WebhookLogs;

use App\Filament\Resources\WebhookLogs\Pages\ListWebhookLogs;
use App\Filament\Resources\WebhookLogs\Pages\ViewWebhookLog;
use App\Filament\Support\Display;
use App\Models\WebhookLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WebhookLogResource extends Resource
{
    protected static ?string $model = WebhookLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('webhook log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('webhook logs');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Call'))->columns(3)->columnSpanFull()->schema([
                TextEntry::make('created_at')->label(__('Received at'))->dateTime('Y-m-d H:i:s'),
                TextEntry::make('dev_eui')->label(__('DevEUI'))->copyable()->placeholder('—'),
                TextEntry::make('status_code')->label(__('Status code'))->badge()
                    ->color(fn (int $state): string => self::statusColor($state)),
                TextEntry::make('error_message')->label(__('Message'))->columnSpanFull()->placeholder('—'),
            ]),
            Section::make(__('Raw payload'))->columnSpanFull()->schema([
                TextEntry::make('payload')->hiddenLabel()
                    ->state(fn (WebhookLog $record) => Display::json($record->payload)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('Received at'))->dateTime('Y-m-d H:i:s')->sortable(),
                TextColumn::make('dev_eui')->label(__('DevEUI'))->searchable()->copyable()->fontFamily('mono')->placeholder('—'),
                TextColumn::make('status_code')->label(__('Status code'))->badge()->sortable()
                    ->color(fn (int $state): string => self::statusColor($state)),
                TextColumn::make('error_message')->label(__('Message'))->limit(80)->searchable()->wrap()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('failed')->label(__('Result'))
                    ->trueLabel(__('Failed'))->falseLabel(__('Successful'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where('status_code', '>=', 400),
                        false: fn (Builder $query): Builder => $query->where('status_code', '<', 400),
                    ),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebhookLogs::route('/'),
            'view' => ViewWebhookLog::route('/{record}'),
        ];
    }

    private static function statusColor(int $status): string
    {
        return match (true) {
            $status >= 500 => 'danger',
            $status >= 400 => 'warning',
            default => 'success',
        };
    }
}
