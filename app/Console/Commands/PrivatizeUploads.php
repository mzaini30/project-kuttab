<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\FosterContribution;
use App\Models\Material;
use App\Models\StudentPermit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PrivatizeUploads extends Command
{
    protected $signature = 'security:privatize-uploads {--apply : Salin, verifikasi, lalu hapus salinan publik}';

    protected $description = 'Pindahkan lampiran sensitif lama ke storage privat (default: pratinjau).';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $failed = false;

        foreach ([
            [Material::class, 'file_path', 'materials'],
            [Attendance::class, 'attachment', 'attendances'],
            [StudentPermit::class, 'attachment_path', 'perizinan'],
            [FosterContribution::class, 'proof_path', 'gotaps/bukti'],
        ] as [$model, $column, $directory]) {
            foreach ($model::query()->whereNotNull($column)->cursor() as $record) {
                $path = $record->$column;
                try {
                    // Hanya berkas yang dirujuk model dan berada tepat di direktori miliknya.
                    if (! preg_match('#^'.preg_quote($directory, '#').'/[a-zA-Z0-9][a-zA-Z0-9_-]*\.[a-zA-Z0-9]+$#', $path)) {
                        throw new RuntimeException('Path tidak diizinkan.');
                    }
                    if (! $public->exists($path)) {
                        if (! $private->exists($path)) {
                            throw new RuntimeException('Berkas tidak ditemukan pada kedua disk.');
                        }

                        continue;
                    }
                    $this->assertInsideRoot($public->path($path), $public->path(''));
                    $this->line(($this->option('apply') ? 'Pindahkan: ' : 'Pratinjau: ').$path);
                    if (! $this->option('apply')) {
                        continue;
                    }

                    $private->makeDirectory($directory);
                    $this->assertInsideRoot($private->path($directory), $private->path(''));
                    if (is_link($private->path($path))) {
                        throw new RuntimeException('Tujuan berupa symlink; operasi ditolak.');
                    }
                    if ($private->exists($path)) {
                        $this->assertInsideRoot($private->path($path), $private->path(''));
                    } else {
                        $stream = $public->readStream($path);
                        if (! is_resource($stream)) {
                            throw new RuntimeException('Berkas sumber tidak dapat dibaca.');
                        }
                        try {
                            if (! $private->put($path, $stream)) {
                                throw new RuntimeException('Penyalinan gagal.');
                            }
                        } finally {
                            fclose($stream);
                        }
                    }

                    // Jangan hapus sumber sebelum lokasi dan isi tujuan diverifikasi.
                    $this->assertInsideRoot($public->path($path), $public->path(''));
                    $this->assertInsideRoot($private->path($path), $private->path(''));
                    if (hash_file('sha256', $public->path($path)) !== hash_file('sha256', $private->path($path))) {
                        throw new RuntimeException('Checksum berbeda; sumber publik dipertahankan.');
                    }
                    if (! $public->delete($path)) {
                        throw new RuntimeException('Penghapusan salinan publik gagal.');
                    }
                } catch (\Throwable $e) {
                    $this->error($model.' #'.$record->getKey().': '.$e->getMessage());
                    $failed = true;
                }
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function assertInsideRoot(string $path, string $root): void
    {
        $resolved = realpath($path);
        $resolvedRoot = realpath($root);
        if ($resolved === false || $resolvedRoot === false ||
            ! str_starts_with($resolved, rtrim($resolvedRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Path keluar dari root storage yang diizinkan.');
        }
    }
}
