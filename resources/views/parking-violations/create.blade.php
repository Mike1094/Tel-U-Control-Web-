<x-app-layout>
    <x-slot name="header">Laporkan Pelanggaran Parkir</x-slot>

    <div class="max-w-2xl mx-auto">
        @if(Auth::user()->role === 'civitas')
        <!-- Privacy Guarantee Banner -->
        <div class="mb-6 p-4 rounded-xl bg-blue-50 border border-blue-200 flex items-start space-x-3">
            <svg class="w-6 h-6 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <div>
                <h4 class="text-sm font-semibold text-blue-900">Perlindungan Privasi & Pelaporan Anonim</h4>
                <p class="text-xs text-blue-800 mt-1">
                    Identitas Anda dirahasiakan demi keamanan. Nama pelapor hanya dapat dilihat oleh <strong>Admin</strong> untuk verifikasi anti-spam dan <strong>tidak ditampilkan</strong> kepada publik maupun Satpam.
                </p>
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h3 class="text-lg font-semibold text-gray-900">Form Laporan Pelanggaran Parkir</h3>
            </div>
            <div class="card-body">
                <form id="form-create-parking-violation" action="{{ route('parking-violations.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="form-group">
                        <label for="location" class="form-label">Lokasi Kejadian <span class="text-red-500">*</span></label>
                        <input id="location" type="text" name="location" class="form-input @error('location') border-red-500 @enderror"
                               value="{{ old('location') }}" placeholder="Contoh: Area Depan Gedung Kuliah / Parkiran FIT" required>
                        @error('location')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-group">
                            <label for="violation_type" class="form-label">Jenis Pelanggaran <span class="text-red-500">*</span></label>
                            <select id="violation_type" name="violation_type" class="form-select @error('violation_type') border-red-500 @enderror" required>
                                <option value="parkir_melintang" {{ old('violation_type') === 'parkir_melintang' ? 'selected' : '' }}>Parkir Melintang</option>
                                <option value="zona_larangan" {{ old('violation_type') === 'zona_larangan' ? 'selected' : '' }}>Parkir di Zona Larangan</option>
                                <option value="menghalangi_jalur" {{ old('violation_type') === 'menghalangi_jalur' ? 'selected' : '' }}>Menghalangi Jalur Kendaraan</option>
                                <option value="parkir_ganda" {{ old('violation_type') === 'parkir_ganda' ? 'selected' : '' }}>Parkir Ganda (Double Parking)</option>
                                <option value="lainnya" {{ old('violation_type') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                            @error('violation_type')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="vehicle_type" class="form-label">Jenis Kendaraan <span class="text-red-500">*</span></label>
                            <select id="vehicle_type" name="vehicle_type" class="form-select @error('vehicle_type') border-red-500 @enderror" required>
                                <option value="motor" {{ old('vehicle_type', 'motor') === 'motor' ? 'selected' : '' }}>Sepeda Motor</option>
                                <option value="mobil" {{ old('vehicle_type') === 'mobil' ? 'selected' : '' }}>Mobil</option>
                                <option value="lainnya" {{ old('vehicle_type') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                            @error('vehicle_type')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-group">
                            <label for="license_plate" class="form-label">Plat Nomor Kendaraan (Opsional)</label>
                            <input id="license_plate" type="text" name="license_plate" class="form-input @error('license_plate') border-red-500 @enderror"
                                   value="{{ old('license_plate') }}" placeholder="Contoh: D 1234 XYZ">
                            @error('license_plate')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="cctv_id" class="form-label">CCTV Sekitar (Opsional)</label>
                            <select id="cctv_id" name="cctv_id" class="form-select">
                                <option value="">-- Pilih titik CCTV terdekat --</option>
                                @foreach($cctvs as $cctv)
                                    <option value="{{ $cctv->id }}" {{ old('cctv_id') == $cctv->id ? 'selected' : '' }}>
                                        {{ $cctv->name }} ({{ $cctv->location }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description" class="form-label">Deskripsi Singkat <span class="text-red-500">*</span></label>
                        <textarea id="description" name="description" rows="3" class="form-textarea @error('description') border-red-500 @enderror"
                                  placeholder="Jelaskan posisi kendaraan dan dampak hambatan..." required>{{ old('description') }}</textarea>
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Foto Bukti Pelanggaran <span class="text-red-500">* (Wajib)</span></label>
                        <div x-data="{ previewUrl: null }" class="mt-1">
                            <label for="evidence_image" class="flex flex-col items-center justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer hover:border-red-400 transition-colors bg-gray-50/50">
                                <template x-if="!previewUrl">
                                    <div class="space-y-1 text-center">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <p class="text-sm text-gray-600"><span class="font-medium text-red-600">Pilih foto bukti</span> dari perangkat Anda</p>
                                        <p class="text-xs text-gray-500">PNG, JPG, GIF maksimal 2MB</p>
                                    </div>
                                </template>
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Preview" class="max-h-56 rounded-lg object-contain">
                                </template>
                                <input id="evidence_image" name="evidence_image" type="file" class="sr-only" accept="image/*" required
                                       @change="if ($event.target.files[0]) { previewUrl = URL.createObjectURL($event.target.files[0]); }">
                            </label>
                        </div>
                        @error('evidence_image')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    @if(Auth::user()->role === 'civitas')
                    <!-- Anonymous Toggle (Default Active) -->
                    <div class="p-3.5 rounded-lg bg-gray-50 border border-gray-200 mb-6">
                        <label for="is_anonymous" class="flex items-center space-x-3 cursor-pointer">
                            <input type="hidden" name="is_anonymous" value="0">
                            <input id="is_anonymous" type="checkbox" name="is_anonymous" value="1" checked
                                   class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                            <div>
                                <span class="text-sm font-medium text-gray-900">Laporkan Secara Anonim (Direkomendasikan)</span>
                                <p class="text-xs text-gray-500">Identitas Anda ditampilkan sebagai "Civitas (Anonim)" di daftar publik dan penugasan Satpam.</p>
                            </div>
                        </label>
                    </div>
                    @endif

                    <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                        <a id="btn-cancel-parking-violation" href="{{ route('parking-violations.index') }}" class="btn btn-outline">Batal</a>
                        <button id="btn-submit-parking-violation" type="submit" class="btn btn-primary">
                            Kirim Laporan Pelanggaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
