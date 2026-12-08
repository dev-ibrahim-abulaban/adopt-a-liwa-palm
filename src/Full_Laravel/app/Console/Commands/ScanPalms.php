<?php

namespace App\Console\Commands;

use App\Actions\ScanFarm;
use App\Models\Farm;
use Illuminate\Console\Command;
use Throwable;

/** php artisan palms:scan            every farm with a boundary
 *  php artisan palms:scan 3          one farm
 *  php artisan palms:scan --zoom=19  sharper tiles where the imagery has them */
class ScanPalms extends Command
{
    protected $signature = 'palms:scan {farm? : Farm id} {--zoom= : Tile zoom, default from config}';

    protected $description = 'Find every palm in each farm boundary on the satellite image';

    public function handle(): int
    {
        $farms = Farm::query()->whereNotNull('boundary')
            ->when($this->argument('farm'), fn ($q, $id) => $q->whereKey($id))
            ->orderBy('id')->get();

        $failed = false;
        foreach ($farms as $farm) {
            try {
                $r = ScanFarm::make()($farm, $this->option('zoom') ? (int) $this->option('zoom') : null);
                $this->info("{$farm->name_en}: {$r['found']} palms ({$r['added']} new, {$r['kept']} kept, {$r['removed']} removed). Preview: {$r['preview']}");
            } catch (Throwable $e) {
                $failed = true;
                $this->error("{$farm->name_en}: {$e->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
