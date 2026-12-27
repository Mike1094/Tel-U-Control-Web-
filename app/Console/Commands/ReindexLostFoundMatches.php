<?php

namespace App\Console\Commands;

use App\Services\LostFoundMatchingService;
use Illuminate\Console\Command;

class ReindexLostFoundMatches extends Command
{
    protected $signature = 'lost-found:reindex-matches {--threshold= : Override ambang batas Cosine Similarity (0.0 - 1.0)}';

    protected $description = 'Menghitung ulang seluruh matriks TF-IDF dan skor Cosine Similarity untuk laporan Lost & Found yang aktif.';

    public function handle(LostFoundMatchingService $matchingService): int
    {
        $thresholdOpt = $this->option('threshold');
        $threshold = $thresholdOpt !== null ? (float) $thresholdOpt : null;

        $this->info('Memulai indexing & perhitungan TF-IDF + Cosine Similarity...');
        $result = $matchingService->recalculateAll($threshold);

        $this->info("Selesai! Item aktif diproses: {$result['processed_items']}, total rekomendasi tersimpan: {$result['stored_matches']}.");

        return self::SUCCESS;
    }
}
