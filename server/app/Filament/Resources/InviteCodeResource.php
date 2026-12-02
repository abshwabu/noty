<?php
namespace App\Filament\Resources;
use App\Filament\Resources\InviteCodeResource\Pages;
use App\Models\InviteCode;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
class InviteCodeResource extends Resource { protected static ?string $model = InviteCode::class; protected static ?string $navigationIcon = 'heroicon-o-ticket'; public static function form(Form $form): Form { return $form->schema([TextInput::make('code')->default(fn () => strtoupper(Str::random(16)))->required(), DateTimePicker::make('expires_at'), TextInput::make('max_uses')->numeric()->minValue(1)]); } public static function table(Table $table): Table { return $table->columns([Tables\Columns\TextColumn::make('code')->copyable()->searchable(), Tables\Columns\TextColumn::make('expires_at')->dateTime(), Tables\Columns\TextColumn::make('uses'), Tables\Columns\TextColumn::make('max_uses'), Tables\Columns\TextColumn::make('used_at')->dateTime()])->actions([Tables\Actions\EditAction::make(), Tables\Actions\Action::make('revoke')->color('danger')->requiresConfirmation()->action(fn (InviteCode $record) => $record->update(['expires_at'=>now()]))])->headerActions([Tables\Actions\CreateAction::make()]); } public static function getPages(): array { return ['index'=>Pages\ListInviteCodes::route('/')]; } }
