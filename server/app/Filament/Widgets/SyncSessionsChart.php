<?php
namespace App\Filament\Widgets;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
class SyncSessionsChart extends ChartWidget { protected static ?string $heading = 'Sync sessions per day'; protected function getData(): array { $labels=[];$success=[];$failed=[]; for($i=6;$i>=0;$i--){$date=now()->subDays($i)->toDateString();$labels[]=now()->subDays($i)->format('D');$success[]=DB::table('sync_sessions')->whereDate('started_at',$date)->where('status','finished')->count();$failed[]=DB::table('sync_sessions')->whereDate('started_at',$date)->where('status','error')->count();} return ['datasets'=>[['label'=>'Successful','data'=>$success,'borderColor'=>'#6b8f71'],['label'=>'Failed','data'=>$failed,'borderColor'=>'#b56b6b']],'labels'=>$labels]; } protected function getType(): string { return 'line'; } }
