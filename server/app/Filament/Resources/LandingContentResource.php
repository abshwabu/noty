<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LandingContentResource\Pages;
use App\Models\LandingContent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class LandingContentResource extends Resource
{
    protected static ?string $model = LandingContent::class;
    protected static ?string $navigationIcon = 'heroicon-o-window';
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('app_name')->required(), Forms\Components\TextInput::make('tagline')->required(), Forms\Components\Textarea::make('hero_text')->columnSpanFull(),
            Forms\Components\Repeater::make('feature_cards')->schema([Forms\Components\TextInput::make('icon'), Forms\Components\TextInput::make('title')->required(), Forms\Components\Textarea::make('text')->required()])->reorderable()->columnSpanFull(),
            Forms\Components\Repeater::make('screenshots')->schema([Forms\Components\FileUpload::make('path')->disk('local')->directory('landing/screenshots'), Forms\Components\Select::make('variant')->options(['light'=>'Light','dark'=>'Dark'])])->reorderable()->columnSpanFull(),
            Forms\Components\Repeater::make('faq_items')->schema([Forms\Components\TextInput::make('question')->required(), Forms\Components\Textarea::make('answer')->required()])->reorderable()->columnSpanFull(),
            Forms\Components\Repeater::make('footer_links')->schema([Forms\Components\TextInput::make('label'), Forms\Components\TextInput::make('url')->url()])->reorderable()->columnSpanFull(),
            Forms\Components\TextInput::make('contact_email')->email(), Forms\Components\TextInput::make('github_url')->url(), Forms\Components\Textarea::make('privacy_markdown')->rows(10), Forms\Components\Textarea::make('terms_markdown')->rows(10),
        ])->columns(2);
    }
    public static function table(Table $table): Table { return $table->columns([\Filament\Tables\Columns\TextColumn::make('app_name'), \Filament\Tables\Columns\TextColumn::make('updated_at')->dateTime()])->actions([\Filament\Tables\Actions\EditAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListLandingContents::route('/'), 'edit' => Pages\EditLandingContent::route('/{record}/edit')]; }
}
