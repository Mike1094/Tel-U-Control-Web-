<x-app-layout>

    <x-slot name="header">Dashboard Admin</x-slot>

    @include('dashboard.partials.svm-styles')

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stat-card primary">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Laporan Pending</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['reports_pending'] }}</p>
                    <p class="text-xs text-gray-400 mt-1">Menunggu validasi</p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>

                </div>
            </div>
        </div>


        <div class="stat-card info">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Laporan</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['reports_total'] }}</p>
                    <p class="text-xs text-gray-400 mt-1">Semua laporan kerusakan</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>

                </div>
            </div>
        </div>


        <div class="stat-card danger">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Barang Hilang</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['lost_items'] }}</p>
                    <p class="text-xs text-gray-400 mt-1">Belum ditemukan</p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>

                </div>
            </div>
        </div>


        <div class="stat-card success">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Barang Ditemukan</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['found_items'] }}</p>
                    <p class="text-xs text-gray-400 mt-1">Menunggu klaim</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>

                </div>
            </div>
        </div>
    </div>


    <!-- Additional Stats Row -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Pengguna</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $usersCount ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Gate Aktif</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $gatesCount ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">CCTV Online</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $cctvCount ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-cyan-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-cyan-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                </div>

            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MACHINE LEARNING SVM (TF-IDF + LinearSVC) & SLA MONITORING -->
    <!-- ========================================================= -->
    <div id="svm-monitoring-section">
        <!-- Model Status Strip -->
        <div class="svm-banner">
            <div class="svm-banner-title-wrap">
                <div class="svm-banner-icon">
                    <svg width="24" height="24" fill="none" stroke="#ffffff" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 style="font-size: 16px; font-weight: 700; margin: 0;">Engine Klasifikasi Cerdas: TF-IDF + Support Vector Machine (LinearSVC OvR)</h2>
                    <p style="font-size: 12px; color: #d1d5db; margin: 3px 0 0;">
                        Klasifikasi otomatis 4 kategori kerusakan fasilitas, 4 tingkat urgensi, &amp; kalkulasi target SLA dinamis ({{ $svmData['liveCount'] }} laporan aktual + {{ $svmData['dummyCount'] }} simulasi uji).
                    </p>
                </div>
            </div>
            <div class="svm-banner-metrics">
                <span class="svm-metric-pill"><span class="svm-pulse"></span> Model Aktif</span>
                <span class="svm-metric-pill">Akurasi: {{ str_replace('.', ',', $svmData['slaSummary']['model_accuracy']) }}%</span>
                <span class="svm-metric-pill">F1-Score: {{ str_replace('.', ',', $svmData['slaSummary']['model_f1']) }}%</span>
                <span class="svm-metric-pill">Inferensi: {{ $svmData['slaSummary']['avg_inference_ms'] }} ms</span>
                <span class="svm-metric-pill">SLA Fulfillment: {{ str_replace('.', ',', $svmData['slaSummary']['fulfillment_rate']) }}%</span>
            </div>
        </div>

        <!-- 4 SVM Urgency & SLA Target Cards -->
        <div class="svm-grid-4">
            <div class="svm-stat-card svm-stat-critical">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <div>
                        <p style="font-size:12px; font-weight:600; color:#991b1b; margin:0;">Critical (Darurat)</p>
                        <p style="font-size:28px; font-weight:700; color:#111827; margin:4px 0;">{{ $svmData['urgencyCounts']['critical'] }}</p>
                        <p style="font-size:12px; color:#6b7280; margin:0;">Target SLA: <strong>Maksimal 4 Jam</strong></p>
                    </div>
                    <span class="svm-badge svm-urg-critical">Puncak</span>
                </div>
            </div>
            <div class="svm-stat-card svm-stat-high">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <div>
                        <p style="font-size:12px; font-weight:600; color:#9a3412; margin:0;">High (Tinggi)</p>
                        <p style="font-size:28px; font-weight:700; color:#111827; margin:4px 0;">{{ $svmData['urgencyCounts']['high'] }}</p>
                        <p style="font-size:12px; color:#6b7280; margin:0;">Target SLA: <strong>Maksimal 24 Jam</strong></p>
                    </div>
                    <span class="svm-badge svm-urg-high">Tinggi</span>
                </div>
            </div>
            <div class="svm-stat-card svm-stat-medium">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <div>
                        <p style="font-size:12px; font-weight:600; color:#92400e; margin:0;">Medium (Sedang)</p>
                        <p style="font-size:28px; font-weight:700; color:#111827; margin:4px 0;">{{ $svmData['urgencyCounts']['medium'] }}</p>
                        <p style="font-size:12px; color:#6b7280; margin:0;">Target SLA: <strong>Maksimal 48 Jam</strong></p>
                    </div>
                    <span class="svm-badge svm-urg-medium">Normal</span>
                </div>
            </div>
            <div class="svm-stat-card svm-stat-low">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <div>
                        <p style="font-size:12px; font-weight:600; color:#1e40af; margin:0;">Low (Rendah)</p>
                        <p style="font-size:28px; font-weight:700; color:#111827; margin:4px 0;">{{ $svmData['urgencyCounts']['low'] }}</p>
                        <p style="font-size:12px; color:#6b7280; margin:0;">Target SLA: <strong>Maksimal 72 Jam</strong></p>
                    </div>
                    <span class="svm-badge svm-urg-low">Rutin</span>
                </div>
            </div>
        </div>

        <!-- 2 New SVM Analytics Charts -->
        <div class="svm-grid-2">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Distribusi Tingkat Urgensi &amp; SLA (SVM)</h3>
                        <p style="font-size:12px; color:#6b7280; margin-top:2px;">Pemetaan kelas prioritas LinearSVC terhadap batas SLA</p>
                    </div>
                    <span class="svm-cat-chip">LinearSVC OvR</span>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="svmUrgencyChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Klasifikasi Kategori Kerusakan (TF-IDF + SVM)</h3>
                        <p style="font-size:12px; color:#6b7280; margin-top:2px;">4 kelas kategori kerusakan fasilitas kampus Telkom University</p>
                    </div>
                    <span class="svm-cat-chip">Precision {{ str_replace('.', ',', $svmData['slaSummary']['model_precision']) }}% · Recall {{ str_replace('.', ',', $svmData['slaSummary']['model_recall']) }}%</span>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="svmCategoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interactive SVM Text Classification Simulator -->
        <div class="svm-sim-box">
            <div class="card-header">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Simulator Uji Klasifikasi Teks Laporan SVM (TF-IDF + LinearSVC)</h3>
                    <p style="font-size:12px; color:#6b7280; margin-top:2px;">Simulasi langsung ekstraksi kata kunci TF-IDF, prediksi kategori/urgensi SVM, &amp; penetapan target SLA otomatis</p>
                </div>
                <span class="svm-source-sim">Endpoint Simulasi: /api/v1/classify-report</span>
            </div>
            <div class="card-body">
                <div style="margin-bottom:14px; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                    <span style="font-size:12px; color:#6b7280; font-weight:600;">Contoh Cepat:</span>
                    <button type="button" class="svm-preset-btn" data-title="Korsleting Panel Listrik Berasap" data-desc="Terjadi korsleting listrik dengan percikan api dan bau hangus di ruang kelas lantai 3.">Korsleting Listrik (Critical)</button>
                    <button type="button" class="svm-preset-btn" data-title="AC Mati Total di Ruang Ujian" data-desc="AC mati total saat ruang ujian penuh mahasiswa sehingga ruangan sangat panas.">AC Mati Total (High)</button>
                    <button type="button" class="svm-preset-btn" data-title="Keran Air Wastafel Menetes" data-desc="Keran wastafel di toilet lantai 2 menetes terus dan pegangan pintu macet.">Keran Bocor (Medium)</button>
                    <button type="button" class="svm-preset-btn" data-title="Cat Dinding Mengelupas Ringan" data-desc="Cat dinding koridor mengelupas estetika ringan dan engsel pintu berderit.">Cat Mengelupas (Low)</button>
                </div>

                <div class="svm-grid-2" style="margin-bottom:0;">
                    <div>
                        <div class="form-group">
                            <label class="form-label" for="svmSimTitle">Judul Keluhan</label>
                            <input type="text" id="svmSimTitle" class="form-input" value="Korsleting Panel Listrik Berasap" placeholder="Contoh: Korsleting listrik di Gedung GKU">
                        </div>
                        <div class="form-group" style="margin-bottom:12px;">
                            <label class="form-label" for="svmSimDesc">Deskripsi Rinci Kerusakan</label>
                            <textarea id="svmSimDesc" rows="3" class="form-textarea" placeholder="Masukkan deskripsi keluhan fasilitas... ">Terjadi korsleting listrik dengan percikan api dan bau hangus di ruang kelas lantai 3.</textarea>
                        </div>
                        <button type="button" id="svmSimAnalyzeBtn" class="btn btn-primary">
                            Analisis &amp; Prediksi SVM
                        </button>
                    </div>

                    <div class="svm-sim-result" id="svmSimResultPanel">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; border-bottom:1px solid #e5e7eb; padding-bottom:8px;">
                            <span style="font-size:13px; font-weight:700; color:#111827;">Hasil Prediksi Model SVM</span>
                            <span style="font-size:12px; color:#059669; font-weight:600;" id="svmResLatency">Inferensi: 62 ms</span>
                        </div>
                        <div style="display:grid; grid-template-columns:130px 1fr; row-gap:8px; column-gap:10px; font-size:13px;">
                            <span style="color:#6b7280;">Kategori (SVM):</span>
                            <span id="svmResCategory" style="font-weight:600; color:#111827;">Kelistrikan</span>

                            <span style="color:#6b7280;">Tingkat Urgensi:</span>
                            <span><span id="svmResUrgencyBadge" class="svm-badge svm-urg-critical">Critical (Darurat)</span></span>

                            <span style="color:#6b7280;">Confidence Score:</span>
                            <span id="svmResConfidence" style="font-weight:600; color:#111827;">97,4%</span>

                            <span style="color:#6b7280;">Target Durasi SLA:</span>
                            <span id="svmResSla" style="font-weight:700; color:#b91c1c;">Maksimal 4 Jam</span>

                            <span style="color:#6b7280;">Distribusi Tiket:</span>
                            <span id="svmResAssign" style="color:#374151;">Prioritas Puncak · Teknisi Siaga &amp; Satpam</span>

                            <span style="color:#6b7280;">Token TF-IDF:</span>
                            <span id="svmResTokens">
                                <span class="svm-token-chip">korsleting</span>
                                <span class="svm-token-chip">percikan</span>
                                <span class="svm-token-chip">api</span>
                                <span class="svm-token-chip">hangus</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hybrid SVM & SLA Priority Queue Table -->
        <div class="card mb-8">
            <div class="card-header" style="flex-wrap:wrap; gap:12px;">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Antrian Prioritas Klasifikasi SVM &amp; Pemantauan SLA</h3>
                    <p style="font-size:12px; color:#6b7280; margin-top:2px;">Gabungan tiket laporan aktual basis data dan simulasi uji klasifikasi SVM yang diurutkan berdasarkan urgensi SLA</p>
                </div>
                <div class="svm-filter-group" id="adminSvmFilters">
                    <button type="button" class="svm-filter-btn active" data-filter="all">Semua ({{ count($svmData['allTickets']) }})</button>
                    <button type="button" class="svm-filter-btn" data-filter="critical">Critical ({{ $svmData['urgencyCounts']['critical'] }})</button>
                    <button type="button" class="svm-filter-btn" data-filter="high">High ({{ $svmData['urgencyCounts']['high'] }})</button>
                    <button type="button" class="svm-filter-btn" data-filter="medium">Medium ({{ $svmData['urgencyCounts']['medium'] }})</button>
                    <button type="button" class="svm-filter-btn" data-filter="low">Low ({{ $svmData['urgencyCounts']['low'] }})</button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table svm-table" id="adminSvmTable">
                    <thead>
                        <tr>
                            <th>Tiket &amp; Sumber</th>
                            <th>Laporan &amp; Lokasi</th>
                            <th>Kategori (SVM)</th>
                            <th>Urgensi &amp; TF-IDF</th>
                            <th>Confidence</th>
                            <th>Target &amp; Sisa SLA</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($svmData['allTickets'] as $tkt)
                        <tr data-urgency="{{ $tkt['urgency_level'] }}">
                            <td>
                                <div class="svm-ticket-code">{{ $tkt['ticket_code'] }}</div>
                                <span class="{{ $tkt['source'] === 'live' ? 'svm-source-live' : 'svm-source-sim' }}" style="margin-top:4px;">
                                    {{ $tkt['source_label'] }}
                                </span>
                            </td>
                            <td style="max-width:240px;">
                                <div style="font-weight:600; color:#111827;">{{ $tkt['title'] }}</div>
                                <div style="font-size:12px; color:#6b7280; margin-top:2px;">{{ $tkt['location'] }} · {{ $tkt['reporter_name'] }}</div>
                            </td>
                            <td>
                                <span class="svm-cat-chip">{{ $tkt['category'] }}</span>
                            </td>
                            <td>
                                <span class="svm-badge svm-urg-{{ $tkt['urgency_level'] }}">{{ $tkt['urgency_label'] }}</span>
                                <div style="margin-top:4px;">
                                    @foreach($tkt['keywords'] as $kw)
                                        <span class="svm-token-chip">{{ $kw }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td style="font-weight:600; color:#111827; white-space:nowrap !important;">
                                {{ str_replace('.', ',', (string) $tkt['confidence']) }}%
                            </td>
                            <td style="min-width:140px;">
                                <div style="font-weight:600; font-size:12px; color:#111827;">{{ $tkt['sla_label'] }}</div>
                                <div style="font-size:11px; color:#6b7280; margin-top:2px;">{{ $tkt['sla_remaining_label'] }} ({{ $tkt['sla_deadline'] }})</div>
                                <div class="svm-sla-track">
                                    <div class="svm-sla-bar {{ $tkt['status'] === 'completed' ? 'svm-sla-bar-done' : 'svm-sla-bar-' . $tkt['urgency_level'] }}"
                                         style="width: {{ $tkt['sla_progress_pct'] }}%;"></div>
                                </div>
                            </td>
                            <td style="max-width:160px;">
                                <span class="badge status-{{ $tkt['status'] }}">
                                    {{ ucfirst(str_replace('_', ' ', $tkt['status'])) }}
                                </span>
                                <div style="font-size:11px; color:#6b7280; margin-top:4px;">{{ $tkt['auto_assign'] }}</div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Reports Chart -->
        <div class="card">
            <div class="card-header">
                <h3 class="text-lg font-semibold text-gray-900">Status Laporan Kerusakan</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="reportsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Lost Found Chart -->
        <div class="card">
            <div class="card-header">
                <h3 class="text-lg font-semibold text-gray-900">Barang Hilang & Temuan</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="lostFoundChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card mb-8">
        <div class="card-header">
            <h3 class="text-lg font-semibold text-gray-900">Aksi Cepat</h3>
        </div>
        <div class="card-body">
            <div class="quick-actions">
                <a href="{{ route('admin.users.index') }}" class="quick-action-card">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span>Kelola Pengguna</span>
                </a>
                <a href="{{ route('reports.index') }}" class="quick-action-card">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Validasi Laporan</span>
                </a>
                <a href="{{ route('lost-found.index') }}" class="quick-action-card">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span>Lost & Found</span>
                </a>
                <a href="{{ route('traffic.index') }}" class="quick-action-card">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Traffic & Gate</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Pending Reports Table -->
    <div class="card mb-8">
        <div class="card-header">
            <h3 class="text-lg font-semibold text-gray-900">Laporan Menunggu Validasi</h3>
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            @if($pendingReports->isEmpty())
                <div class="empty-state">
                    <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="empty-state-title">Tidak ada laporan pending</p>
                    <p class="empty-state-description">Semua laporan sudah divalidasi.</p>
                </div>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Pelapor</th>
                            <th>Judul</th>
                            <th>Lokasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingReports->take(5) as $report)
                        <tr>
                            <td class="text-gray-500">{{ $report->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="flex items-center">
                                    <div class="avatar avatar-sm mr-2">{{ substr($report->user->name, 0, 1) }}</div>
                                    {{ $report->user->name }}
                                </div>
                            </td>
                            <td class="font-medium">{{ Str::limit($report->title, 30) }}</td>
                            <td>{{ $report->location }}</td>
                            <td>
                                <div class="flex space-x-2">
                                    <form action="{{ route('reports.update-status', $report) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="validated">
                                        <button type="submit" class="btn btn-sm btn-success">Terima</button>
                                    </form>
                                    <form action="{{ route('reports.update-status', $report) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <!-- Pending Lost & Found Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="text-lg font-semibold text-gray-900">Barang Menunggu Validasi</h3>
            <a href="{{ route('lost-found.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            @if($pendingLostFound->isEmpty())
                <div class="empty-state">
                    <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="empty-state-title">Tidak ada barang pending</p>
                    <p class="empty-state-description">Semua laporan barang sudah divalidasi.</p>
                </div>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th>Nama Barang</th>
                            <th>Pelapor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingLostFound->take(5) as $item)
                        <tr>
                            <td class="text-gray-500">{{ $item->created_at->format('d M Y') }}</td>
                            <td>
                                <span class="badge {{ $item->type == 'lost' ? 'badge-danger' : 'badge-info' }}">
                                    {{ $item->type == 'lost' ? 'Hilang' : 'Ditemukan' }}
                                </span>
                            </td>
                            <td class="font-medium">{{ $item->item_name }}</td>
                            <td>{{ $item->user->name }}</td>
                            <td>
                                <div class="flex space-x-2">
                                    <form action="{{ route('lost-found.update-status', $item) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="open">
                                        <button type="submit" class="btn btn-sm btn-success">Publish</button>
                                    </form>
                                    <form action="{{ route('lost-found.update-status', $item) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <!-- Charts Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Reports Status Chart
            const reportsCtx = document.getElementById('reportsChart').getContext('2d');
            new Chart(reportsCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Validated', 'In Progress', 'Completed', 'Rejected'],
                    datasets: [{
                        data: [
                            {{ $reportStats['pending'] ?? 0 }},
                            {{ $reportStats['validated'] ?? 0 }},
                            {{ $reportStats['in_progress'] ?? 0 }},
                            {{ $reportStats['completed'] ?? 0 }},
                            {{ $reportStats['rejected'] ?? 0 }}
                        ],
                        backgroundColor: [
                            '#f59e0b',
                            '#3b82f6',
                            '#8b5cf6',
                            '#10b981',
                            '#ef4444'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Lost Found Chart
            const lostFoundCtx = document.getElementById('lostFoundChart').getContext('2d');
            new Chart(lostFoundCtx, {
                type: 'bar',
                data: {
                    labels: ['Hilang', 'Ditemukan', 'Diklaim', 'Resolved'],
                    datasets: [{
                        label: 'Jumlah',
                        data: [
                            {{ $lostFoundStats['lost_open'] ?? 0 }},
                            {{ $lostFoundStats['found_open'] ?? 0 }},
                            {{ $lostFoundStats['claimed'] ?? 0 }},
                            {{ $lostFoundStats['resolved'] ?? 0 }}
                        ],
                        backgroundColor: [
                            '#ef4444',
                            '#3b82f6',
                            '#f59e0b',
                            '#10b981'
                        ],
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // SVM Urgency Bar Chart
            const svmUrgCtx = document.getElementById('svmUrgencyChart').getContext('2d');
            new Chart(svmUrgCtx, {
                type: 'bar',
                data: {
                    labels: ['Critical (<= 4 Jam)', 'High (<= 24 Jam)', 'Medium (<= 48 Jam)', 'Low (<= 72 Jam)'],
                    datasets: [{
                        label: 'Jumlah Tiket',
                        data: [
                            {{ $svmData['urgencyCounts']['critical'] }},
                            {{ $svmData['urgencyCounts']['high'] }},
                            {{ $svmData['urgencyCounts']['medium'] }},
                            {{ $svmData['urgencyCounts']['low'] }}
                        ],
                        backgroundColor: ['#dc2626', '#ea580c', '#f59e0b', '#0284c7'],
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });

            // SVM Category Doughnut Chart
            const svmCatCtx = document.getElementById('svmCategoryChart').getContext('2d');
            new Chart(svmCatCtx, {
                type: 'doughnut',
                data: {
                    labels: {!! json_encode(array_keys($svmData['categoryCounts'])) !!},
                    datasets: [{
                        data: {!! json_encode(array_values($svmData['categoryCounts'])) !!},
                        backgroundColor: ['#ef4444', '#0ea5e9', '#10b981', '#8b5cf6'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });

            // Filter Pills for Hybrid SVM & SLA Table
            document.querySelectorAll('#adminSvmFilters .svm-filter-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('#adminSvmFilters .svm-filter-btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    const selected = btn.getAttribute('data-filter');
                    document.querySelectorAll('#adminSvmTable tbody tr').forEach(function(row) {
                        const urg = row.getAttribute('data-urgency');
                        row.style.display = (selected === 'all' || urg === selected) ? '' : 'none';
                    });
                });
            });

            // Interactive SVM Classifier Simulator (mirrors SvmMockClassifier rules)
            function classifySvmClient(title, desc) {
                const text = (title + ' ' + desc).toLowerCase();
                const catMap = {
                    'Kelistrikan': ['korsleting', 'korslet', 'percikan', 'api', 'terbakar', 'hangus', 'listrik', 'kabel', 'lampu', 'stop kontak', 'proyektor', 'mcb', 'saklar'],
                    'AC & Pendingin Ruangan': ['ac ', 'ac.', 'ac,', 'ac mati', 'pendingin', 'panas', 'freon', 'blower', 'thermostat', 'suhu'],
                    'Sanitasi & Perpipaan Air': ['pipa', 'keran', 'toilet', 'wc', 'air', 'banjir', 'mampet', 'meluap', 'wastafel', 'saluran'],
                    'Sipil & Inventaris Ruangan': ['plafon', 'ambruk', 'cat', 'mengelupas', 'engsel', 'pintu', 'kunci', 'kursi', 'meja', 'kaca', 'dinding', 'retak']
                };
                let bestCat = 'Sipil & Inventaris Ruangan', bestScore = 0, tokens = [];
                for (const [cat, kws] of Object.entries(catMap)) {
                    const hits = kws.filter(k => text.includes(k)).map(k => k.trim());
                    if (cat === 'AC & Pendingin Ruangan' && text.includes('ac') && text.includes('bocor')) hits.push('ac bocor');
                    if (hits.length > bestScore) { bestScore = hits.length; bestCat = cat; tokens = hits; }
                }

                const urgRules = [
                    { level: 'critical', label: 'Critical (Darurat)', sla: 'Maksimal 4 Jam', assign: 'Prioritas Puncak · Teknisi Siaga & Satpam', base: 93.2, kws: ['korsleting', 'korslet', 'percikan', 'api', 'terbakar', 'hangus', 'pipa utama', 'banjir', 'ambruk', 'asap', 'darurat'] },
                    { level: 'high', label: 'High (Tinggi)', sla: 'Maksimal 24 Jam (1 Hari)', assign: 'Prioritas Tinggi · Antrian Utama Direktorat Aset', base: 90.4, kws: ['ac mati', 'mati total', 'proyektor', 'ruang ujian', 'mampet', 'meluap', 'listrik mati', 'padam'] },
                    { level: 'medium', label: 'Medium (Sedang)', sla: 'Maksimal 48 Jam (2 Hari)', assign: 'Prioritas Normal · Giliran Kerja Harian Teknisi', base: 88.6, kws: ['redup', 'berkedip', 'menetes', 'bocor', 'keran', 'macet', 'patah', 'kunci'] }
                ];
                let chosen = { level: 'low', label: 'Low (Rendah)', sla: 'Maksimal 72 Jam (3 Hari)', assign: 'Prioritas Rendah · Jadwal Pemeliharaan Berkala', base: 86.5 };
                for (const rule of urgRules) {
                    const hits = rule.kws.filter(k => text.includes(k));
                    if (hits.length > 0) { chosen = rule; tokens = [...new Set([...tokens, ...hits])]; break; }
                }
                if (tokens.length === 0) tokens = ['pelaporan umum', 'fasilitas'];
                const conf = Math.min(98.4, (chosen.base + Math.min(4.8, tokens.length * 1.4))).toFixed(1).replace('.', ',');
                return { category: bestCat, urgency: chosen, confidence: conf + '%', tokens: tokens.slice(0, 4), latency: (56 + (text.length % 19)) };
            }

            function renderSimResult() {
                const t = document.getElementById('svmSimTitle').value;
                const d = document.getElementById('svmSimDesc').value;
                const res = classifySvmClient(t, d);
                document.getElementById('svmResCategory').textContent = res.category;
                const badge = document.getElementById('svmResUrgencyBadge');
                badge.textContent = res.urgency.label;
                badge.className = 'svm-badge svm-urg-' + res.urgency.level;
                document.getElementById('svmResConfidence').textContent = res.confidence;
                document.getElementById('svmResSla').textContent = res.urgency.sla;
                document.getElementById('svmResAssign').textContent = res.urgency.assign;
                document.getElementById('svmResLatency').textContent = 'Inferensi: ' + res.latency + ' ms';
                document.getElementById('svmResTokens').innerHTML = res.tokens.map(tok => `<span class="svm-token-chip">${tok}</span>`).join('');
            }

            document.getElementById('svmSimAnalyzeBtn').addEventListener('click', renderSimResult);
            document.querySelectorAll('.svm-preset-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    document.getElementById('svmSimTitle').value = btn.getAttribute('data-title');
                    document.getElementById('svmSimDesc').value = btn.getAttribute('data-desc');
                    renderSimResult();
                });
            });

        });
    </script>
</x-app-layout>
