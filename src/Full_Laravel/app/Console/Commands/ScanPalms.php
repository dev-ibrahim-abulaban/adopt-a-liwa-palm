<?php

namespace App\Console\Commands;

use App\Actions\ScanFarm;
use App\Models\Farm;
use Illuminate\Console\Command;
use Throwable;

/** php artisan palms:scan                 every farm with a boundary
 *  php artisan palms:scan 3               one farm
 *  php artisan palms:scan --all           every farm and plot not scanned yet, in batches
 *  php artisan palms:scan --all --fresh   scan them all again (palm codes and adoptions are kept)
 *  php artisan palms:scan --zoom=19       sharper tiles where the imagery has them */
class ScanPalms extends Command
{
    protected $signature = 'palms:scan {farm? : Farm id}
        {--all : Every farm and detected plot, skipping those already scanned}
        {--fresh : With --all, scan again the ones already scanned}
        {--batch=25 : With --all, farms loaded per batch}
        {--limit= : With --all, stop after this many farms}
        {--zoom= : Tile zoom, default from config}';

    protected $description = 'Find every palm in each farm boundary on the satellite image';

    public function handle(): int
    {
        ini_set('memory_limit', '2G');
        $zoom = $this->option('zoom') ? (int) $this->option('zoom') : null;

        $query = Farm::query()->whereNotNull('boundary')
            ->when($this->argument('farm'), fn ($q, $id) => $q->whereKey($id))
            ->when($this->option('all') && ! $this->option('fresh'), fn ($q) => $q->whereNull('scanned_at'))
            ->orderBy('id');

        $total = min((clone $query)->count(), (int) ($this->option('limit') ?: PHP_INT_MAX));
        $done = 0;
        $palms = 0;
        $failed = 0;
        $started = microtime(true);

        // Batches by id, so a long run keeps little in memory and can be stopped and run again.
        $lastId = 0;
        while ($done < $total) {
            $farms = (clone $query)->where('id', '>', $lastId)->limit(max(1, (int) $this->option('batch')))->get();
            if ($farms->isEmpty()) {
                break;
            }
            foreach ($farms as $farm) {
                $lastId = $farm->id;
                if ($done >= $total) {
                    break;
                }
                $done++;
                try {
                    $r = ScanFarm::make()($farm, $zoom);
                    $palms += $r['found'];
                    $this->info("[{$done}/{$total}] {$farm->name_en}: {$r['found']} palms ({$r['added']} new, {$r['kept']} kept, {$r['removed']} removed)");
                } catch (Throwable $e) {
                    $failed++;
                    $this->error("[{$done}/{$total}] {$farm->name_en}: {$e->getMessage()}");
                }
            }
        }

        $this->line(sprintf('%d farms, %d palms, %d failed, %.0f s.', $done, $palms, $failed, microtime(true) - $started));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
