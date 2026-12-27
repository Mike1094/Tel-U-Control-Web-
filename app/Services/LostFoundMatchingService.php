<?php

namespace App\Services;

use App\Models\LostFoundItem;
use App\Models\LostFoundMatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan Pencocokan Otomatis Modul Lost & Found
 * Menggunakan Pipeline NLP (Text Preprocessing) + TF-IDF + Cosine Similarity.
 */
class LostFoundMatchingService
{
    /**
     * Ekstrak dan bersihkan teks dari field laporan yang relevan.
     *
     * @return array{
     *   raw_text: string,
     *   normalized_text: string,
     *   raw_tokens: array<int, string>,
     *   tokens: array<int, string>,
     *   is_empty: bool,
     *   warning: string|null
     * }
     */
    public function preprocess(LostFoundItem $item): array
    {
        $parts = array_filter([
            $item->nama_barang,
            $item->lokasi_ditemukan,
            $item->deskripsi,
        ], fn ($v) => is_string($v) && trim($v) !== '');

        $rawText = trim(implode(' ', $parts));

        if ($rawText === '') {
            return [
                'raw_text' => '',
                'normalized_text' => '',
                'raw_tokens' => [],
                'tokens' => [],
                'is_empty' => true,
                'warning' => 'Data teks laporan kosong sehingga pencocokan TF-IDF tidak dapat dijalankan.',
            ];
        }

        // Lowercasing + hapus tanda baca/simbol selain huruf/angka/spasi
        $normalized = mb_strtolower($rawText, 'UTF-8');
        $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $normalized) ?? $normalized;
        $normalized = trim(preg_replace('/\s+/u', ' ', $normalized) ?? $normalized);

        $rawTokens = $normalized === '' ? [] : explode(' ', $normalized);

        $stopwords = array_flip(config('lost_found_ml.stopwords', []));
        $synonyms = config('lost_found_ml.synonyms', []);
        $minLength = (int) config('lost_found_ml.min_token_length', 2);

        $tokens = [];
        foreach ($rawTokens as $token) {
            $token = $this->normalizeToken($token, $synonyms);

            if (mb_strlen($token, 'UTF-8') < $minLength) {
                continue;
            }
            if (is_numeric($token) && mb_strlen($token, 'UTF-8') < 3) {
                continue;
            }
            if (isset($stopwords[$token])) {
                continue;
            }

            $tokens[] = $token;
        }

        $isEmpty = count($tokens) === 0;
        $warning = null;
        if ($isEmpty) {
            $warning = 'Teks laporan belum memiliki kata kunci bermakna (hanya berisi kata umum/stopword) untuk dianalisis oleh TF-IDF.';
        } elseif (count($tokens) < 2) {
            $warning = 'Kata kunci pada laporan masih sangat sedikit; tambahkan detail ciri barang atau lokasi agar akurasi pencocokan lebih tinggi.';
        }

        return [
            'raw_text' => $rawText,
            'normalized_text' => $normalized,
            'raw_tokens' => $rawTokens,
            'tokens' => $tokens,
            'is_empty' => $isEmpty,
            'warning' => $warning,
        ];
    }

    /**
     * Ambil rekomendasi kecocokan untuk item sumber.
     * Membaca metadata tersimpan jika masih segar, atau menghitung ulang bila belum ada / dipaksa.
     */
    public function getMatchesForItem(
        LostFoundItem $sourceItem,
        bool $forceRecalculate = false,
        ?float $threshold = null
    ): array {
        $threshold = $threshold ?? (float) config('lost_found_ml.threshold', 0.25);
        $maxResults = (int) config('lost_found_ml.max_recommendations', 5);
        $targetJenis = $sourceItem->jenis === 'hilang' ? 'ditemukan' : 'hilang';

        $sourcePrep = $this->preprocess($sourceItem);

        // Fallback aman bila teks sumber kosong/hanya stopword
        if ($sourcePrep['is_empty']) {
            return $this->emptyPayload(
                $sourceItem,
                $targetJenis,
                $threshold,
                $sourcePrep,
                'insufficient_text',
                $sourcePrep['warning'] ?? 'Deskripsi barang terlalu minim untuk dianalisis.'
            );
        }

        $candidates = $this->fetchActiveOppositeCandidates($sourceItem, $targetJenis);
        if ($candidates->isEmpty()) {
            $this->clearPersistedMatches($sourceItem->id);

            return $this->emptyPayload(
                $sourceItem,
                $targetJenis,
                $threshold,
                $sourcePrep,
                'no_candidates',
                'Belum ada laporan ' . ($targetJenis === 'ditemukan' ? 'barang temuan' : 'barang hilang') . ' yang aktif untuk dibandingkan.'
            );
        }

        $hasMatchesTable = $this->hasMatchesTable();
        $cacheMetaKey = $this->cacheMetaKey($sourceItem->id);

        if (!$forceRecalculate && $hasMatchesTable && !$this->isCacheStale($sourceItem, $candidates, $cacheMetaKey)) {
            $cachedMeta = Cache::get($cacheMetaKey);
            $persisted = LostFoundMatch::with(['candidateItem.user'])
                ->where('source_item_id', $sourceItem->id)
                ->orderByDesc('similarity_score')
                ->get();

            if (is_array($cachedMeta) && ($persisted->isNotEmpty() || ($cachedMeta['matches_found'] ?? 0) === 0)) {
                return $this->formatFromPersisted(
                    $sourceItem,
                    $targetJenis,
                    $threshold,
                    $maxResults,
                    $sourcePrep,
                    $persisted,
                    $cachedMeta,
                    true
                );
            }
        }

        // Hitung ulang matriks TF-IDF + Cosine Similarity dan simpan hasilnya
        return $this->computeAndPersist($sourceItem, $targetJenis, $sourcePrep, $candidates, $threshold, $maxResults);
    }

    /**
     * Hitung ulang pencocokan untuk satu item dan kembalikan hasilnya.
     */
    public function recalculateForItem(LostFoundItem $item, ?float $threshold = null): array
    {
        return $this->getMatchesForItem($item, true, $threshold);
    }

    /**
     * Dipanggil otomatis ketika ada item baru/diperbarui/dihapus agar skor lawan jenis ikut segar.
     */
    public function syncMatchesOnItemChange(LostFoundItem $item, bool $deleted = false): void
    {
        if (!$this->hasMatchesTable()) {
            return;
        }

        if ($deleted) {
            LostFoundMatch::where('source_item_id', $item->id)
                ->orWhere('candidate_item_id', $item->id)
                ->delete();
        } else {
            $this->recalculateForItem($item);
        }

        // Refresh cache metadata item lawan jenis yang aktif
        $oppositeJenis = $item->jenis === 'hilang' ? 'ditemukan' : 'hilang';
        $oppositeItems = LostFoundItem::where('jenis', $oppositeJenis)
            ->whereIn('status', config('lost_found_ml.active_statuses', ['open', 'pending', 'claimed']))
            ->where('id', '!=', $item->id)
            ->get();

        foreach ($oppositeItems as $opposite) {
            $this->recalculateForItem($opposite);
        }
    }

    /**
     * Re-index seluruh item aktif (dipakai oleh Artisan command atau admin/satpam).
     *
     * @return array{processed_items: int, stored_matches: int}
     */
    public function recalculateAll(?float $threshold = null): array
    {
        $activeItems = LostFoundItem::whereIn(
            'status',
            config('lost_found_ml.active_statuses', ['open', 'pending', 'claimed'])
        )->get();

        $storedMatches = 0;
        foreach ($activeItems as $item) {
            $res = $this->recalculateForItem($item, $threshold);
            $storedMatches += count($res['recommendations']);
        }

        return [
            'processed_items' => $activeItems->count(),
            'stored_matches' => $storedMatches,
        ];
    }

    /**
     * Tandai atau batalkan status kandidat hasil ML ('marked' <-> 'suggested').
     */
    public function markCandidate(LostFoundItem $sourceItem, LostFoundItem $candidateItem, int $userId, string $status = 'marked'): array
    {
        if (!in_array($status, ['suggested', 'marked', 'verified'], true)) {
            $status = 'marked';
        }

        // Pastikan pasangan sudah pernah dihitung
        $this->getMatchesForItem($sourceItem, false);

        if ($this->hasMatchesTable()) {
            $match = LostFoundMatch::where('source_item_id', $sourceItem->id)
                ->where('candidate_item_id', $candidateItem->id)
                ->first();

            if (!$match) {
                // Jika skor di bawah threshold namun user tetap ingin menandai secara manual
                $computed = $this->computePairScore($sourceItem, $candidateItem);
                $match = LostFoundMatch::create([
                    'source_item_id' => $sourceItem->id,
                    'candidate_item_id' => $candidateItem->id,
                    'similarity_score' => $computed['similarity_score'],
                    'similarity_percent' => $computed['similarity_percent'],
                    'match_level' => $computed['match_level'],
                    'top_matched_terms' => $computed['top_matched_terms'],
                    'ml_metadata' => $computed['ml_metadata'],
                    'candidate_status' => $status,
                    'marked_by' => $status === 'suggested' ? null : $userId,
                    'computed_at' => now(),
                ]);
            } else {
                $match->update([
                    'candidate_status' => $status,
                    'marked_by' => $status === 'suggested' ? null : $userId,
                ]);
            }

            return $match->fresh()->toArray();
        }

        return [
            'source_item_id' => $sourceItem->id,
            'candidate_item_id' => $candidateItem->id,
            'candidate_status' => $status,
        ];
    }

    /**
     * Hitung matriks TF-IDF + Cosine Similarity untuk korpus [sourceItem, ...candidates]
     * dan simpan hasil di database + cache metadata.
     */
    protected function computeAndPersist(
        LostFoundItem $sourceItem,
        string $targetJenis,
        array $sourcePrep,
        Collection $candidates,
        float $threshold,
        int $maxResults
    ): array {
        $corpusDocs = [];
        $docTokensMap = [];

        $corpusDocs['source'] = $sourceItem;
        $docTokensMap['source'] = $sourcePrep['tokens'];

        $candidatePreps = [];
        foreach ($candidates as $cand) {
            $prep = $this->preprocess($cand);
            $candidatePreps[$cand->id] = $prep;
            if (!$prep['is_empty']) {
                $key = 'cand_' . $cand->id;
                $corpusDocs[$key] = $cand;
                $docTokensMap[$key] = $prep['tokens'];
            }
        }

        $N = count($docTokensMap);
        $df = [];
        foreach ($docTokensMap as $tokens) {
            foreach (array_unique($tokens) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        // Smooth IDF (sesuai Scikit-Learn TfidfVectorizer smooth_idf=True): ln((1 + N) / (1 + df)) + 1
        $idf = [];
        foreach ($df as $term => $freq) {
            $idf[$term] = log((1.0 + $N) / (1.0 + $freq)) + 1.0;
        }
        $vocabularySize = count($idf);

        // Vektor TF-IDF untuk dokumen sumber
        $sourceVec = $this->buildTfIdfVector($sourcePrep['tokens'], $idf);
        $sourceNorm = $this->vectorNorm($sourceVec);

        $scoredAll = [];
        foreach ($candidates as $cand) {
            $prep = $candidatePreps[$cand->id];
            if ($prep['is_empty'] || $sourceNorm <= 0.0) {
                $scoredAll[] = [
                    'candidate_item' => $cand,
                    'similarity_score' => 0.0,
                    'similarity_percent' => 0.0,
                    'match_level_key' => 'rendah',
                    'match_level' => 'Rendah',
                    'top_matched_terms' => [],
                    'token_count' => count($prep['tokens']),
                    'candidate_tokens' => $prep['tokens'],
                    'meets_threshold' => false,
                ];
                continue;
            }

            $candVec = $this->buildTfIdfVector($prep['tokens'], $idf);
            $candNorm = $this->vectorNorm($candVec);

            if ($candNorm <= 0.0) {
                $score = 0.0;
                $topTerms = [];
            } else {
                $dot = 0.0;
                $termContributions = [];
                $sourceTfMap = $this->termFrequencies($sourcePrep['tokens']);
                $candTfMap = $this->termFrequencies($prep['tokens']);

                foreach ($sourceVec as $term => $wSource) {
                    if (!isset($candVec[$term])) {
                        continue;
                    }
                    $wCand = $candVec[$term];
                    $prod = $wSource * $wCand;
                    $dot += $prod;

                    $termContributions[] = [
                        'term' => $term,
                        'tf_source' => round($sourceTfMap[$term] ?? 0.0, 4),
                        'tf_candidate' => round($candTfMap[$term] ?? 0.0, 4),
                        'idf' => round($idf[$term], 4),
                        'tfidf_source' => round($wSource, 4),
                        'tfidf_candidate' => round($wCand, 4),
                        'raw_product' => $prod,
                    ];
                }

                $denom = $sourceNorm * $candNorm;
                $score = $denom > 0.0 ? min(1.0, max(0.0, $dot / $denom)) : 0.0;

                foreach ($termContributions as &$tc) {
                    $contrib = $denom > 0.0 ? ($tc['raw_product'] / $denom) : 0.0;
                    $tc['contribution'] = round($contrib, 4);
                    $tc['share_percent'] = $score > 0.0 ? round(($contrib / $score) * 100, 1) : 0.0;
                    unset($tc['raw_product']);
                }
                unset($tc);

                usort($termContributions, fn ($a, $b) => $b['contribution'] <=> $a['contribution']);
                $topTerms = array_slice($termContributions, 0, (int) config('lost_found_ml.top_terms_limit', 5));
            }

            $roundedScore = round($score, 4);
            $percent = round($roundedScore * 100, 1);
            [$levelKey, $levelLabel] = $this->classifyLevel($roundedScore);

            $scoredAll[] = [
                'candidate_item' => $cand,
                'similarity_score' => $roundedScore,
                'similarity_percent' => $percent,
                'match_level_key' => $levelKey,
                'match_level' => $levelLabel,
                'top_matched_terms' => $topTerms,
                'token_count' => count($prep['tokens']),
                'candidate_tokens' => $prep['tokens'],
                'meets_threshold' => $roundedScore >= $threshold,
            ];
        }

        usort($scoredAll, fn ($a, $b) => $b['similarity_score'] <=> $a['similarity_score']);

        $now = now();
        $existingStatuses = [];

        if ($this->hasMatchesTable()) {
            $existingStatuses = LostFoundMatch::where('source_item_id', $sourceItem->id)
                ->get()
                ->keyBy('candidate_item_id');

            DB::transaction(function () use ($sourceItem, $scoredAll, $N, $candidates, $vocabularySize, $threshold, $now, $existingStatuses) {
                $keptCandidateIds = [];
                foreach ($scoredAll as $row) {
                    if ($row['similarity_score'] <= 0.0) {
                        continue;
                    }
                    $candId = $row['candidate_item']->id;
                    $keptCandidateIds[] = $candId;
                    $prev = $existingStatuses->get($candId);

                    LostFoundMatch::updateOrCreate(
                        [
                            'source_item_id' => $sourceItem->id,
                            'candidate_item_id' => $candId,
                        ],
                        [
                            'similarity_score' => $row['similarity_score'],
                            'similarity_percent' => $row['similarity_percent'],
                            'match_level' => $row['match_level_key'],
                            'top_matched_terms' => $row['top_matched_terms'],
                            'ml_metadata' => [
                                'document_count' => $N,
                                'candidate_pool_count' => $candidates->count(),
                                'vocabulary_size' => $vocabularySize,
                                'threshold' => $threshold,
                                'candidate_token_count' => $row['token_count'],
                            ],
                            'candidate_status' => $prev ? $prev->candidate_status : 'suggested',
                            'marked_by' => $prev ? $prev->marked_by : null,
                            'computed_at' => $now,
                        ]
                    );
                }

                if (empty($keptCandidateIds)) {
                    LostFoundMatch::where('source_item_id', $sourceItem->id)->delete();
                } else {
                    LostFoundMatch::where('source_item_id', $sourceItem->id)
                        ->whereNotIn('candidate_item_id', $keptCandidateIds)
                        ->delete();
                }
            });
        }

        // Susun rekomendasi di atas threshold (atau yang sudah ditandai secara manual)
        $recommendations = [];
        foreach ($scoredAll as $row) {
            $candId = $row['candidate_item']->id;
            $prev = $existingStatuses[$candId] ?? null;
            $candStatus = $prev ? $prev->candidate_status : 'suggested';

            if ($row['similarity_score'] >= $threshold || $candStatus === 'marked') {
                $recommendations[] = [
                    'candidate_item' => $row['candidate_item'],
                    'similarity_score' => $row['similarity_score'],
                    'similarity_percent' => $row['similarity_percent'],
                    'match_level_key' => $row['match_level_key'],
                    'match_level' => $row['match_level'],
                    'top_matched_terms' => $row['top_matched_terms'],
                    'candidate_status' => $candStatus,
                    'marked_by' => $prev ? $prev->marked_by : null,
                    'computed_at' => $now->toIso8601String(),
                ];
            }
        }
        $recommendations = array_slice($recommendations, 0, $maxResults);

        $allBreakdown = array_map(function ($row) use ($existingStatuses) {
            $prev = $existingStatuses[$row['candidate_item']->id] ?? null;
            return [
                'candidate_id' => $row['candidate_item']->id,
                'nama_barang' => $row['candidate_item']->nama_barang,
                'lokasi' => $row['candidate_item']->lokasi_ditemukan,
                'status' => $row['candidate_item']->status,
                'similarity_score' => $row['similarity_score'],
                'similarity_percent' => $row['similarity_percent'],
                'match_level' => $row['match_level'],
                'meets_threshold' => $row['meets_threshold'],
                'token_count' => $row['token_count'],
                'candidate_tokens' => $row['candidate_tokens'],
                'top_matched_terms' => $row['top_matched_terms'],
                'candidate_status' => $prev ? $prev->candidate_status : 'suggested',
            ];
        }, $scoredAll);

        $metaPayload = [
            'algorithm' => 'TF-IDF + Cosine Similarity (Smooth IDF)',
            'document_count' => $N,
            'candidate_pool_count' => $candidates->count(),
            'vocabulary_size' => $vocabularySize,
            'threshold' => $threshold,
            'threshold_percent' => round($threshold * 100, 1),
            'source_token_count' => count($sourcePrep['tokens']),
            'source_tokens' => array_values(array_unique($sourcePrep['tokens'])),
            'matches_found' => count($recommendations),
            'computed_at' => $now->toIso8601String(),
            'max_candidate_updated_at' => $this->maxCandidateUpdatedAt($candidates),
            'source_updated_at' => optional($sourceItem->updated_at)->toIso8601String(),
            'all_candidate_scores' => $allBreakdown,
        ];

        Cache::put($this->cacheMetaKey($sourceItem->id), $metaPayload, now()->addHours(12));

        $status = count($recommendations) > 0 ? 'ok' : 'no_matches_above_threshold';
        $message = $sourcePrep['warning'];
        if ($status === 'no_matches_above_threshold' && !$message) {
            $message = 'Belum ada laporan lawan jenis yang melampaui ambang batas kemiripan (' . round($threshold * 100, 0) . '%).';
        }

        return [
            'source_item_id' => $sourceItem->id,
            'target_jenis' => $targetJenis,
            'from_cache' => false,
            'computed_at' => $now->toIso8601String(),
            'status' => $status,
            'message' => $message,
            'ml_parameters' => $metaPayload,
            'recommendations' => $recommendations,
        ];
    }

    protected function formatFromPersisted(
        LostFoundItem $sourceItem,
        string $targetJenis,
        float $threshold,
        int $maxResults,
        array $sourcePrep,
        Collection $persisted,
        array $cachedMeta,
        bool $fromCache
    ): array {
        $recommendations = [];
        foreach ($persisted as $match) {
            if (!$match->candidateItem) {
                continue;
            }
            if ($match->similarity_score >= $threshold || $match->candidate_status === 'marked') {
                [, $levelLabel] = $this->classifyLevel((float) $match->similarity_score);
                $recommendations[] = [
                    'candidate_item' => $match->candidateItem,
                    'similarity_score' => (float) $match->similarity_score,
                    'similarity_percent' => (float) $match->similarity_percent,
                    'match_level_key' => $match->match_level,
                    'match_level' => $levelLabel,
                    'top_matched_terms' => $match->top_matched_terms ?? [],
                    'candidate_status' => $match->candidate_status,
                    'marked_by' => $match->marked_by,
                    'computed_at' => optional($match->computed_at)->toIso8601String(),
                ];
            }
        }
        $recommendations = array_slice($recommendations, 0, $maxResults);

        $status = count($recommendations) > 0 ? 'ok' : 'no_matches_above_threshold';
        $message = $sourcePrep['warning'];
        if ($status === 'no_matches_above_threshold' && !$message) {
            $message = 'Belum ada laporan lawan jenis yang melampaui ambang batas kemiripan (' . round($threshold * 100, 0) . '%).';
        }

        return [
            'source_item_id' => $sourceItem->id,
            'target_jenis' => $targetJenis,
            'from_cache' => $fromCache,
            'computed_at' => $cachedMeta['computed_at'] ?? optional($persisted->first()?->computed_at)->toIso8601String(),
            'status' => $status,
            'message' => $message,
            'ml_parameters' => $cachedMeta,
            'recommendations' => $recommendations,
        ];
    }

    protected function computePairScore(LostFoundItem $sourceItem, LostFoundItem $candidateItem): array
    {
        $res = $this->computeAndPersist(
            $sourceItem,
            $sourceItem->jenis === 'hilang' ? 'ditemukan' : 'hilang',
            $this->preprocess($sourceItem),
            collect([$candidateItem]),
            0.0,
            1
        );
        $first = $res['recommendations'][0] ?? null;

        return [
            'similarity_score' => $first['similarity_score'] ?? 0.0,
            'similarity_percent' => $first['similarity_percent'] ?? 0.0,
            'match_level' => $first['match_level_key'] ?? 'rendah',
            'top_matched_terms' => $first['top_matched_terms'] ?? [],
            'ml_metadata' => [
                'document_count' => $res['ml_parameters']['document_count'] ?? 2,
                'vocabulary_size' => $res['ml_parameters']['vocabulary_size'] ?? 0,
                'threshold' => 0.0,
            ],
        ];
    }

    protected function fetchActiveOppositeCandidates(LostFoundItem $sourceItem, string $targetJenis): Collection
    {
        return LostFoundItem::with('user')
            ->where('jenis', $targetJenis)
            ->where('id', '!=', $sourceItem->id)
            ->whereIn('status', config('lost_found_ml.active_statuses', ['open', 'pending', 'claimed']))
            ->latest()
            ->get();
    }

    protected function isCacheStale(LostFoundItem $sourceItem, Collection $candidates, string $cacheMetaKey): bool
    {
        $cached = Cache::get($cacheMetaKey);
        if (!is_array($cached)) {
            return true;
        }

        if (($cached['candidate_pool_count'] ?? -1) !== $candidates->count()) {
            return true;
        }

        if (($cached['source_updated_at'] ?? null) !== optional($sourceItem->updated_at)->toIso8601String()) {
            return true;
        }

        if (($cached['max_candidate_updated_at'] ?? null) !== $this->maxCandidateUpdatedAt($candidates)) {
            return true;
        }

        return false;
    }

    protected function maxCandidateUpdatedAt(Collection $candidates): ?string
    {
        $max = $candidates->max('updated_at');
        return $max ? $max->toIso8601String() : null;
    }

    protected function clearPersistedMatches(int $sourceItemId): void
    {
        if ($this->hasMatchesTable()) {
            LostFoundMatch::where('source_item_id', $sourceItemId)->delete();
        }
        Cache::forget($this->cacheMetaKey($sourceItemId));
    }

    protected function cacheMetaKey(int $itemId): string
    {
        return "lost_found_ml_meta_{$itemId}";
    }

    protected function hasMatchesTable(): bool
    {
        return Schema::hasTable('lost_found_matches');
    }

    protected function normalizeToken(string $token, array $synonyms): string
    {
        if (isset($synonyms[$token])) {
            $token = $synonyms[$token];
        }

        // Ringankan akhiran kepemilikan Bahasa Indonesia (-nya, -ku, -mu) bila panjang kata cukup
        if (mb_strlen($token, 'UTF-8') > 5) {
            $stripped = preg_replace('/(nya|ku|mu)$/u', '', $token);
            if (is_string($stripped) && mb_strlen($stripped, 'UTF-8') >= 3) {
                $token = $synonyms[$stripped] ?? $stripped;
            }
        }

        return $token;
    }

    /**
     * Hitung Term Frequency ternormalisasi TF(t, d) = count(t, d) / |d|.
     *
     * @param  array<int, string>  $tokens
     * @return array<string, float>
     */
    protected function termFrequencies(array $tokens): array
    {
        $total = count($tokens);
        if ($total === 0) {
            return [];
        }

        $counts = array_count_values($tokens);
        $tf = [];
        foreach ($counts as $term => $count) {
            $tf[$term] = $count / $total;
        }

        return $tf;
    }

    /**
     * Bangun vektor bobot TF-IDF untuk satu dokumen.
     *
     * @param  array<int, string>  $tokens
     * @param  array<string, float>  $idf
     * @return array<string, float>
     */
    protected function buildTfIdfVector(array $tokens, array $idf): array
    {
        $tf = $this->termFrequencies($tokens);
        $vec = [];
        foreach ($tf as $term => $tfVal) {
            if (isset($idf[$term])) {
                $vec[$term] = $tfVal * $idf[$term];
            }
        }

        return $vec;
    }

    /**
     * Hitung Euclidean norm (L2 norm) vektor.
     *
     * @param  array<string, float>  $vec
     */
    protected function vectorNorm(array $vec): float
    {
        $sumSq = 0.0;
        foreach ($vec as $weight) {
            $sumSq += $weight * $weight;
        }

        return sqrt($sumSq);
    }

    /**
     * Klasifikasi label tingkat kemiripan berdasarkan ambang skor.
     *
     * @return array{0: string, 1: string}
     */
    public function classifyLevel(float $score): array
    {
        $sangatMirip = (float) config('lost_found_ml.levels.sangat_mirip_min', 0.60);
        $cukupMirip = (float) config('lost_found_ml.levels.cukup_mirip_min', 0.35);

        if ($score >= $sangatMirip) {
            return ['sangat_mirip', 'Sangat Mirip'];
        }
        if ($score >= $cukupMirip) {
            return ['cukup_mirip', 'Cukup Mirip'];
        }

        return ['rendah', 'Rendah'];
    }

    protected function emptyPayload(
        LostFoundItem $sourceItem,
        string $targetJenis,
        float $threshold,
        array $sourcePrep,
        string $status,
        string $message
    ): array {
        return [
            'source_item_id' => $sourceItem->id,
            'target_jenis' => $targetJenis,
            'from_cache' => false,
            'computed_at' => now()->toIso8601String(),
            'status' => $status,
            'message' => $message,
            'ml_parameters' => [
                'algorithm' => 'TF-IDF + Cosine Similarity (Smooth IDF)',
                'document_count' => 1,
                'candidate_pool_count' => 0,
                'vocabulary_size' => count(array_unique($sourcePrep['tokens'])),
                'threshold' => $threshold,
                'threshold_percent' => round($threshold * 100, 1),
                'source_token_count' => count($sourcePrep['tokens']),
                'source_tokens' => array_values(array_unique($sourcePrep['tokens'])),
                'all_candidate_scores' => [],
            ],
            'recommendations' => [],
        ];
    }
}
