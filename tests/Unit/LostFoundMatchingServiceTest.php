<?php

namespace Tests\Unit;

use App\Models\LostFoundItem;
use App\Services\LostFoundMatchingService;
use Tests\TestCase;

class LostFoundMatchingServiceTest extends TestCase
{
    private LostFoundMatchingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LostFoundMatchingService();
    }

    public function test_preprocessing_cleans_stopwords_punctuation_and_normalizes_synonyms(): void
    {
        $item = new LostFoundItem([
            'nama_barang' => 'Dompet Kulit Coklat!!',
            'lokasi_ditemukan' => 'Kantin Gedung TULT',
            'deskripsi' => 'Barang hilang berwarna coklat tertinggal di dekat meja kantin, mohon hubungi HP saya.',
        ]);

        $prep = $this->service->preprocess($item);

        $this->assertFalse($prep['is_empty']);
        $this->assertContains('dompet', $prep['tokens']);
        $this->assertContains('kulit', $prep['tokens']);
        $this->assertContains('cokelat', $prep['tokens']); // sinonim coklat -> cokelat
        $this->assertContains('tult', $prep['tokens']);
        $this->assertContains('handphone', $prep['tokens']); // sinonim hp -> handphone
        $this->assertNotContains('hilang', $prep['tokens']);
        $this->assertNotContains('warna', $prep['tokens']);
        $this->assertNotContains('di', $prep['tokens']);
    }

    public function test_preprocessing_handles_empty_or_stopword_only_text_safely(): void
    {
        $emptyItem = new LostFoundItem([
            'nama_barang' => 'Barang Hilang',
            'lokasi_ditemukan' => 'Di sekitar',
            'deskripsi' => 'Mohon info jika menemukan barang yang tertinggal.',
        ]);

        $prep = $this->service->preprocess($emptyItem);

        $this->assertTrue($prep['is_empty']);
        $this->assertSame([], $prep['tokens']);
        $this->assertNotNull($prep['warning']);
    }
}
