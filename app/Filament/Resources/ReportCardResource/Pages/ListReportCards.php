<?php

namespace App\Filament\Resources\ReportCardResource\Pages;

use App\Filament\Resources\ReportCardResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReportCards extends ListRecords
{
    protected static string $resource = ReportCardResource::class;

    public function updatedTableFilters(): void
    {
        parent::updatedTableFilters();

        if ($this->getTable()->isPaginated() && blank($this->tableRecordsPerPage)) {
            $this->tableRecordsPerPage = $this->getDefaultTableRecordsPerPageSelectOption();
        }
    }

    public function getTableRecordsPerPage(): int|string|null
    {
        return $this->tableRecordsPerPage ?? $this->getDefaultTableRecordsPerPageSelectOption();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
