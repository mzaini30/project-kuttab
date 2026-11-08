<?php

namespace App\Forms\Components;

use Filament\Forms\Components\FileUpload;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Jangan terbitkan URL privat untuk path yang disodorkan lewat state Livewire. */
class PrivateFileUpload extends FileUpload
{
    protected array $savedPaths = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->disk('local')->visibility('private');
    }

    public function getUploadedFiles(): ?array
    {
        $this->validateStoredPaths();

        return parent::getUploadedFiles();
    }

    public function saveUploadedFiles(): void
    {
        $this->validateStoredPaths();
        parent::saveUploadedFiles();
        $this->savedPaths = array_values($this->getState() ?? []);
    }

    protected function validateStoredPaths(): void
    {
        $original = $this->getRecord()?->getRawOriginal($this->getName());
        foreach ($this->getState() ?? [] as $file) {
            if ($file instanceof TemporaryUploadedFile || $file === $original || in_array($file, $this->savedPaths, true)) {
                continue;
            }

            throw ValidationException::withMessages([
                $this->getStatePath() => 'Lampiran tidak terkait dengan data ini. Silakan unggah berkas sendiri.',
            ]);
        }
    }
}
