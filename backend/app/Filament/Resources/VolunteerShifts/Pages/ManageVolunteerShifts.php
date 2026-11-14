<?php

namespace App\Filament\Resources\VolunteerShifts\Pages;

use App\Filament\Resources\VolunteerShifts\VolunteerShiftResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVolunteerShifts extends ManageRecords
{
    protected static string $resource = VolunteerShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
