<?php

namespace App\Filament\Resources\Checkins\Pages;

use App\Filament\Resources\Checkins\CheckinResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCheckins extends ManageRecords
{
    protected static string $resource = CheckinResource::class;
}
