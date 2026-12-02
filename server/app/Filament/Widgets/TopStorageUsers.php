<?php
namespace App\Filament\Widgets;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\DB;
class TopStorageUsers extends TableWidget { protected static ?string $heading = 'Top users by retained temporary storage'; public function table(Table $table): Table { return $table->query(User::query()->leftJoin('vaults','vaults.user_id','=','users.id')->leftJoin('blobs',function($j){$j->on('blobs.vault_id','=','vaults.id')->where('blobs.status','!=','purged');})->select('users.id','users.email')->selectRaw('COALESCE(SUM(blobs.size),0) as retained_bytes')->groupBy('users.id','users.email')->orderByDesc('retained_bytes')->limit(10))->columns([Tables\Columns\TextColumn::make('email'),Tables\Columns\TextColumn::make('retained_bytes')->formatStateUsing(fn($state)=>number_format($state/1048576,1).' MB')]); } }
