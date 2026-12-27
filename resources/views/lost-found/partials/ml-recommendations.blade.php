@php
    $mlParams = $matchResult['ml_parameters'] ?? [];
    $recommendations = $matchResult['recommendations'] ?? [];
    $mlStatus = $matchResult['status'] ?? 'ok';
    $mlMessage = $matchResult['message'] ?? null;
    $thresholdPercent = $mlParams['threshold_percent'] ?? 25;
    $canMarkCandidate = in_array(Auth::user()->role, ['admin', 'satpam']) || Auth::id() === $lostFoundItem->user_id;
    $canViewMlDrawer = in_array(Auth::user()->role, ['admin', 'satpam']) || Auth::id() === $lostFoundItem->user_id;
    $targetLabel = ($matchResult['target_jenis'] ?? 'ditemukan') === 'ditemukan' ? 'Barang Temuan' : 'Barang Hilang';
@endphp

<!-- Panel Rekomendasi Kecocokan ML (TF-IDF + Cosine Similarity) -->
<div class="card" x-data="{ showMlDetails: false }">
    <div class="card-header flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-lg font-semibold text-gray-900">
                    Rekomendasi Kecocokan (TF-IDF + Cosine Similarity)
                </h3>
                <span class="badge badge-info text-xs">
                    {{ count($recommendations) }} Kandidat &ge; {{ $thresholdPercent }}%
                </span>
                @if(!empty($matchResult['from_cache']))
                    <span class="badge badge-secondary text-xs" title="Menggunakan hasil skor tersimpan di database">
                        Tersimpan
                    </span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Membandingkan kemiripan teks terhadap laporan <strong>{{ $targetLabel }}</strong> aktif
                @if(!empty($matchResult['computed_at']))
                    &bull; Diperbarui {{ \Carbon\Carbon::parse($matchResult['computed_at'])->diffForHumans() }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($canViewMlDrawer)
                <button type="button"
                        @click="showMlDetails = !showMlDetails"
                        class="btn btn-sm btn-outline">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span x-text="showMlDetails ? 'Tutup Detail ML' : 'Detail Perhitungan ML'">Detail Perhitungan ML</span>
                </button>
            @endif

            <form action="{{ route('lost-found.matches.recalculate', $lostFoundItem) }}"
                  method="POST"
                  x-data="{ loading: false }"
                  @submit="loading = true"
                  class="inline">
                @csrf
                <button type="submit"
                        :disabled="loading"
                        :class="{ 'opacity-60 cursor-wait': loading }"
                        class="btn btn-sm btn-primary">
                    <svg x-show="!loading" class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <svg x-show="loading" x-cloak class="w-4 h-4 mr-1.5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="loading ? 'Menghitung...' : 'Hitung Ulang Kecocokan'">Hitung Ulang Kecocokan</span>
                </button>
            </form>
        </div>
    </div>

    <div class="card-body space-y-4">
        @if($canViewMlDrawer)
            <!-- Drawer Detail Perhitungan ML (Admin / Satpam / Pelapor) -->
            <div x-show="showMlDetails" x-cloak class="p-4 bg-gray-50 border border-gray-200 rounded-xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-2">
                    <h4 class="text-sm font-semibold text-gray-800">Parameter &amp; Breakdown Perhitungan TF-IDF</h4>
                    <span class="badge badge-secondary text-xs">{{ $mlParams['algorithm'] ?? 'TF-IDF + Cosine Similarity' }}</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                    <div class="bg-white p-3 rounded-lg border border-gray-200">
                        <p class="text-xs text-gray-500">Jumlah Dokumen (N)</p>
                        <p class="text-lg font-bold text-gray-900">{{ $mlParams['document_count'] ?? 1 }}</p>
                    </div>
                    <div class="bg-white p-3 rounded-lg border border-gray-200">
                        <p class="text-xs text-gray-500">Vocabulary Size (|V|)</p>
                        <p class="text-lg font-bold text-gray-900">{{ $mlParams['vocabulary_size'] ?? 0 }}</p>
                    </div>
                    <div class="bg-white p-3 rounded-lg border border-gray-200">
                        <p class="text-xs text-gray-500">Threshold Minimum</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format((float) ($mlParams['threshold'] ?? 0.25), 2) }} ({{ $thresholdPercent }}%)</p>
                    </div>
                    <div class="bg-white p-3 rounded-lg border border-gray-200">
                        <p class="text-xs text-gray-500">Token Laporan Ini</p>
                        <p class="text-lg font-bold text-gray-900">{{ $mlParams['source_token_count'] ?? 0 }}</p>
                    </div>
                </div>

                @if(!empty($mlParams['source_tokens']))
                    <div>
                        <p class="text-xs font-medium text-gray-600 mb-1.5">Token Hasil Preprocessing Laporan Ini:</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($mlParams['source_tokens'] as $tok)
                                <span class="px-2 py-0.5 bg-white border border-gray-300 rounded text-xs text-gray-700 font-mono">{{ $tok }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($mlParams['all_candidate_scores']))
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs border border-gray-200 rounded-lg overflow-hidden bg-white">
                            <thead class="bg-gray-100 text-gray-700">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Kandidat</th>
                                    <th class="px-3 py-2 text-center font-semibold">Skor Cosine</th>
                                    <th class="px-3 py-2 text-center font-semibold">Lolos Threshold</th>
                                    <th class="px-3 py-2 text-left font-semibold">Kontribusi Token Teratas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($mlParams['all_candidate_scores'] as $row)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-gray-800">
                                            <a href="{{ route('lost-found.show', $row['candidate_id']) }}" class="hover:text-red-600 hover:underline">
                                                #{{ $row['candidate_id'] }} {{ $row['nama_barang'] }}
                                            </a>
                                            <span class="block text-[11px] text-gray-400">{{ $row['lokasi'] ?? '-' }}</span>
                                        </td>
                                        <td class="px-3 py-2 text-center font-mono">
                                            {{ number_format((float) $row['similarity_score'], 4) }}
                                            <span class="text-gray-500">({{ number_format((float) $row['similarity_percent'], 1) }}%)</span>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            @if($row['meets_threshold'])
                                                <span class="badge badge-success">Ya</span>
                                            @else
                                                <span class="badge badge-secondary">Tidak</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-gray-600">
                                            @if(!empty($row['top_matched_terms']))
                                                {{ collect($row['top_matched_terms'])->map(fn($t) => $t['term'] . ' (' . number_format((float)$t['contribution'], 3) . ')')->implode(', ') }}
                                            @else
                                                <span class="text-gray-400 italic">Tidak ada irisan token</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <!-- Pesan Peringatan / Fallback Aman -->
        @if($mlStatus === 'insufficient_text')
            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                <p class="font-medium">Analisis ML Belum Dapat Dijalankan</p>
                <p class="text-xs mt-1">{{ $mlMessage }}</p>
            </div>
        @elseif($mlMessage && count($recommendations) > 0)
            <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-800">
                {{ $mlMessage }}
            </div>
        @endif

        <!-- Daftar Rekomendasi -->
        @if(empty($recommendations))
            @if($mlStatus !== 'insufficient_text')
                <div class="text-center py-8 px-4 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                    <svg class="w-10 h-10 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <p class="text-sm font-medium text-gray-700">Belum ada kandidat kecocokan di atas threshold ({{ $thresholdPercent }}%)</p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $mlMessage ?? 'Saat laporan lawan jenis baru masuk atau diperbarui, sistem akan menghitung skor kemiripan secara otomatis.' }}
                    </p>
                </div>
            @endif
        @else
            <div class="space-y-4">
                @foreach($recommendations as $rec)
                    @php
                        $cand = $rec['candidate_item'];
                        $scorePercent = (float) $rec['similarity_percent'];
                        $scoreRaw = (float) $rec['similarity_score'];
                        $levelKey = $rec['match_level_key'];
                        $levelBadgeClass = match ($levelKey) {
                            'sangat_mirip' => 'badge-success',
                            'cukup_mirip' => 'badge-warning',
                            default => 'badge-secondary',
                        };
                        $barColorClass = match ($levelKey) {
                            'sangat_mirip' => 'bg-green-500',
                            'cukup_mirip' => 'bg-yellow-500',
                            default => 'bg-gray-400',
                        };
                    @endphp

                    <div x-data="{ compareOpen: false }"
                         class="border rounded-xl p-4 transition-all {{ $rec['candidate_status'] === 'marked' ? 'border-green-400 bg-green-50/30' : 'border-gray-200 bg-white' }}">
                        <div class="flex flex-col sm:flex-row gap-4">
                            <!-- Thumbnail -->
                            <div class="w-full sm:w-24 h-24 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0 border border-gray-200">
                                @if($cand->foto)
                                    <img src="{{ Storage::url($cand->foto) }}" alt="{{ $cand->nama_barang }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center {{ $cand->jenis === 'hilang' ? 'bg-red-50 text-red-300' : 'bg-blue-50 text-blue-300' }}">
                                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    </div>
                                @endif
                            </div>

                            <!-- Info & Skor -->
                            <div class="flex-1 min-w-0 space-y-2.5">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            <span class="badge {{ $cand->jenis === 'hilang' ? 'badge-danger' : 'badge-info' }}">
                                                {{ $cand->jenis === 'hilang' ? 'HILANG' : 'DITEMUKAN' }}
                                            </span>
                                            <span class="badge status-{{ $cand->status }}">{{ ucfirst($cand->status) }}</span>
                                            @if($rec['candidate_status'] === 'marked')
                                                <span class="badge badge-success">Ditandai Kandidat</span>
                                            @endif
                                        </div>
                                        <a href="{{ route('lost-found.show', $cand) }}" class="text-base font-semibold text-gray-900 hover:text-red-600 transition-colors">
                                            {{ $cand->nama_barang }}
                                        </a>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Lokasi: <span class="font-medium text-gray-700">{{ $cand->lokasi_ditemukan ?? '-' }}</span>
                                            &bull; Pelapor: {{ $cand->user?->name ?? '-' }}
                                            &bull; {{ $cand->created_at?->diffForHumans() }}
                                        </p>
                                    </div>

                                    <!-- Badge Skor Kemiripan & Label Tingkat Kecocokan -->
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <div class="flex items-center sm:justify-end gap-1.5">
                                            <span class="badge {{ $levelBadgeClass }}">{{ $rec['match_level'] }}</span>
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-900 text-white font-mono">
                                                {{ number_format($scorePercent, 1) }}% ({{ number_format($scoreRaw, 3) }})
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Progress Bar -->
                                <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                                    <div class="{{ $barColorClass }} h-2 rounded-full transition-all duration-300"
                                         style="width: {{ min(100, max(0, $scorePercent)) }}%"></div>
                                </div>

                                <p class="text-xs text-gray-600 line-clamp-2">{{ $cand->deskripsi }}</p>

                                <!-- Chip/Tag Top Matched Terms -->
                                @if(!empty($rec['top_matched_terms']))
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                        <span class="text-[11px] font-medium text-gray-500 mr-1">Kata kunci cocok:</span>
                                        @foreach($rec['top_matched_terms'] as $termInfo)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200"
                                                  title="Kontribusi Cosine: {{ number_format((float) ($termInfo['contribution'] ?? 0), 4) }} (IDF: {{ number_format((float) ($termInfo['idf'] ?? 0), 3) }})">
                                                #{{ $termInfo['term'] }}
                                                <span class="ml-1 text-[10px] text-red-500">{{ number_format((float) ($termInfo['share_percent'] ?? 0), 0) }}%</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Tombol Aksi Cepat -->
                                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
                                    <button type="button"
                                            @click="compareOpen = !compareOpen"
                                            class="btn btn-sm btn-outline">
                                        <span x-text="compareOpen ? 'Tutup Perbandingan' : 'Bandingkan'">Bandingkan</span>
                                    </button>

                                    @if($canMarkCandidate)
                                        <form action="{{ route('lost-found.matches.mark', [$lostFoundItem, $cand]) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="{{ $rec['candidate_status'] === 'marked' ? 'unmark' : 'mark' }}">
                                            <button type="submit"
                                                    class="btn btn-sm {{ $rec['candidate_status'] === 'marked' ? 'btn-success' : 'btn-outline' }}">
                                                {{ $rec['candidate_status'] === 'marked' ? 'Kandidat Ditandai (Batalkan)' : 'Tandai Kandidat' }}
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('lost-found.show', $cand) }}" class="btn btn-sm btn-primary">
                                        {{ $cand->jenis === 'ditemukan' ? 'Detail & Ajukan Klaim' : 'Detail & Proses Verifikasi' }}
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Drawer Bandingkan Side-by-Side -->
                        <div x-show="compareOpen" x-cloak class="mt-4 pt-4 border-t border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-lg text-xs">
                            <div class="bg-white p-3 rounded-lg border border-gray-200 space-y-1.5">
                                <p class="font-semibold text-gray-900 uppercase tracking-wider text-[11px]">Laporan Ini ({{ strtoupper($lostFoundItem->jenis) }})</p>
                                <p class="font-bold text-sm text-gray-900">{{ $lostFoundItem->nama_barang }}</p>
                                <p class="text-gray-500">Lokasi: <span class="text-gray-800">{{ $lostFoundItem->lokasi_ditemukan ?? '-' }}</span></p>
                                <p class="text-gray-700 leading-relaxed">{{ $lostFoundItem->deskripsi }}</p>
                                <p class="text-gray-500 pt-1">Pelapor: {{ $lostFoundItem->user->name }}</p>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-blue-200 space-y-1.5">
                                <p class="font-semibold text-blue-800 uppercase tracking-wider text-[11px]">Kandidat ({{ strtoupper($cand->jenis) }}) &bull; Skor {{ number_format($scorePercent, 1) }}%</p>
                                <p class="font-bold text-sm text-gray-900">{{ $cand->nama_barang }}</p>
                                <p class="text-gray-500">Lokasi: <span class="text-gray-800">{{ $cand->lokasi_ditemukan ?? '-' }}</span></p>
                                <p class="text-gray-700 leading-relaxed">{{ $cand->deskripsi }}</p>
                                <p class="text-gray-500 pt-1">Pelapor: {{ $cand->user?->name ?? '-' }} ({{ $cand->user?->phone ?? $cand->user?->email ?? '-' }})</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
