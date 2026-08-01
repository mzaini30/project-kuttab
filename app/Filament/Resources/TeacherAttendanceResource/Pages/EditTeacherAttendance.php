<?php

namespace App\Filament\Resources\TeacherAttendanceResource\Pages;

use App\Filament\Resources\TeacherAttendanceResource;
use App\Models\TeacherAttendancePeriod;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTeacherAttendance extends EditRecord
{
    protected static string $resource = TeacherAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('cetak')
                ->label('Cetak Jurnal')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (TeacherAttendancePeriod $record): string => route('kehadiran-asatidzah.cetak', $record))
                ->openUrlInNewTab(),
            Actions\DeleteAction::make(),
        ];
    }
}
