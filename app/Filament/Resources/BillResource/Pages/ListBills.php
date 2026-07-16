<?php

namespace App\Filament\Resources\BillResource\Pages;

use App\Filament\Resources\BillResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

class ListBills extends ListRecords
{
    protected static string $resource = BillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generateSpp')
                ->label('Generate SPP')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->visible(fn (): bool => \Filament\Facades\Filament::getCurrentPanel()?->getId() !== 'ortu')
                ->form([
                    Forms\Components\TextInput::make('year')
                        ->label('Tahun')
                        ->numeric()
                        ->default((int) now()->year)
                        ->required(),
                    Forms\Components\Select::make('month')
                        ->label('Bulan (kosongkan untuk 1 tahun penuh)')
                        ->options(BillResource::monthOptions())
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    $params = ['year' => $data['year']];
                    if (! empty($data['month'])) {
                        $params['--month'] = $data['month'];
                    }
                    Artisan::call('billing:generate-spp', $params);

                    Notification::make()
                        ->title('SPP berhasil digenerate')
                        ->body(trim(Artisan::output()))
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
