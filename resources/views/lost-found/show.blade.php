<x-app-layout>
    <x-slot name="header">Detail Barang Hilang &amp; Temuan</x-slot>

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <a href="{{ route('lost-found.index') }}" class="btn btn-outline">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Barang
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if($lostFoundItem->jenis == 'hilang' && $lostFoundItem->status == 'open' && Auth::id() != $lostFoundItem->user_id)
                <a href="{{ route('lost-found.create') }}?jenis=ditemukan&linked_lost_id={{ $lostFoundItem->id }}" class="btn btn-success">
                    Saya Menemukan Barang Ini
                </a>
            @endif

            @if((in_array(Auth::user()->role, ['admin', 'satpam']) || Auth::id() == $lostFoundItem->user_id) && $lostFoundItem->status != 'resolved')
                <form action="{{ route('lost-found.update', $lostFoundItem) }}" method="POST" class="inline">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn btn-primary">
                        Konfirmasi Selesai (Resolved)
                    </button>
                </form>
            @endif

            @if(Auth::id() == $lostFoundItem->user_id || Auth::user()->role == 'admin')
                <form action="{{ route('lost-found.destroy', $lostFoundItem) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus laporan barang ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline text-red-600 hover:bg-red-50">
                        Hapus Laporan
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Detail Utama Barang -->
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="aspect-video bg-gray-100 relative">
                    @if($lostFoundItem->foto)
                        <a href="{{ Storage::url($lostFoundItem->foto) }}" target="_blank" rel="noopener noreferrer" class="block w-full h-full">
                            <img src="{{ Storage::url($lostFoundItem->foto) }}" alt="{{ $lostFoundItem->nama_barang }}" class="w-full h-full object-cover">
                        </a>
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center {{ $lostFoundItem->jenis == 'hilang' ? 'bg-red-50' : 'bg-blue-50' }}">
                            <svg class="w-20 h-20 {{ $lostFoundItem->jenis == 'hilang' ? 'text-red-300' : 'text-blue-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            <p class="text-sm text-gray-500 mt-2">Tidak ada foto terlampir</p>
                        </div>
                    @endif
                    <div class="absolute top-4 left-4 flex gap-2">
                        <span class="badge {{ $lostFoundItem->jenis == 'hilang' ? 'badge-danger' : 'badge-info' }} text-sm">
                            {{ $lostFoundItem->jenis == 'hilang' ? 'BARANG HILANG' : 'BARANG TEMUAN' }}
                        </span>
                        <span class="badge status-{{ $lostFoundItem->status }} text-sm">
                            {{ ucfirst($lostFoundItem->status) }}
                        </span>
                    </div>
                </div>

                <div class="card-body space-y-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">{{ $lostFoundItem->nama_barang }}</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Dilaporkan oleh <span class="font-medium text-gray-800">{{ $lostFoundItem->user->name }}</span>
                            ({{ $lostFoundItem->user->display_role }})
                            &bull; {{ $lostFoundItem->created_at->format('d M Y, H:i') }} WIB
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Lokasi Kejadian / Temuan</p>
                            <p class="text-gray-800 font-medium mt-1">{{ $lostFoundItem->lokasi_ditemukan ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Kontak Pelapor</p>
                            <p class="text-gray-800 font-medium mt-1">{{ $lostFoundItem->user->phone ?? $lostFoundItem->user->email }}</p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Deskripsi &amp; Ciri Barang</p>
                        <p class="text-gray-700 leading-relaxed whitespace-pre-line">{{ $lostFoundItem->deskripsi }}</p>
                    </div>

                    @if($lostFoundItem->linkedLostItem)
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <p class="text-xs font-semibold text-blue-700 uppercase">Ditautkan ke Laporan Kehilangan</p>
                            <a href="{{ route('lost-found.show', $lostFoundItem->linkedLostItem) }}" class="text-sm font-semibold text-blue-900 hover:underline mt-1 inline-block">
                                {{ $lostFoundItem->linkedLostItem->nama_barang }} ({{ $lostFoundItem->linkedLostItem->user->name }})
                            </a>
                        </div>
                    @endif

                    @if(isset($linkedFoundItems) && $linkedFoundItems->isNotEmpty())
                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg space-y-2">
                            <p class="text-xs font-semibold text-green-700 uppercase">Laporan Barang Temuan Terkait</p>
                            @foreach($linkedFoundItems as $found)
                                <div>
                                    <a href="{{ route('lost-found.show', $found) }}" class="text-sm font-semibold text-green-900 hover:underline">
                                        {{ $found->nama_barang }} - ditemukan oleh {{ $found->user->name }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @include('lost-found.partials.ml-recommendations')

            @if($canViewClaims)
                <!-- Riwayat Pengajuan Klaim (Privat: hanya Pelapor, Admin, dan Satpam) -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="text-lg font-semibold text-gray-900">
                            Riwayat Pengajuan Klaim ({{ $lostFoundItem->claims->count() }})
                        </h3>
                        <span class="badge badge-secondary text-xs">Privat: Pelapor, Admin &amp; Satpam</span>
                    </div>
                    <div class="card-body">
                        @if($lostFoundItem->claims->isEmpty())
                            <p class="text-sm text-gray-500 text-center py-6">Belum ada pengajuan klaim untuk barang ini.</p>
                        @else
                            <div class="space-y-4">
                                @foreach($lostFoundItem->claims as $claim)
                                    <div class="border border-gray-200 rounded-xl p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p class="font-semibold text-gray-900">{{ $claim->user->name }}
                                                    <span class="text-xs font-normal text-gray-500">({{ $claim->user->display_role }})</span>
                                                </p>
                                                <p class="text-xs text-gray-500">
                                                    Kontak: {{ $claim->kontak_pengklaim }} &bull; {{ $claim->created_at->format('d M Y, H:i') }}
                                                </p>
                                            </div>
                                            @if($claim->status === 'pending')
                                                <span class="badge badge-warning">Menunggu Verifikasi</span>
                                            @elseif($claim->status === 'approved')
                                                <span class="badge badge-success">Klaim Disetujui</span>
                                            @else
                                                <span class="badge badge-danger">Klaim Ditolak</span>
                                            @endif
                                        </div>

                                        <p class="text-sm text-gray-700 bg-gray-50 p-3 rounded-lg whitespace-pre-line">{{ $claim->keterangan_klaim }}</p>

                                        @if($claim->foto_bukti)
                                            <div>
                                                <p class="text-xs font-medium text-gray-500 mb-1">Foto Bukti Pendukung:</p>
                                                <a href="{{ Storage::url($claim->foto_bukti) }}" target="_blank" rel="noopener noreferrer" class="inline-block">
                                                    <img src="{{ Storage::url($claim->foto_bukti) }}" alt="Bukti klaim" class="h-28 rounded-lg border border-gray-200 object-cover">
                                                </a>
                                            </div>
                                        @endif

                                        @if($claim->verified_at)
                                            <div class="text-xs text-gray-600 border-t border-gray-100 pt-2">
                                                Diverifikasi oleh <span class="font-medium">{{ $claim->verifier?->name ?? '-' }}</span>
                                                pada {{ $claim->verified_at->format('d M Y, H:i') }}
                                                @if($claim->catatan_verifikasi)
                                                    &mdash; Catatan: <span class="italic">{{ $claim->catatan_verifikasi }}</span>
                                                @endif
                                            </div>
                                        @endif

                                        @if($claim->status === 'pending')
                                            <div class="pt-3 border-t border-gray-100 space-y-2">
                                                <form action="{{ route('lost-found.claims.verify', $claim) }}" method="POST" class="space-y-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="text" name="catatan_verifikasi" class="form-input text-sm" placeholder="Catatan verifikasi (opsional, mis. ciri cocok / bukti belum sesuai)">
                                                    <div class="flex gap-2">
                                                        <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">
                                                            Setujui Klaim
                                                        </button>
                                                        <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">
                                                            Tolak Klaim
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-body">
                        <p class="text-sm text-gray-600">
                            Daftar pengajuan klaim bersifat <strong>privat</strong> dan hanya dapat dilihat oleh pelapor barang, Admin, dan Satpam.
                        </p>
                    </div>
                </div>
            @endif
        </div>

        <!-- Panel Ajukan Klaim -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="text-lg font-semibold text-gray-900">Ajukan Klaim Barang</h3>
                </div>
                <div class="card-body">
                    @if($lostFoundItem->status === 'resolved')
                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-green-800">
                            Kasus barang ini telah diselesaikan (<strong>Resolved</strong>). Pengajuan klaim sudah ditutup.
                        </div>
                    @elseif(Auth::id() === $lostFoundItem->user_id)
                        <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-600">
                            Anda adalah pelapor barang ini. Anda dapat memverifikasi klaim masuk melalui daftar riwayat di samping.
                        </div>
                    @else
                        @php
                            $myPending = $canViewClaims
                                ? $lostFoundItem->claims->where('user_id', Auth::id())->where('status', 'pending')->isNotEmpty()
                                : ($myClaim && $myClaim->status === 'pending');
                        @endphp

                        @if($myPending)
                            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-800">
                                Pengajuan klaim Anda sedang menunggu proses verifikasi oleh Satuan Keamanan / Admin / Pelapor.
                            </div>
                        @else
                            @if($myClaim && $myClaim->status === 'rejected')
                                <div class="p-3 mb-4 bg-red-50 border border-red-200 rounded-lg text-xs text-red-700">
                                    Pengajuan klaim Anda sebelumnya ditolak. Anda dapat mengajukan ulang dengan bukti yang lebih jelas.
                                </div>
                            @endif
                            <form action="{{ route('lost-found.claims.store', $lostFoundItem) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <p class="text-xs text-gray-500">
                                    {{ $lostFoundItem->jenis == 'ditemukan'
                                        ? 'Merasa barang temuan ini milik Anda? Cantumkan ciri kepemilikan spesifik untuk verifikasi petugas.'
                                        : 'Mengetahui atau menemukan barang hilang ini? Kirimkan informasi verifikasi dan kontak Anda.' }}
                                </p>

                                <div class="form-group">
                                    <label class="form-label">Keterangan / Bukti Kepemilikan <span class="text-red-500">*</span></label>
                                    <textarea name="keterangan_klaim" rows="4" required
                                              class="form-textarea @error('keterangan_klaim') border-red-500 @enderror"
                                              placeholder="Jelaskan ciri khusus barang (warna isi, stiker, nomor seri, waktu & lokasi terakhir)...">{{ old('keterangan_klaim') }}</textarea>
                                    @error('keterangan_klaim')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Kontak yang Dapat Dihubungi <span class="text-red-500">*</span></label>
                                    <input type="text" name="kontak_pengklaim" required
                                           value="{{ old('kontak_pengklaim', Auth::user()->phone) }}"
                                           class="form-input @error('kontak_pengklaim') border-red-500 @enderror"
                                           placeholder="No. WhatsApp / Telepon aktif">
                                    @error('kontak_pengklaim')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Foto Bukti Pendukung (opsional)</label>
                                    <input type="file" name="foto_bukti" accept="image/*" class="form-input text-sm">
                                    <p class="text-xs text-gray-400 mt-1">Mis. foto barang sebelumnya, nota pembelian, atau KTM (maks. 2MB).</p>
                                    @error('foto_bukti')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-primary w-full">
                                    Kirim Pengajuan Klaim
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
