<?php

namespace Tests\Feature;

use App\Models\LostFoundItem;
use App\Models\User;
use App\Services\LostFoundMatchingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LostFoundMatchingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tfidf_cosine_similarity_ranks_matching_item_above_threshold_with_explainability_and_cache(): void
    {
        $mahasiswa = User::where('email', 'mahasiswa@telkom.id')->first() ?? User::factory()->create(['role' => 'civitas']);
        $dosen = User::where('email', 'dosen@telkom.id')->first() ?? User::factory()->create(['role' => 'civitas']);

        $lost = LostFoundItem::create([
            'user_id' => $mahasiswa->id,
            'jenis' => 'hilang',
            'nama_barang' => 'Dompet Kulit Cokelat Eiger',
            'lokasi_ditemukan' => 'Kantin Gedung TULT Lantai 1',
            'deskripsi' => 'Dompet kulit coklat merk Eiger berisi KTM mahasiswa dan kartu ATM BCA.',
            'status' => 'open',
        ]);

        $foundMatch = LostFoundItem::create([
            'user_id' => $dosen->id,
            'jenis' => 'ditemukan',
            'nama_barang' => 'Dompet Coklat Merk Eiger',
            'lokasi_ditemukan' => 'Meja Kantin TULT',
            'deskripsi' => 'Ditemukan dompet kulit eiger berwarna cokelat beserta KTM di kantin TULT.',
            'status' => 'open',
        ]);

        $foundUnrelated = LostFoundItem::create([
            'user_id' => $dosen->id,
            'jenis' => 'ditemukan',
            'nama_barang' => 'Payung Lipat Biru',
            'lokasi_ditemukan' => 'Parkiran Motor Belakang',
            'deskripsi' => 'Payung lipat biru bergagang kayu ditemukan di rak helm.',
            'status' => 'open',
        ]);

        Cache::forget("lost_found_ml_meta_{$lost->id}");
        $service = app(LostFoundMatchingService::class);

        $firstRun = $service->getMatchesForItem($lost, false, 0.25);

        $this->assertFalse($firstRun['from_cache']);
        $this->assertSame('ok', $firstRun['status']);
        $this->assertNotEmpty($firstRun['recommendations']);
        $this->assertSame($foundMatch->id, $firstRun['recommendations'][0]['candidate_item']->id);
        $this->assertGreaterThan(0.25, $firstRun['recommendations'][0]['similarity_score']);
        $this->assertLessThanOrEqual(1.0, $firstRun['recommendations'][0]['similarity_score']);
        $this->assertNotEmpty($firstRun['recommendations'][0]['top_matched_terms']);

        $matchedTokens = array_column($firstRun['recommendations'][0]['top_matched_terms'], 'term');
        $this->assertContains('eiger', $matchedTokens);

        // Verify unrelated payung is NOT above threshold in recommendations
        $recIds = array_map(fn ($r) => $r['candidate_item']->id, $firstRun['recommendations']);
        $this->assertNotContains($foundUnrelated->id, $recIds);

        // Second call should read persisted metadata from DB/cache
        $secondRun = $service->getMatchesForItem($lost, false, 0.25);
        $this->assertTrue($secondRun['from_cache']);
        $this->assertCount(count($firstRun['recommendations']), $secondRun['recommendations']);
    }

    public function test_web_show_recalculate_and_mark_candidate_endpoints_work_and_enforce_auth(): void
    {
        $mahasiswa = User::where('email', 'mahasiswa@telkom.id')->first() ?? User::factory()->create(['role' => 'civitas']);
        $dosen = User::where('email', 'dosen@telkom.id')->first() ?? User::factory()->create(['role' => 'civitas']);
        $warga = User::where('email', 'warga@email.com')->first() ?? User::factory()->create(['role' => 'warga']);

        $lost = LostFoundItem::create([
            'user_id' => $mahasiswa->id,
            'jenis' => 'hilang',
            'nama_barang' => 'Kacamata Frame Hitam Bulat',
            'lokasi_ditemukan' => 'Ruang Kelas FIT',
            'deskripsi' => 'Kacamata minus frame besi tipis hitam beserta kotak abu.',
            'status' => 'open',
        ]);

        $found = LostFoundItem::create([
            'user_id' => $dosen->id,
            'jenis' => 'ditemukan',
            'nama_barang' => 'Kacamata Hitam Frame Tipis',
            'lokasi_ditemukan' => 'Kelas Gedung FIT',
            'deskripsi' => 'Ditemukan kacamata frame bulat hitam di meja kelas FIT.',
            'status' => 'open',
        ]);

        // Detail page renders ML panel cleanly
        $this->actingAs($mahasiswa)
            ->get(route('lost-found.show', $lost))
            ->assertOk()
            ->assertSee('Rekomendasi Kecocokan (TF-IDF + Cosine Similarity)')
            ->assertSee('Kacamata Hitam Frame Tipis');

        // Recalculate endpoint
        $this->actingAs($mahasiswa)
            ->post(route('lost-found.matches.recalculate', $lost))
            ->assertRedirect(route('lost-found.show', $lost));

        // Non-owner / non-admin / non-satpam cannot mark candidate (403)
        $this->actingAs($warga)
            ->post(route('lost-found.matches.mark', [$lost, $found]), ['action' => 'mark'])
            ->assertStatus(403);

        // Reporter can mark candidate
        $this->actingAs($mahasiswa)
            ->post(route('lost-found.matches.mark', [$lost, $found]), ['action' => 'mark'])
            ->assertRedirect();

        $this->assertDatabaseHas('lost_found_matches', [
            'source_item_id' => $lost->id,
            'candidate_item_id' => $found->id,
            'candidate_status' => 'marked',
            'marked_by' => $mahasiswa->id,
        ]);

        // API endpoints return expected ML JSON structure
        $this->actingAs($mahasiswa, 'sanctum')
            ->getJson("/api/v1/lost-found/{$lost->id}/matches")
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'source_item_id',
                    'target_jenis',
                    'status',
                    'ml_parameters' => ['algorithm', 'document_count', 'vocabulary_size', 'threshold'],
                    'recommendations' => [
                        '*' => [
                            'candidate_item' => ['id', 'nama_barang', 'jenis', 'status'],
                            'similarity_score',
                            'similarity_percent',
                            'match_level',
                            'top_matched_terms',
                        ],
                    ],
                ],
            ]);
    }
}
