<?php
namespace App\Filament\Resources\ReleaseResource\Pages;
use App\Filament\Resources\ReleaseResource;
use Filament\Resources\Pages\ListRecords;
class ListReleases extends ListRecords { protected static string $resource = ReleaseResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
