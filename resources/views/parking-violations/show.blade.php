<x-app-layout>
    <x-slot name="header">Detail Pelanggaran Parkir ({{ $violation->ticket_code }})</x-slot>

    <div class="mb-4">
        <a id="btn-back-parking-violations" href="{{ route('parking-violations.index') }}" class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-red-600">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Pelanggaran Parkir
        </a>
    </div>

    <!-- Header Summary Card -->
    <div class="card mb-6">
        <div class="card-body">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="font-mono text-sm font-bold px-2.5 py-1 bg-gray-100 text-gray-900 rounded">{{ $violation->ticket_code }}</span>
                        <span class="badge status-{{ $violation->status }}">{{ $violation->status_label }}</span>
                        @include('parking-violations.partials.source-badge', ['violation' => $violation])
                    </div>
                    <h2 class="text-xl font-bold text-gray-900">{{ $violation->violation_type_label }} — {{ $violation->location }}</h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Dilaporkan pada {{ $violation->created_at->format('d M Y, H:i') }} WIB • {{ $violation->vehicle_type_label }}
                        @if($violation->license_plate)
                            • Plat: <span class="font-mono font-semibold text-gray-800">{{ $violation->license_plate }}</span>
                        @endif
                    </p>
                </div>

                @if(Auth::user()->isAdmin() || ($violation->user_id === Auth::id() && $violation->status === 'pending'))
                <form action="{{ route('parking-violations.destroy', $violation) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus tiket pelanggaran ini?')">
                    @csrf
                    @method('DELETE')
                    <button id="btn-delete-violation" type="submit" class="btn btn-sm btn-outline text-red-600 border-red-300 hover:bg-red-50">
                        Hapus Tiket
                    </button>
                </form>
                @endif
            </div>

            <!-- Visual Status Timeline Stepper -->
            @if($violation->status === 'rejected')
                <div class="mt-6 p-4 rounded-xl bg-red-50 border border-red-200">
                    <p class="text-sm font-semibold text-red-800">Laporan Ditolak (Rejected)</p>
                    <p class="text-xs text-red-700 mt-1">
                        {{ $violation->admin_note ?? 'Laporan dinyatakan tidak valid oleh Admin.' }}
                    </p>
                </div>
            @else
                @php
                    $steps = [
                        ['key' => 'pending', 'label' => 'Pending', 'time' => $violation->created_at],
                        ['key' => 'validated', 'label' => 'Validated', 'time' => $violation->validated_at],
                        ['key' => 'in_progress', 'label' => 'In Progress', 'time' => $violation->started_at],
                        ['key' => 'completed', 'label' => 'Completed', 'time' => $violation->completed_at],
                    ];
                    $order = ['pending' => 1, 'validated' => 2, 'in_progress' => 3, 'completed' => 4];
                    $currentRank = $order[$violation->status] ?? 1;
                @endphp
                <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach($steps as $idx => $step)
                        @php $done = $currentRank >= ($idx + 1); @endphp
                        <div class="p-3 rounded-lg border {{ $done ? 'bg-green-50 border-green-300' : 'bg-gray-50 border-gray-200' }}">
                            <div class="flex items-center space-x-2">
                                <span class="w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center {{ $done ? 'bg-green-600 text-white' : 'bg-gray-300 text-gray-700' }}">
                                    {{ $idx + 1 }}
                                </span>
                                <span class="text-sm font-semibold {{ $done ? 'text-green-900' : 'text-gray-500' }}">{{ $step['label'] }}</span>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-1.5">
                                {{ $step['time'] ? $step['time']->format('d M Y, H:i') : 'Menunggu...' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Evidence & Completion Photos + Description -->
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="text-base font-semibold text-gray-900">Bukti Visual Pelanggaran</h3>
                    @if($violation->source === 'ml_cctv')
                        <span class="text-xs font-medium text-purple-700 bg-purple-50 px-2.5 py-1 rounded-full">
                            YOLOv8 Bounding Box Overlay
                        </span>
                    @endif
                </div>
                <div class="card-body">
                    @if($violation->evidence_image_url)
                        <div class="relative rounded-xl overflow-hidden bg-gray-900 border border-gray-200">
                            <img src="{{ $violation->evidence_image_url }}" alt="Bukti Pelanggaran" class="w-full h-auto block">

                            {{-- Render YOLOv8 Bounding Box Overlay from ml_metadata --}}
                            @if($violation->source === 'ml_cctv' && !empty($violation->ml_metadata['bbox']))
                                @php
                                    $bbox = $violation->ml_metadata['bbox'];
                                    $label = $violation->ml_metadata['label'] ?? 'Illegal_Parking';
                                    $conf = $violation->ml_confidence ? number_format($violation->ml_confidence, 1) . '%' : '';
                                @endphp
                                <div class="absolute border-2 border-red-500 bg-red-500/10 pointer-events-none shadow-lg"
                                     style="left: {{ $bbox['x'] ?? 30 }}%; top: {{ $bbox['y'] ?? 40 }}%; width: {{ $bbox['w'] ?? 35 }}%; height: {{ $bbox['h'] ?? 35 }}%;">
                                    <div class="absolute -top-7 left-0 bg-red-600 text-white text-xs font-mono font-semibold px-2 py-0.5 rounded shadow whitespace-nowrap">
                                        {{ $label }} ({{ $conf }})
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-8 rounded-xl bg-teal-50 border border-teal-200 text-center">
                            <svg class="w-12 h-12 text-teal-600 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                            </svg>
                            <p class="text-sm font-semibold text-teal-900 mt-2">Deteksi Sensor Ultrasonik IoT (Tanpa Kamera)</p>
                            <p class="text-xs text-teal-700 mt-1">
                                Node {{ $violation->device_id ?? 'ESP32' }} mendeteksi halangan objek pada jarak {{ $violation->sensor_distance_cm ?? '-' }} cm.
                            </p>
                        </div>
                    @endif

                    <div class="mt-4">
                        <h4 class="text-sm font-semibold text-gray-800">Deskripsi Pelanggaran</h4>
                        <p class="text-sm text-gray-700 mt-1 leading-relaxed">{{ $violation->description }}</p>
                    </div>

                    @if($violation->admin_note && $violation->status !== 'rejected')
                        <div class="mt-4 p-3.5 rounded-lg bg-blue-50 border border-blue-200">
                            <p class="text-xs font-semibold text-blue-900">Catatan / Instruksi Admin:</p>
                            <p class="text-sm text-blue-800 mt-0.5">{{ $violation->admin_note }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Completion Proof Section --}}
            @if($violation->status === 'completed')
            <div class="card border border-green-200">
                <div class="card-header bg-green-50/70">
                    <h3 class="text-base font-semibold text-green-900">Bukti Penyelesaian & Tindakan Lapangan</h3>
                    <span class="badge badge-success">Completed</span>
                </div>
                <div class="card-body space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-gray-500">Tindakan Diambil</p>
                            <p class="text-sm font-semibold text-gray-900">{{ $violation->action_taken_label }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Petugas Penindak</p>
                            <p class="text-sm font-semibold text-gray-900">{{ $violation->handler?->name ?? 'Regu Satpam' }}</p>
                        </div>
                    </div>
                    @if($violation->completion_note)
                        <div>
                            <p class="text-xs text-gray-500">Catatan Lapangan Satpam</p>
                            <p class="text-sm text-gray-800 mt-0.5">{{ $violation->completion_note }}</p>
                        </div>
                    @endif
                    @if($violation->completion_image_url)
                        <div>
                            <p class="text-xs text-gray-500 mb-2">Foto Bukti Penertiban</p>
                            <img src="{{ $violation->completion_image_url }}" alt="Bukti Penyelesaian" class="max-h-72 rounded-xl border border-gray-200 object-cover">
                        </div>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- Right Col: Reporter Info, Telemetry & Role Action Panel -->
        <div class="space-y-6">
            <!-- Reporter Privacy Card -->
            <div class="card">
                <div class="card-header">
                    <h3 class="text-base font-semibold text-gray-900">Informasi Pelapor</h3>
                </div>
                <div class="card-body space-y-2 text-sm">
                    @if($violation->source === 'manual')
                        @if(Auth::user()->isAdmin())
                            @if($violation->is_anonymous)
                            <div class="p-3 rounded-lg bg-yellow-50 border border-yellow-200 mb-2">
                                <p class="text-xs font-semibold text-yellow-800">Akses Khusus Admin (Anti-Spam)</p>
                                <p class="text-[11px] text-yellow-700">Identitas ini disembunyikan dari publik & Satpam.</p>
                            </div>
                            @endif
                            <p><span class="text-gray-500">Nama:</span> <strong class="text-gray-900">{{ $violation->user?->name ?? '-' }}</strong></p>
                            <p><span class="text-gray-500">Email:</span> {{ $violation->user?->email ?? '-' }}</p>
                            @if($violation->user?->nim_nip)
                                <p><span class="text-gray-500">NIM/NIP:</span> {{ $violation->user->nim_nip }}</p>
                            @endif
                            <p><span class="text-gray-500">Mode Anonim:</span> {{ $violation->is_anonymous ? 'Aktif' : 'Nonaktif' }}</p>
                        @else
                            <p class="font-medium text-gray-900">{{ $violation->getDisplayReporterFor(Auth::user()) }}</p>
                            @if($violation->is_anonymous)
                                <p class="text-xs text-gray-500">Identitas pelapor dilindungi untuk menjaga keamanan civitas.</p>
                            @endif
                        @endif
                    @else
                        <p class="font-medium text-gray-900">{{ $violation->source_badge_label }}</p>
                        <p class="text-xs text-gray-500">Tiket dibuat otomatis oleh Sistem Cerdas Tel-U Control.</p>
                    @endif
                </div>
            </div>

            {{-- IoT / ML Telemetry Card --}}
            @if($violation->source !== 'manual')
            <div class="card border border-purple-100">
                <div class="card-header">
                    <h3 class="text-base font-semibold text-gray-900">Telemetri Sistem Cerdas</h3>
                </div>
                <div class="card-body space-y-2 text-sm">
                    @if($violation->cctv)
                        <p><span class="text-gray-500">CCTV Terkait:</span> <strong>{{ $violation->cctv->name }}</strong></p>
                    @endif
                    @if(!is_null($violation->ml_confidence))
                        <p><span class="text-gray-500">Confidence Score:</span> <strong class="text-purple-700">{{ number_format($violation->ml_confidence, 1) }}%</strong></p>
                    @endif
                    @if($violation->device_id)
                        <p><span class="text-gray-500">Device ID:</span> <span class="font-mono text-xs bg-gray-100 px-1.5 py-0.5 rounded">{{ $violation->device_id }}</span></p>
                    @endif
                    @if(!is_null($violation->sensor_distance_cm))
                        <p><span class="text-gray-500">Jarak Sensor:</span> <strong>{{ $violation->sensor_distance_cm }} cm</strong></p>
                    @endif
                    @if(!empty($violation->ml_metadata['model']))
                        <p><span class="text-gray-500">Model AI:</span> {{ $violation->ml_metadata['model'] }}</p>
                    @endif
                    @if(!empty($violation->ml_metadata['camera_zone']))
                        <p><span class="text-gray-500">Zona Kamera:</span> {{ $violation->ml_metadata['camera_zone'] }}</p>
                    @endif
                </div>
            </div>
            @endif

            {{-- Contextual Action Panel --}}
            @if(Auth::user()->isAdmin() && $violation->status === 'pending')
            <div class="card border-2 border-red-200">
                <div class="card-header bg-red-50">
                    <h3 class="text-base font-semibold text-red-900">Verifikasi Admin</h3>
                </div>
                <div class="card-body space-y-4">
                    <form id="form-validate-violation" action="{{ route('parking-violations.validate', $violation) }}" method="POST" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="admin_note" class="form-label">Catatan / Instruksi ke Satpam (atau Alasan Penolakan)</label>
                            <textarea id="admin_note" name="admin_note" rows="3" class="form-textarea" placeholder="Tulis instruksi lokasi atau alasan penolakan...">{{ old('admin_note') }}</textarea>
                            @error('admin_note')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex space-x-2">
                            <button id="btn-validate-violation" type="submit" name="decision" value="validated" class="btn btn-success flex-1">
                                Validasi & Teruskan
                            </button>
                            <button id="btn-reject-violation" type="submit" name="decision" value="rejected" class="btn btn-danger flex-1">
                                Tolak
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            @if(Auth::user()->isSatpam() && $violation->status === 'validated')
            <div class="card border-2 border-blue-200">
                <div class="card-header bg-blue-50">
                    <h3 class="text-base font-semibold text-blue-900">Penugasan Regu Satpam</h3>
                </div>
                <div class="card-body">
                    <p class="text-xs text-gray-600 mb-4">
                        Tiket ini terbuka untuk regu Satpam yang paling dekat dengan lokasi. Klik tombol di bawah untuk mengambil dan menangani laporan.
                    </p>
                    <form id="form-take-violation" action="{{ route('parking-violations.take', $violation) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button id="btn-take-violation" type="submit" class="btn btn-primary w-full">
                            Proses / Tangani Sekarang
                        </button>
                    </form>
                </div>
            </div>
            @endif

            @if(Auth::user()->isSatpam() && $violation->status === 'in_progress')
            <div class="card border-2 border-purple-200">
                <div class="card-header bg-purple-50">
                    <h3 class="text-base font-semibold text-purple-900">Eksekusi Penertiban Lapangan</h3>
                </div>
                <div class="card-body">
                    @if($violation->handled_by === Auth::id())
                        <form id="form-complete-violation" action="{{ route('parking-violations.complete', $violation) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="action_taken" class="form-label">Tindakan Lapangan <span class="text-red-500">*</span></label>
                                <select id="action_taken" name="action_taken" class="form-select" required>
                                    <option value="tegur">Teguran & Edukasi Pemilik</option>
                                    <option value="pindah">Pemindahan Kendaraan</option>
                                    <option value="gembok">Penggembokan (Kunci Ganda)</option>
                                    <option value="catat_ktm">Pencatatan KTM Pelanggar</option>
                                    <option value="gembok_dan_ktm">Penggembokan & Pencatatan KTM</option>
                                </select>
                            </div>
                            <div>
                                <label for="completion_image" class="form-label">Foto Bukti Selesai <span class="text-red-500">*</span></label>
                                <input id="completion_image" type="file" name="completion_image" accept="image/*" class="form-input text-sm" required>
                                @error('completion_image')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="completion_note" class="form-label">Catatan Lapangan (Opsional)</label>
                                <textarea id="completion_note" name="completion_note" rows="2" class="form-textarea" placeholder="Contoh: Kendaraan dipindahkan ke area parkir resmi..."></textarea>
                            </div>
                            <button id="btn-complete-violation" type="submit" class="btn btn-success w-full">
                                Selesaikan Penindakan
                            </button>
                        </form>
                    @else
                        <p class="text-sm text-gray-600">
                            Tugas ini sedang ditangani oleh <strong>{{ $violation->handler?->name ?? 'petugas lain' }}</strong>.
                        </p>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
