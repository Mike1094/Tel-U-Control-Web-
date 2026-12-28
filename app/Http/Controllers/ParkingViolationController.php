<?php

namespace App\Http\Controllers;

use App\Models\Cctv;
use App\Models\ParkingViolation;
use App\Services\ParkingViolationNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ParkingViolationController extends Controller
{
    /**
     * Preset scenarios for Admin ML/IoT demo simulation.
     */
    public static function simulationPresets(): array
    {
        return [
            'yolo_illegal_parking' => [
                'title' => 'Skenario 1: Motor Parkir Melintang (GKU)',
                'source' => 'ml_cctv',
                'violation_type' => 'parkir_melintang',
                'vehicle_type' => 'motor',
                'location' => 'Area Depan Gedung Kuliah',
                'license_plate' => 'D 4821 UBV',
                'description' => 'Simulasi deteksi YOLOv8: sepeda motor terparkir melintang di zona larangan bergaris merah depan Gedung Kuliah.',
                'evidence_image' => 'images/dummy-detections/yolo-illegal-parking-01.svg',
                'ml_confidence' => 94.2,
                'ml_metadata' => [
                    'model' => 'YOLOv8n-TelU-Park',
                    'label' => 'Illegal_Parking',
                    'camera_zone' => 'Zone-A1-GKU',
                    'duration_seconds' => 245,
                    'bbox' => ['x' => 33, 'y' => 45, 'w' => 30, 'h' => 37],
                ],
            ],
            'yolo_road_obstruction' => [
                'title' => 'Skenario 2: Penghalangan Jalur Kampus (FIT)',
                'source' => 'ml_cctv',
                'violation_type' => 'menghalangi_jalur',
                'vehicle_type' => 'motor',
                'location' => 'Parkiran Gedung FIT',
                'license_plate' => 'D 5519 ABC',
                'description' => 'Simulasi deteksi YOLOv8: dua skuter menghalangi jalur keluar masuk kendaraan dan trotoar area FIT.',
                'evidence_image' => 'images/dummy-detections/yolo-road-obstruction-02.svg',
                'ml_confidence' => 89.5,
                'ml_metadata' => [
                    'model' => 'YOLOv8n-TelU-Park',
                    'label' => 'Road_Obstruction',
                    'camera_zone' => 'Zone-B2-FIT',
                    'duration_seconds' => 320,
                    'bbox' => ['x' => 23, 'y' => 42, 'w' => 48, 'h' => 38],
                ],
            ],
            'yolo_double_parking' => [
                'title' => 'Skenario 3: Mobil Parkir Ganda (TULT)',
                'source' => 'ml_cctv',
                'violation_type' => 'parkir_ganda',
                'vehicle_type' => 'mobil',
                'location' => 'Selasar Gedung TULT',
                'license_plate' => 'B 1904 KLM',
                'description' => 'Simulasi deteksi YOLOv8: mobil sedan parkir paralel (double parking) menghalangi kendaraan lain keluar.',
                'evidence_image' => 'images/dummy-detections/yolo-double-parking-03.svg',
                'ml_confidence' => 91.8,
                'ml_metadata' => [
                    'model' => 'YOLOv8n-TelU-Park',
                    'label' => 'Double_Parking',
                    'camera_zone' => 'Zone-C1-TULT',
                    'duration_seconds' => 410,
                    'bbox' => ['x' => 30, 'y' => 44, 'w' => 42, 'h' => 36],
                ],
            ],
        ];
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = $request->get('tab');
        $statusFilter = $request->get('status');
        $sourceFilter = $request->get('source');

        if (!$tab) {
            $tab = match ($user->role) {
                'admin' => 'pending',
                'satpam' => 'ready',
                default => 'active',
            };
        }

        // Base stats
        $allViolations = ParkingViolation::query();
        $stats = [
            'total' => (clone $allViolations)->count(),
            'pending' => (clone $allViolations)->where('status', 'pending')->count(),
            'validated' => (clone $allViolations)->where('status', 'validated')->count(),
            'in_progress' => (clone $allViolations)->where('status', 'in_progress')->count(),
            'completed' => (clone $allViolations)->where('status', 'completed')->count(),
            'rejected' => (clone $allViolations)->where('status', 'rejected')->count(),
            'auto_detected' => (clone $allViolations)->whereIn('source', ['iot', 'ml_cctv'])->count(),
        ];

        $query = ParkingViolation::with(['user', 'cctv', 'validator', 'handler'])->latest();

        // Role-specific tab scoping
        if ($user->role === 'civitas') {
            if ($tab === 'mine') {
                $query->where('user_id', $user->id);
            } else {
                $query->whereIn('status', ['validated', 'in_progress', 'completed']);
            }
        } elseif ($user->role === 'satpam') {
            if ($tab === 'mine') {
                $query->where('status', 'in_progress')->where('handled_by', $user->id);
            } elseif ($tab === 'completed') {
                $query->where('status', 'completed');
            } elseif ($tab === 'all') {
                $query->whereIn('status', ['validated', 'in_progress', 'completed']);
            } else {
                // default 'ready': open pool validated tasks
                $query->where('status', 'validated');
            }
        } else {
            // admin
            if ($tab === 'pending') {
                $query->where('status', 'pending');
            } elseif ($tab === 'auto') {
                $query->whereIn('source', ['iot', 'ml_cctv']);
            }
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        if ($sourceFilter) {
            $query->where('source', $sourceFilter);
        }

        $violations = $query->get();

        $cctvs = Cctv::orderBy('name')->get();
        $simulationPresets = self::simulationPresets();
        $analytics = in_array($user->role, ['admin', 'satpam'])
            ? $this->buildPredictiveAnalytics()
            : null;

        return view('parking-violations.index', compact(
            'violations',
            'stats',
            'tab',
            'statusFilter',
            'sourceFilter',
            'cctvs',
            'simulationPresets',
            'analytics'
        ));
    }

    public function create()
    {
        $cctvs = Cctv::where('status', 'online')->orderBy('name')->get();

        return view('parking-violations.create', compact('cctvs'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'cctv_id' => 'nullable|exists:cctvs,id',
            'violation_type' => 'required|in:parkir_melintang,zona_larangan,menghalangi_jalur,parkir_ganda,lainnya',
            'vehicle_type' => 'required|in:motor,mobil,lainnya',
            'license_plate' => 'nullable|string|max:20',
            'description' => 'required|string|max:1000',
            'evidence_image' => 'required|image|max:2048',
        ], [
            'evidence_image.required' => 'Foto bukti pelanggaran wajib diunggah untuk proses verifikasi Admin.',
        ]);

        $imagePath = $request->file('evidence_image')->store('parking-violations/evidence', 'public');
        $initialAttributes = ParkingViolation::manualInitialAttributesFor(
            $user,
            $request->boolean('is_anonymous', true)
        );

        $violation = ParkingViolation::create(array_merge([
            'ticket_code' => ParkingViolation::generateTicketCode(),
            'user_id' => $user->id,
            'cctv_id' => $validated['cctv_id'] ?? null,
            'source' => 'manual',
            'violation_type' => $validated['violation_type'],
            'vehicle_type' => $validated['vehicle_type'],
            'license_plate' => $validated['license_plate'] ?? null,
            'location' => $validated['location'],
            'description' => $validated['description'],
            'evidence_image' => $imagePath,
        ], $initialAttributes));

        $violation->setRelation('user', $user);
        ParkingViolationNotificationService::notifyManualReportCreated($violation, $user);

        $successMessage = match ($user->role) {
            'admin' => "Laporan {$violation->ticket_code} berhasil dibuat, langsung tervalidasi, dan diteruskan ke regu Satpam.",
            'satpam' => "Laporan {$violation->ticket_code} berhasil dibuat dan langsung masuk daftar penindakan Anda (In Progress).",
            default => "Laporan {$violation->ticket_code} berhasil dikirim secara aman dan sedang menunggu verifikasi Admin.",
        };

        return redirect()
            ->route('parking-violations.show', $violation)
            ->with('success', $successMessage);
    }

    public function show(ParkingViolation $parkingViolation)
    {
        $parkingViolation->load(['user', 'cctv', 'validator', 'handler']);
        $user = Auth::user();

        // Satpam cannot access pending/rejected reports that are not yet validated
        if ($user->role === 'satpam' && in_array($parkingViolation->status, ['pending', 'rejected'])) {
            abort(403, 'Laporan ini belum divalidasi oleh Admin.');
        }

        // Other civitas cannot view someone else's pending/rejected report
        if ($user->role === 'civitas'
            && $parkingViolation->user_id !== $user->id
            && in_array($parkingViolation->status, ['pending', 'rejected'])) {
            abort(403, 'Anda tidak memiliki akses ke laporan yang belum divalidasi.');
        }

        return view('parking-violations.show', [
            'violation' => $parkingViolation,
        ]);
    }

    public function destroy(ParkingViolation $parkingViolation)
    {
        $user = Auth::user();
        $isOwnerPending = $parkingViolation->user_id === $user->id && $parkingViolation->status === 'pending';

        if (!$user->isAdmin() && !$isOwnerPending) {
            abort(403, 'Anda tidak memiliki izin menghapus laporan ini.');
        }

        if ($parkingViolation->evidence_image && !str_starts_with($parkingViolation->evidence_image, 'images/')) {
            Storage::disk('public')->delete($parkingViolation->evidence_image);
        }

        if ($parkingViolation->completion_image && !str_starts_with($parkingViolation->completion_image, 'images/')) {
            Storage::disk('public')->delete($parkingViolation->completion_image);
        }

        $parkingViolation->notificationLogs()->delete();
        $parkingViolation->delete();

        return redirect()->route('parking-violations.index')->with('success', 'Laporan pelanggaran parkir berhasil dihapus.');
    }

    public function validateViolation(Request $request, ParkingViolation $parkingViolation)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin yang dapat memvalidasi laporan.');
        }

        if ($parkingViolation->status !== 'pending') {
            return back()->with('error', 'Laporan ini sudah pernah diverifikasi.');
        }

        $validated = $request->validate([
            'decision' => 'required|in:validated,rejected',
            'admin_note' => 'required_if:decision,rejected|nullable|string|max:1000',
        ], [
            'admin_note.required_if' => 'Alasan penolakan wajib diisi jika laporan ditolak.',
        ]);

        $parkingViolation->update([
            'status' => $validated['decision'],
            'validated_by' => Auth::id(),
            'validated_at' => now(),
            'admin_note' => $validated['admin_note'] ?? null,
        ]);

        if ($validated['decision'] === 'validated') {
            ParkingViolationNotificationService::notifyValidated($parkingViolation);
            return back()->with('success', 'Laporan divalidasi dan tugas diteruskan ke seluruh regu Satpam.');
        }

        ParkingViolationNotificationService::notifyRejected($parkingViolation);
        return back()->with('success', 'Laporan ditolak dan pelapor telah diberi notifikasi.');
    }

    public function take(ParkingViolation $parkingViolation)
    {
        $user = Auth::user();
        if ($user->role !== 'satpam') {
            abort(403, 'Hanya Satpam yang dapat mengambil tugas penindakan.');
        }

        $updated = ParkingViolation::where('id', $parkingViolation->id)
            ->where('status', 'validated')
            ->update([
                'status' => 'in_progress',
                'handled_by' => $user->id,
                'started_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return back()->with('error', 'Tugas ini sudah sedang ditangani oleh petugas lain atau statusnya berubah.');
        }

        $parkingViolation->refresh();
        ParkingViolationNotificationService::notifyInProgress($parkingViolation, $user);

        return back()->with('success', 'Tugas berhasil diambil! Silakan lakukan penertiban dan unggah bukti penyelesaian.');
    }

    public function complete(Request $request, ParkingViolation $parkingViolation)
    {
        $user = Auth::user();
        if ($user->role !== 'satpam') {
            abort(403, 'Hanya Satpam yang dapat menyelesaikan tugas penindakan.');
        }

        if ($parkingViolation->status !== 'in_progress' || $parkingViolation->handled_by !== $user->id) {
            abort(403, 'Anda tidak sedang menangani tugas ini.');
        }

        $validated = $request->validate([
            'action_taken' => 'required|in:tegur,pindah,gembok,catat_ktm,gembok_dan_ktm',
            'completion_image' => 'required|image|max:2048',
            'completion_note' => 'nullable|string|max:1000',
        ], [
            'completion_image.required' => 'Foto bukti penyelesaian tugas wajib diunggah.',
        ]);

        $completionPath = $request->file('completion_image')->store('parking-violations/completions', 'public');

        $parkingViolation->update([
            'status' => 'completed',
            'action_taken' => $validated['action_taken'],
            'completion_image' => $completionPath,
            'completion_note' => $validated['completion_note'] ?? null,
            'completed_at' => now(),
        ]);

        ParkingViolationNotificationService::notifyCompleted($parkingViolation, $user);

        return back()->with('success', 'Penindakan selesai! Bukti penyelesaian tercatat dan notifikasi telah dikirim.');
    }

    public function simulate(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin yang dapat menjalankan simulasi IoT/ML.');
        }

        $mode = $request->input('mode', 'ml_cctv');

        if ($mode === 'iot') {
            $validated = $request->validate([
                'device_id' => 'required|string|max:64',
                'sensor_distance_cm' => 'required|numeric|min:1|max:500',
                'location' => 'required|string|max:255',
                'cctv_id' => 'nullable|exists:cctvs,id',
                'confidence' => 'nullable|numeric|min:50|max:100',
            ]);

            $violation = ParkingViolation::create([
                'ticket_code' => ParkingViolation::generateTicketCode(),
                'user_id' => null,
                'cctv_id' => $validated['cctv_id'] ?? null,
                'source' => 'iot',
                'violation_type' => 'zona_larangan',
                'vehicle_type' => 'motor',
                'location' => $validated['location'],
                'description' => "Simulasi Sensor IoT ({$validated['device_id']}) mendeteksi objek pada jarak {$validated['sensor_distance_cm']} cm di zona larangan parkir.",
                'is_anonymous' => true,
                'status' => 'pending',
                'device_id' => $validated['device_id'],
                'sensor_distance_cm' => $validated['sensor_distance_cm'],
                'ml_confidence' => $validated['confidence'] ?? 92.5,
                'ml_metadata' => [
                    'sensor_type' => 'HC-SR04 Ultrasonic (Simulasi)',
                    'threshold_cm' => 60,
                    'occupied_duration_sec' => 180,
                ],
            ]);
        } else {
            $presets = self::simulationPresets();
            $presetKey = $request->input('preset', 'yolo_illegal_parking');
            $preset = $presets[$presetKey] ?? $presets['yolo_illegal_parking'];

            $cctvId = $request->input('cctv_id');
            if ($cctvId && !Cctv::where('id', $cctvId)->exists()) {
                $cctvId = null;
            }

            $violation = ParkingViolation::create([
                'ticket_code' => ParkingViolation::generateTicketCode(),
                'user_id' => null,
                'cctv_id' => $cctvId ?? Cctv::first()?->id,
                'source' => 'ml_cctv',
                'violation_type' => $preset['violation_type'],
                'vehicle_type' => $preset['vehicle_type'],
                'license_plate' => $preset['license_plate'],
                'location' => $request->filled('location') ? $request->input('location') : $preset['location'],
                'description' => $preset['description'],
                'evidence_image' => $preset['evidence_image'],
                'is_anonymous' => true,
                'status' => 'pending',
                'ml_confidence' => $preset['ml_confidence'],
                'ml_metadata' => $preset['ml_metadata'],
            ]);
        }

        ParkingViolationNotificationService::notifyAdminsNewViolation($violation);

        return redirect()
            ->route('parking-violations.show', $violation)
            ->with('success', "Simulasi {$violation->source_badge_label} berhasil dijalankan! Tiket {$violation->ticket_code} masuk antrean verifikasi.");
    }

    /**
     * Build dynamic Predictive Analytics summary from existing records.
     */
    private function buildPredictiveAnalytics(): array
    {
        $all = ParkingViolation::all();

        if ($all->isEmpty()) {
            return [
                'peak_window' => '07.30 – 08.30 WIB',
                'peak_location' => 'Area Depan Gedung Kuliah',
                'hotspots' => [],
                'busiest_days' => 'Senin & Rabu',
                'hourly_labels' => ['07:00', '08:00', '09:00', '10:00', '13:00', '15:00'],
                'hourly_counts' => [0, 0, 0, 0, 0, 0],
            ];
        }

        // Peak hour calculation
        $hourGroups = $all->groupBy(fn ($v) => (int) $v->created_at->format('G'));
        $peakHour = $hourGroups->sortByDesc(fn ($items) => $items->count())->keys()->first() ?? 7;
        $peakWindow = sprintf('%02d.30 – %02d.30 WIB', $peakHour, ($peakHour + 1) % 24);

        // Top 3 hotspot locations
        $total = $all->count();
        $locationGroups = $all->groupBy('location')->sortByDesc(fn ($items) => $items->count());
        $hotspots = $locationGroups->take(3)->map(function ($items, $location) use ($total) {
            $count = $items->count();
            $ratio = $total > 0 ? round(($count / $total) * 100) : 0;
            $risk = $count >= 3 ? 'Tinggi' : ($count === 2 ? 'Sedang' : 'Rendah');

            return [
                'location' => $location,
                'count' => $count,
                'percentage' => $ratio,
                'risk' => $risk,
            ];
        })->values()->all();

        $peakLocation = $hotspots[0]['location'] ?? 'Area Depan Gedung Kuliah';

        // Busiest days
        $dayMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $topDays = $all->groupBy(fn ($v) => $dayMap[$v->created_at->format('l')] ?? $v->created_at->format('l'))
            ->sortByDesc(fn ($items) => $items->count())
            ->keys()
            ->take(2)
            ->implode(' & ');

        // Hourly chart series (06:00 - 17:00)
        $hours = range(6, 17);
        $hourlyLabels = array_map(fn ($h) => sprintf('%02d:00', $h), $hours);
        $hourlyCounts = array_map(fn ($h) => isset($hourGroups[$h]) ? $hourGroups[$h]->count() : 0, $hours);

        return [
            'peak_window' => $peakWindow,
            'peak_location' => $peakLocation,
            'hotspots' => $hotspots,
            'busiest_days' => $topDays ?: 'Senin & Rabu',
            'hourly_labels' => $hourlyLabels,
            'hourly_counts' => $hourlyCounts,
        ];
    }
}
