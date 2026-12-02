<?php
namespace App\Filament\Resources;
use App\Filament\Resources\DeviceResource\Pages;
use App\Models\Device;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
class DeviceResource extends Resource { protected static ?string $model = Device::class; protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile'; public static function table(Table $table): Table { return $table->columns([Tables\Columns\TextColumn::make('id')->searchable()->copyable(), Tables\Columns\TextColumn::make('user_id')->searchable(), Tables\Columns\TextColumn::make('name')->searchable(), Tables\Columns\TextColumn::make('platform'), Tables\Columns\TextColumn::make('last_seen_at')->since(), Tables\Columns\IconColumn::make('revoked_at')->boolean()->label('Revoked')])->filters([Tables\Filters\TernaryFilter::make('revoked_at')])->actions([Tables\Actions\Action::make('revoke')->requiresConfirmation()->visible(fn (Device $record) => !$record->revoked_at)->action(fn (Device $record) => [$record->update(['revoked_at'=>now()]), \Illuminate\Support\Facades\DB::table('personal_access_tokens')->where('name',$record->id)->delete()])]); } public static function getPages(): array { return ['index'=>Pages\ListDevices::route('/')]; } }
