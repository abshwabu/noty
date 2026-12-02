<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Users';

    public static function form(Form $form): Form { return $form->schema([
        TextInput::make('email')->email()->required()->disabled(),
        TextInput::make('name'),
        TextInput::make('quota_bytes')->numeric()->label('Quota (bytes)'),
    ]); }

    public static function table(Table $table): Table { return $table->modifyQueryUsing(fn ($query) => $query->select('users.*')->selectSub(DB::table('blobs')->join('vaults','vaults.id','=','blobs.vault_id')->whereColumn('vaults.user_id','users.id')->where('blobs.status','!=','purged')->selectRaw('COALESCE(SUM(blobs.size),0)'), 'retained_bytes'))->columns([
        Tables\Columns\TextColumn::make('email')->searchable()->sortable(),
        Tables\Columns\TextColumn::make('name')->searchable(),
        Tables\Columns\IconColumn::make('is_super_admin')->boolean()->label('Admin'),
        Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
        Tables\Columns\TextColumn::make('last_seen_at')->since()->placeholder('Never'),
        Tables\Columns\TextColumn::make('devices_count')->counts('devices')->label('Devices'),
        Tables\Columns\TextColumn::make('vaults_count')->counts('vaults')->label('Vaults'),
        Tables\Columns\TextColumn::make('quota_bytes')->formatStateUsing(fn ($state) => number_format($state / 1048576, 1).' MB')->label('Quota'),
        Tables\Columns\TextColumn::make('retained_bytes')->formatStateUsing(fn ($state) => number_format($state / 1048576, 1).' MB')->label('Retained'),
    ])->filters([
        Tables\Filters\TernaryFilter::make('is_super_admin')->label('Super admins'),
        Tables\Filters\TernaryFilter::make('suspended_at')->label('Suspended'),
    ])->actions([
        Tables\Actions\EditAction::make(),
        Tables\Actions\Action::make('suspend')->label(fn (User $record) => $record->suspended_at ? 'Unsuspend' : 'Suspend')->color(fn (User $record) => $record->suspended_at ? 'success' : 'warning')->requiresConfirmation()->action(function (User $record) { $record->update(['suspended_at' => $record->suspended_at ? null : now()]); if ($record->suspended_at) DB::table('personal_access_tokens')->where('tokenable_id', $record->id)->delete(); }),
        Tables\Actions\Action::make('revokeDevices')->label('Revoke devices')->requiresConfirmation()->action(fn (User $record) => [DB::table('devices')->where('user_id', $record->id)->update(['revoked_at'=>now()]), DB::table('personal_access_tokens')->where('tokenable_id', $record->id)->delete()]),
        Tables\Actions\Action::make('resetPassword')->label('Force password reset')->form([TextInput::make('password')->password()->required()->minLength(10), Toggle::make('force')->label('Require another reset at next login')->default(true)])->action(fn (User $record, array $data) => $record->update(['password'=>Hash::make($data['password']),'force_password_reset'=>(bool) $data['force']])),
        Tables\Actions\Action::make('deleteData')->label('Delete server data')->color('danger')->requiresConfirmation()->form([TextInput::make('confirm')->required()->label('Type the user email to confirm')])->action(function (User $record, array $data) { abort_unless($data['confirm'] === $record->email, 422, 'Email confirmation did not match.'); Storage::disk('local')->deleteDirectory('tenants/'.$record->id); DB::transaction(function () use ($record) { DB::table('personal_access_tokens')->where('tokenable_id',$record->id)->delete(); DB::table('sync_sessions')->where('user_id',$record->id)->delete(); DB::table('vaults')->where('user_id',$record->id)->delete(); DB::table('devices')->where('user_id',$record->id)->delete(); $record->update(['last_seen_at'=>null]); }); }),
        Tables\Actions\DeleteAction::make()->requiresConfirmation()->form([TextInput::make('confirm')->required()->label('Type the user email to confirm')])->before(function (User $record, array $data) { abort_unless($data['confirm'] === $record->email, 422, 'Email confirmation did not match.'); if ($record->is_super_admin && User::where('is_super_admin', true)->count() <= 1) abort(422, 'Cannot delete the last super admin.'); Storage::disk('local')->deleteDirectory('tenants/'.$record->id); }),
    ])->bulkActions([]); }

    public static function getRelations(): array { return []; }
    public static function getPages(): array { return ['index'=>Pages\ListUsers::route('/'),'edit'=>Pages\EditUser::route('/{record}/edit')]; }
}
