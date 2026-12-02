<?php
namespace App\Filament\Resources;
use App\Filament\Resources\AdminAuditLogResource\Pages;
use App\Models\AdminAuditLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
class AdminAuditLogResource extends Resource { protected static ?string $model = AdminAuditLog::class; protected static ?string $navigationIcon = 'heroicon-o-shield-check'; protected static ?string $navigationLabel = 'Admin audit log'; public static function table(Table $table): Table { return $table->defaultSort('created_at','desc')->columns([Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(), Tables\Columns\TextColumn::make('user_id')->searchable(), Tables\Columns\TextColumn::make('action')->searchable(), Tables\Columns\TextColumn::make('target_type'), Tables\Columns\TextColumn::make('target_id'), Tables\Columns\TextColumn::make('ip_address'), Tables\Columns\TextColumn::make('metadata')->limit(100)])->actions([])->bulkActions([]); } public static function getPages(): array { return ['index'=>Pages\ListAdminAuditLogs::route('/')]; } }
