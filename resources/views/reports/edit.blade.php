<x-app-layout>
    <x-slot name="header">Edit Laporan Kerusakan</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="card">
            <div class="card-header">
                <h3 class="text-lg font-semibold text-gray-900">Edit Laporan Kerusakan</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('reports.update', $report) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label class="form-label">Judul Laporan <span class="text-red-500">*</span></label>
                        <input type="text" name="title" class="form-input @error('title') border-red-500 @enderror"
                            value="{{ old('title', $report->title) }}" placeholder="Contoh: Lampu Koridor Mati"
                            required>
                        @error('title')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Lokasi Kerusakan <span class="text-red-500">*</span></label>
                        <input type="text" name="location"
                            class="form-input @error('location') border-red-500 @enderror"
                            value="{{ old('location', $report->location) }}" placeholder="Contoh: Gedung A Lantai 3"
                            required>
                        @error('location')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Deskripsi <span class="text-red-500">*</span></label>
                        <textarea name="description"
                            class="form-textarea @error('description') border-red-500 @enderror" rows="4"
                            placeholder="Jelaskan detail kerusakan yang ditemukan..."
                            required>{{ old('description', $report->description) }}</textarea>
                        @error('description')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    @if($report->image)
                        <div class="form-group">
                            <label class="form-label">Foto Saat Ini</label>
                            <div class="mt-2">
                                <img src="{{ Storage::url($report->image) }}" alt="Current image"
                                    class="w-32 h-32 object-cover rounded-lg">
                            </div>
                        </div>
                    @endif

                    <div class="form-group">
                        <label
                            class="form-label">{{ $report->image ? 'Ganti Foto (opsional)' : 'Upload Foto (opsional)' }}</label>
                        <div
                            class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-red-400 transition-colors">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none"
                                    viewBox="0 0 48 48">
                                    <path
                                        d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-gray-600">
                                    <label for="image"
                                        class="relative cursor-pointer rounded-md font-medium text-red-600 hover:text-red-500">
                                        <span>Upload file</span>
                                        <input id="image" name="image" type="file" class="sr-only" accept="image/*">
                                    </label>
                                    <p class="pl-1">atau drag and drop</p>
                                </div>
                                <p class="text-xs text-gray-500">PNG, JPG, GIF maksimal 2MB</p>
                                @if($report->image)
                                    <p class="text-xs text-gray-400">Biarkan kosong jika tidak ingin mengubah foto</p>
                                @endif
                            </div>
                        </div>
                        @error('image')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                        <a href="{{ route('reports.index') }}" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>