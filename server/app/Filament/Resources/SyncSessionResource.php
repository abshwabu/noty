<?php
namespace App\Filament\Resources;
use App\Filament\Resources\SyncSessionResource\Pages;
use App\Models\SyncSession;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
class SyncSessionResource extends Resource { protected static ?string $model = SyncSession::class; protected static ?string $navigationIcon = 'heroicon-o-arrow-path'; protected static ?string $navigationLabel = 'Sync history'; public static function table(Table $table): Table { return $table->columns([Tables\Columns\TextColumn::make('id')->sortable(), Tables\Columns\TextColumn::make('user_id')->searchable(), Tables\Columns\TextColumn::make('device_id')->searchable(), Tables\Columns\TextColumn::make('vault_id')->searchable(), Tables\Columns\TextColumn::make('status')->badge(), Tables\Columns\TextColumn::make('started_at')->dateTime()->sortable(), Tables\Columns\TextColumn::make('files_pushed'), Tables\Columns\TextColumn::make('files_pulled'), Tables\Columns\TextColumn::make('conflicts'), Tables\Columns\TextColumn::make('error')->limit(60)])->filters([Tables\Filters\SelectFilter::make('status')->options(['running'=>'running','finished'=>'finished','error'=>'error']), Tables\Filters\Filter::make('started_at')->form([\Filament\Forms\Components\DatePicker::make('date')])->query(fn ($query, array $data) => $query->when($data['date'] ?? null, fn ($q, $date) => $q->whereDate('started_at',$date)))]); } public static function getPages(): array { return ['index'=>Pages\ListSyncSessions::route('/')]; } }
