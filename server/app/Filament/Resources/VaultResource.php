<?php
namespace App\Filament\Resources;
use App\Filament\Resources\VaultResource\Pages;
use App\Models\Vault;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
class VaultResource extends Resource { protected static ?string $model = Vault::class; protected static ?string $navigationIcon = 'heroicon-o-archive-box'; public static function table(Table $table): Table { return $table->modifyQueryUsing(fn($query) => $query->select('vaults.*')->selectSub(fn($q) => $q->from('vault_files')->whereColumn('vault_files.vault_id','vaults.id')->selectRaw('COALESCE(SUM(size),0)'), 'files_total_bytes')->selectSub(fn($q) => $q->from('device_cursors')->whereColumn('device_cursors.vault_id','vaults.id')->selectRaw('COALESCE(MAX(last_acked_cursor),0)'), 'last_cursor'))->columns([Tables\Columns\TextColumn::make('id')->copyable(), Tables\Columns\TextColumn::make('name')->searchable(), Tables\Columns\TextColumn::make('user_id')->searchable()->label('Owner'), Tables\Columns\IconColumn::make('e2ee')->boolean(), Tables\Columns\TextColumn::make('files_count')->counts('files')->label('Files'), Tables\Columns\TextColumn::make('files_total_bytes')->formatStateUsing(fn($state)=>number_format($state/1048576,1).' MB')->label('Size'), Tables\Columns\TextColumn::make('last_cursor')->label('Last cursor'), Tables\Columns\TextColumn::make('created_at')->dateTime(),])->actions([]); } public static function getPages(): array { return ['index'=>Pages\ListVaults::route('/')]; } }
