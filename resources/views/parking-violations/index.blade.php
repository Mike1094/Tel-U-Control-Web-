<x-app-layout>
    <x-slot name="header">Pelanggaran Parkir</x-slot>

    <!-- Header Bar -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-gray-600 text-sm">
                Koordinasi dan pemantauan tindak lanjut pelanggaran parkir kampus berbasis IoT & Machine Learning.
            </p>
        </div>
        @if(in_array(Auth::user()->role, ['civitas', 'admin', 'satpam']))
            <a id="btn-create-parking-violation" href="{{ route('parking-violations.create') }}" class="btn btn-primary">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                + Laporkan Pelanggaran
            </a>
        @endif
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Total Tiket</p>
        </div>
        <div class="stat-card text-center border-l-4 border-l-yellow-500">
            <p class="text-2xl font-bold text-yellow-600">{{ $stats['pending'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Pending</p>
        </div>
        <div class="stat-card text-center border-l-4 border-l-blue-500">
            <p class="text-2xl font-bold text-blue-600">{{ $stats['validated'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Validated (Siap Tindak)</p>
        </div>
        <div class="stat-card text-center border-l-4 border-l-purple-500">
            <p class="text-2xl font-bold text-purple-600">{{ $stats['in_progress'] }}</p>
            <p class="text-xs text-gray-500 mt-1">In Progress</p>
        </div>
        <div class="stat-card text-center border-l-4 border-l-green-500">
            <p class="text-2xl font-bold text-green-600">{{ $stats['completed'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Completed</p>
        </div>
    </div>

    {{-- Predictive Analytics Dummy Widget (Admin & Satpam ONLY) --}}
    @if($analytics && in_array(Auth::user()->role, ['admin', 'satpam']))
    <div class="card mb-6 border border-indigo-100">
        <div class="card-header bg-gradient-to-r from-slate-900 to-red-900 text-white">
            <div>
                <h3 class="text-base font-semibold flex items-center">
                    <svg class="w-5 h-5 mr-2 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    Prediksi Titik & Jam Rawan Parkir Liar (Predictive Analytics)
                </h3>
                <p class="text-xs text-white/75 mt-0.5">Model: Random Forest / Time-Series (Simulasi data dummy)</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-white/15 text-white">
                Hari Tersibuk: {{ $analytics['busiest_days'] }}
            </span>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Peak Alert & Hotspots -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start space-x-3">
                        <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Rekomendasi Patroli Utama</p>
                            <p class="text-sm font-bold text-gray-900 mt-0.5">
                                Prediksi Jam Rawan Parkir Liar: {{ $analytics['peak_window'] }} di {{ $analytics['peak_location'] }}
                            </p>
                            <p class="text-xs text-gray-600 mt-1">
                                Disarankan penyiagaan regu Satpam pada jam pergantian kelas untuk mencegah kemacetan internal.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @forelse($analytics['hotspots'] as $spot)
                            @php
                                $riskClasses = match($spot['risk']) {
                                    'Tinggi' => 'bg-red-100 text-red-800 border-red-200',
                                    'Sedang' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                    default => 'bg-blue-100 text-blue-800 border-blue-200',
                                };
                            @endphp
                            <div class="p-3.5 rounded-lg border border-gray-200 bg-gray-50">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full border {{ $riskClasses }}">
                                        Risiko {{ $spot['risk'] }}
                                    </span>
                                    <span class="text-xs font-bold text-gray-700">{{ $spot['percentage'] }}%</span>
                                </div>
                                <p class="text-sm font-semibold text-gray-900 leading-snug">{{ $spot['location'] }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ $spot['count'] }} kejadian tercatat</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 col-span-3">Belum cukup data historis untuk memetakan hotspot.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Hourly Chart -->
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <p class="text-xs font-semibold text-gray-700 mb-2">Distribusi Pelanggaran per Jam</p>
                    <div class="relative h-40">
                        <canvas id="parkingPredictionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Admin-Only IoT & ML Simulation Panel --}}
    @if(Auth::user()->role === 'admin')
    <div x-data="{ simOpen: false, simMode: 'ml_cctv' }" class="card mb-6 border border-purple-200">
        <div class="card-header bg-purple-50/70">
            <div>
                <h3 class="text-base font-semibold text-purple-950 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    Panel Simulasi Deteksi IoT & Machine Learning (Demo Mode)
                </h3>
                <p class="text-xs text-purple-700 mt-0.5">Uji trigger tiket pelanggaran otomatis dari kamera YOLOv8 atau node sensor ESP32 tanpa perangkat keras fisik.</p>
            </div>
            <button id="btn-toggle-simulator" type="button" @click="simOpen = !simOpen" class="btn btn-sm bg-purple-600 text-white hover:bg-purple-700">
                <span x-text="simOpen ? 'Tutup Panel' : 'Buka Simulator'"></span>
            </button>
        </div>

        <div x-show="simOpen" x-cloak class="card-body">
            <!-- Mode Selector -->
            <div class="flex space-x-2 mb-5 border-b border-gray-200 pb-3">
                <button id="btn-sim-mode-ml" type="button" @click="simMode = 'ml_cctv'"
                        :class="simMode === 'ml_cctv' ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                    AI Detection - YOLOv8 (CCTV)
                </button>
                <button id="btn-sim-mode-iot" type="button" @click="simMode = 'iot'"
                        :class="simMode === 'iot' ? 'bg-teal-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                    IoT Sensor Node (ESP32 Ultrasonic)
                </button>
            </div>

            <!-- YOLOv8 Simulation Form -->
            <form id="form-simulate-ml" x-show="simMode === 'ml_cctv'" action="{{ route('parking-violations.simulate') }}" method="POST">
                @csrf
                <input type="hidden" name="mode" value="ml_cctv">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    @foreach($simulationPresets as $key => $preset)
                    <label class="relative border rounded-xl p-3 cursor-pointer hover:border-purple-400 transition-all bg-white">
                        <input id="sim_preset_{{ $key }}" type="radio" name="preset" value="{{ $key }}" class="sr-only peer" {{ $loop->first ? 'checked' : '' }}>
                        <div class="peer-checked:ring-2 peer-checked:ring-purple-600 rounded-lg p-1">
                            <div class="relative aspect-video bg-gray-900 rounded-lg overflow-hidden mb-2">
                                <img src="{{ asset($preset['evidence_image']) }}" alt="{{ $preset['title'] }}" class="w-full h-full object-cover">
                                @php $bbox = $preset['ml_metadata']['bbox']; @endphp
                                <div class="absolute border-2 border-red-500 bg-red-500/10 pointer-events-none"
                                     style="left: {{ $bbox['x'] }}%; top: {{ $bbox['y'] }}%; width: {{ $bbox['w'] }}%; height: {{ $bbox['h'] }}%;">
                                    <span class="absolute -top-5 left-0 bg-red-600 text-white text-[10px] font-mono px-1.5 py-0.5 rounded whitespace-nowrap">
                                        {{ $preset['ml_metadata']['label'] }} ({{ $preset['ml_confidence'] }}%)
                                    </span>
                                </div>
                            </div>
                            <p class="text-sm font-semibold text-gray-900">{{ $preset['title'] }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $preset['location'] }} • Confidence {{ $preset['ml_confidence'] }}%</p>
                        </div>
                    </label>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="sim_ml_cctv_id" class="form-label">Kamera CCTV Sumber (Opsional)</label>
                        <select id="sim_ml_cctv_id" name="cctv_id" class="form-select">
                            <option value="">-- Gunakan CCTV Terkait Otomatis --</option>
                            @foreach($cctvs as $cctv)
                                <option value="{{ $cctv->id }}">{{ $cctv->name }} ({{ $cctv->location }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sim_ml_location" class="form-label">Override Lokasi (Opsional)</label>
                        <input id="sim_ml_location" type="text" name="location" class="form-input" placeholder="Kosongkan untuk menggunakan lokasi skenario">
                    </div>
                </div>

                <button id="btn-submit-sim-ml" type="submit" class="btn bg-purple-600 text-white hover:bg-purple-700">
                    Jalankan Simulasi Deteksi YOLOv8
                </button>
            </form>

            <!-- IoT ESP32 Simulation Form -->
            <form id="form-simulate-iot" x-show="simMode === 'iot'" action="{{ route('parking-violations.simulate') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="iot">

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="sim_iot_device_id" class="form-label">Device ID ESP32 <span class="text-red-500">*</span></label>
                        <input id="sim_iot_device_id" type="text" name="device_id" value="ESP32-NODE-GKU-01" class="form-input" required>
                    </div>
                    <div>
                        <label for="sim_iot_distance" class="form-label">Jarak Sensor (cm) <span class="text-red-500">*</span></label>
                        <input id="sim_iot_distance" type="number" step="0.1" name="sensor_distance_cm" value="22.5" class="form-input" required>
                    </div>
                    <div>
                        <label for="sim_iot_location" class="form-label">Lokasi Node <span class="text-red-500">*</span></label>
                        <input id="sim_iot_location" type="text" name="location" value="Area Depan Gedung Kuliah" class="form-input" required>
                    </div>
                    <div>
                        <label for="sim_iot_confidence" class="form-label">Confidence (%) <span class="text-red-500">*</span></label>
                        <input id="sim_iot_confidence" type="number" step="0.1" min="50" max="100" name="confidence" value="92.5" class="form-input" required>
                    </div>
                </div>

                <div>
                    <label for="sim_iot_cctv_id" class="form-label">CCTV Terdekat (Opsional)</label>
                    <select id="sim_iot_cctv_id" name="cctv_id" class="form-select max-w-md">
                        <option value="">-- Tidak ada --</option>
                        @foreach($cctvs as $cctv)
                            <option value="{{ $cctv->id }}">{{ $cctv->name }} ({{ $cctv->location }})</option>
                        @endforeach
                    </select>
                </div>

                <button id="btn-submit-sim-iot" type="submit" class="btn bg-teal-600 text-white hover:bg-teal-700">
                    Kirim Simulasi Payload Sensor IoT
                </button>
            </form>
        </div>
    </div>
    @endif

    <!-- Tabs & Filters -->
    <div class="card">
        <div class="card-header flex-col md:flex-row md:items-center gap-4">
            <!-- Role Tabs -->
            <div class="flex flex-wrap gap-2">
                @if(Auth::user()->role === 'admin')
                    <a id="tab-pending" href="{{ route('parking-violations.index', ['tab' => 'pending']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'pending' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Antrean Verifikasi ({{ $stats['pending'] }})
                    </a>
                    <a id="tab-auto" href="{{ route('parking-violations.index', ['tab' => 'auto']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'auto' ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Deteksi IoT & ML ({{ $stats['auto_detected'] }})
                    </a>
                    <a id="tab-all" href="{{ route('parking-violations.index', ['tab' => 'all']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'all' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Semua Laporan ({{ $stats['total'] }})
                    </a>
                @elseif(Auth::user()->role === 'satpam')
                    <a id="tab-ready" href="{{ route('parking-violations.index', ['tab' => 'ready']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'ready' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Tugas Siap Ditangani ({{ $stats['validated'] }})
                    </a>
                    <a id="tab-mine" href="{{ route('parking-violations.index', ['tab' => 'mine']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'mine' ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Sedang Saya Tangani
                    </a>
                    <a id="tab-completed" href="{{ route('parking-violations.index', ['tab' => 'completed']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'completed' ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Riwayat Selesai ({{ $stats['completed'] }})
                    </a>
                @else
                    <a id="tab-active" href="{{ route('parking-violations.index', ['tab' => 'active']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'active' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Pelanggaran Aktif Kampus
                    </a>
                    <a id="tab-mine" href="{{ route('parking-violations.index', ['tab' => 'mine']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-sm font-medium {{ $tab === 'mine' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Laporan Saya
                    </a>
                @endif
            </div>

            <!-- Filter Form -->
            <form method="GET" action="{{ route('parking-violations.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <select id="filter_source" name="source" onchange="this.form.submit()" class="form-select text-xs py-1.5 w-auto">
                    <option value="">Semua Sumber</option>
                    <option value="manual" {{ $sourceFilter === 'manual' ? 'selected' : '' }}>Laporan Civitas</option>
                    <option value="ml_cctv" {{ $sourceFilter === 'ml_cctv' ? 'selected' : '' }}>AI Detection - YOLOv8</option>
                    <option value="iot" {{ $sourceFilter === 'iot' ? 'selected' : '' }}>IoT Sensor Node</option>
                </select>
                <select id="filter_status" name="status" onchange="this.form.submit()" class="form-select text-xs py-1.5 w-auto">
                    <option value="">Semua Status</option>
                    @if(Auth::user()->role !== 'satpam')
                        <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                    @endif
                    <option value="validated" {{ $statusFilter === 'validated' ? 'selected' : '' }}>Validated</option>
                    <option value="in_progress" {{ $statusFilter === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="completed" {{ $statusFilter === 'completed' ? 'selected' : '' }}>Completed</option>
                    @if(Auth::user()->role !== 'satpam')
                        <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    @endif
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            @if($violations->isEmpty())
                <div class="empty-state py-12">
                    <svg class="empty-state-icon mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="empty-state-title">Tidak ada data pelanggaran parkir</p>
                    <p class="empty-state-description">Belum ada tiket pada filter atau tab ini.</p>
                </div>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tiket & Waktu</th>
                            <th>Bukti</th>
                            <th>Lokasi & Jenis</th>
                            <th>Sumber Deteksi</th>
                            <th>Pelapor</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($violations as $violation)
                        <tr>
                            <td>
                                <div class="font-mono font-semibold text-gray-900">{{ $violation->ticket_code }}</div>
                                <div class="text-xs text-gray-500">{{ $violation->created_at->format('d M Y, H:i') }} WIB</div>
                            </td>
                            <td>
                                @if($violation->evidence_image_url)
                                    <a href="{{ route('parking-violations.show', $violation) }}" class="block relative w-16 h-11 rounded-lg overflow-hidden border border-gray-200 bg-gray-900">
                                        <img src="{{ $violation->evidence_image_url }}" alt="Bukti" class="w-full h-full object-cover">
                                        @if($violation->source === 'ml_cctv')
                                            <span class="absolute bottom-0 inset-x-0 bg-purple-700/85 text-white text-[9px] text-center font-semibold">YOLO</span>
                                        @endif
                                    </a>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded bg-teal-50 text-teal-700 text-xs">Sensor Only</span>
                                @endif
                            </td>
                            <td class="whitespace-normal max-w-xs">
                                <div class="font-medium text-gray-900">{{ $violation->location }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $violation->violation_type_label }} • {{ $violation->vehicle_type_label }}
                                    @if($violation->license_plate)
                                        • <span class="font-mono font-semibold text-gray-700">{{ $violation->license_plate }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-normal">
                                @include('parking-violations.partials.source-badge', ['violation' => $violation])
                                @if($violation->cctv)
                                    <div class="text-[11px] text-gray-500 mt-1">{{ $violation->cctv->name }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="text-xs font-medium text-gray-700">
                                    {{ $violation->getDisplayReporterFor(Auth::user()) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge status-{{ $violation->status }}">
                                    {{ $violation->status_label }}
                                </span>
                                @if($violation->handler)
                                    <div class="text-[11px] text-gray-500 mt-1">Petugas: {{ $violation->handler->name }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center space-x-2">
                                    <a id="btn-detail-{{ $violation->ticket_code }}" href="{{ route('parking-violations.show', $violation) }}" class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                    @if(Auth::user()->role === 'satpam' && $violation->status === 'validated')
                                        <form action="{{ route('parking-violations.take', $violation) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button id="btn-take-{{ $violation->ticket_code }}" type="submit" class="btn btn-sm btn-primary">Proses</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @if($analytics && in_array(Auth::user()->role, ['admin', 'satpam']))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('parkingPredictionChart');
            if (!ctx) return;
            new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: @json($analytics['hourly_labels']),
                    datasets: [{
                        label: 'Kejadian',
                        data: @json($analytics['hourly_counts']),
                        backgroundColor: '#dc2626',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, font: { size: 10 } }
                        },
                        x: {
                            ticks: { font: { size: 10 } }
                        }
                    }
                }
            });
        });
    </script>
    @endif
</x-app-layout>
