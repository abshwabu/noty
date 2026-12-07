<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReleaseResource\Pages;
use App\Models\Release;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReleaseResource extends Resource
{
    protected static ?string $model = Release::class;
    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('platform')->options(array_combine(ReleaseResource::platforms(), array_map(fn ($p) => ucwords(str_replace('_', ' ', $p)), ReleaseResource::platforms())))->required(),
            Forms\Components\TextInput::make('version')->required()->regex('/^\\d+\\.\\d+\\.\\d+([-.][0-9A-Za-z.-]+)?$/'),
            Forms\Components\Select::make('channel')->options(['stable' => 'Stable', 'beta' => 'Beta'])->default('stable')->required(),
            Forms\Components\Textarea::make('changelog')->rows(8)->columnSpanFull(),
            Forms\Components\TextInput::make('min_supported_version')->label('Minimum supported version'),
            Forms\Components\Select::make('file_source')->options(['upload' => 'Upload', 'external_url' => 'External URL'])->live()->default('upload')->required(),
            Forms\Components\FileUpload::make('file_path')->disk('local')->directory('releases')->maxSize(524288)->visible(fn (Forms\Get $get) => $get('file_source') === 'upload')->required(fn (Forms\Get $get) => $get('file_source') === 'upload'),
            Forms\Components\TextInput::make('external_url')->url()->visible(fn (Forms\Get $get) => $get('file_source') === 'external_url')->required(fn (Forms\Get $get) => $get('file_source') === 'external_url')->helperText('Use HTTPS. Large APKs can be hosted externally.'),
            Forms\Components\TextInput::make('sha256')->maxLength(64)->helperText('Upload files are computed automatically. External URLs should provide a SHA-256 checksum.'),
            Forms\Components\Toggle::make('is_published')->label('Published'),
        ])->columns(2);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([Tables\Columns\TextColumn::make('platform')->badge(), Tables\Columns\TextColumn::make('version'), Tables\Columns\TextColumn::make('channel')->badge(), Tables\Columns\IconColumn::make('is_published')->boolean(), Tables\Columns\TextColumn::make('download_count')->numeric(), Tables\Columns\TextColumn::make('published_at')->dateTime()])->filters([Tables\Filters\SelectFilter::make('platform')->options(array_combine(self::platforms(), self::platforms())), Tables\Filters\SelectFilter::make('channel')->options(['stable'=>'Stable','beta'=>'Beta'])])->actions([Tables\Actions\EditAction::make()])->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }
    public static function getPages(): array { return ['index' => Pages\ListReleases::route('/'), 'create' => Pages\CreateRelease::route('/create'), 'edit' => Pages\EditRelease::route('/{record}/edit')]; }
    public static function platforms(): array { return ['android_apk', 'linux_appimage', 'linux_deb', 'linux_arch_pkgbuild', 'other']; }
}
