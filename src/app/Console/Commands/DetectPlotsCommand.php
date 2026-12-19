<?php

namespace App\Console\Commands;

use App\Actions\DetectPlots;
use Illuminate\Console\Command;

/** php artisan plots:detect                                  the pilot strip (config palm.plots.bbox)
 *  php artisan plots:detect --bbox=23.12,53.70,23.18,53.80   south,west,north,east
 *  php artisan plots:detect --zoom=17                        sharper, for a small box */
class DetectPlotsCommand extends Command
{
    protected $signature = 'plots:detect {--bbox= : south,west,north,east} {--zoom= : Tile zoom, default from config}';

    protected $description = 'Find every farm plot in an area of the satellite image and number it';

    public function handle(): int
    {
        // A few million pixels at a time, held as PHP arrays.
        ini_set('memory_limit', '4G');

        $bbox = array_map('floatval', explode(',', (string) ($this->option('bbox') ?: config('palm.plots.bbox'))));
        if (count($bbox) !== 4) {
            $this->error('Give --bbox as south,west,north,east.');

            return self::FAILURE;
        }

        $started = microtime(true);
        $r = DetectPlots::make()($bbox, $this->option('zoom') ? (int) $this->option('zoom') : null);
        $this->info(sprintf(
            '%d plots found: %d new, %d kept, %d skipped (a sample or drawn farm is there). %.0f s. Preview: %s',
            $r['found'], $r['added'], $r['kept'], $r['skipped'], microtime(true) - $started, $r['preview'],
        ));
        $this->line('Next: php artisan palms:scan --all');

        return self::SUCCESS;
    }
}
