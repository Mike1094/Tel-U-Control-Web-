<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParkingViolation;
use App\Services\ParkingViolationNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParkingViolationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = ParkingViolation::with(['user', 'cctv', 'validator', 'handler'])->latest();

        if ($user->isCivitas()) {
            if ($request->boolean('my_reports')) {
                $query->where('user_id', $user->id);
            } else {
                $query->whereIn('status', ['validated', 'in_progress', 'completed']);
            }
        } elseif ($user->isSatpam()) {
            $query->whereIn('status', ['validated', 'in_progress', 'completed']);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        $perPage = min((int) $request->get('per_page', 15), 50);
        $paginator = $query->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (ParkingViolation $v) => $v->toRoleSafeArray($user))
        );

        return response()->json([
            'success' => true,
            'data' => $paginator,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'civitas') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Civitas Akademika yang dapat membuat laporan pelanggaran parkir.',
            ], 403);
        }

        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'cctv_id' => 'nullable|exists:cctvs,id',
            'violation_type' => 'required|in:parkir_melintang,zona_larangan,menghalangi_jalur,parkir_ganda,lainnya',
            'vehicle_type' => 'nullable|in:motor,mobil,lainnya',
            'license_plate' => 'nullable|string|max:20',
            'description' => 'required|string|max:1000',
            'evidence_image' => 'required|image|max:2048',
            'is_anonymous' => 'nullable|boolean',
        ]);

        $imagePath = $request->file('evidence_image')->store('parking-violations/evidence', 'public');

        $violation = ParkingViolation::create([
            'ticket_code' => ParkingViolation::generateTicketCode(),
            'user_id' => $user->id,
            'cctv_id' => $validated['cctv_id'] ?? null,
            'source' => 'manual',
            'violation_type' => $validated['violation_type'],
            'vehicle_type' => $validated['vehicle_type'] ?? 'motor',
            'license_plate' => $validated['license_plate'] ?? null,
            'location' => $validated['location'],
            'description' => $validated['description'],
            'evidence_image' => $imagePath,
            'is_anonymous' => $request->boolean('is_anonymous', true),
            'status' => 'pending',
        ]);

        ParkingViolationNotificationService::notifyAdminsNewViolation($violation);

        return response()->json([
            'success' => true,
            'message' => 'Laporan pelanggaran parkir berhasil dibuat.',
            'data' => $violation->load(['user', 'cctv'])->toRoleSafeArray($user),
        ], 201);
    }

    public function show(ParkingViolation $parkingViolation)
    {
        $user = Auth::user();
        $parkingViolation->load(['user', 'cctv', 'validator', 'handler']);

        if ($user->isSatpam() && in_array($parkingViolation->status, ['pending', 'rejected'])) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan belum divalidasi Admin.',
            ], 403);
        }

        if ($user->isCivitas()
            && $parkingViolation->user_id !== $user->id
            && in_array($parkingViolation->status, ['pending', 'rejected'])) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke laporan ini.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $parkingViolation->toRoleSafeArray($user),
        ]);
    }

    public function validateViolation(Request $request, ParkingViolation $parkingViolation)
    {
        if ($parkingViolation->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Laporan sudah diverifikasi sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'decision' => 'required|in:validated,rejected',
            'admin_note' => 'required_if:decision,rejected|nullable|string|max:1000',
        ]);

        $parkingViolation->update([
            'status' => $validated['decision'],
            'validated_by' => Auth::id(),
            'validated_at' => now(),
            'admin_note' => $validated['admin_note'] ?? null,
        ]);

        if ($validated['decision'] === 'validated') {
            ParkingViolationNotificationService::notifyValidated($parkingViolation);
        } else {
            ParkingViolationNotificationService::notifyRejected($parkingViolation);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status laporan berhasil diperbarui.',
            'data' => $parkingViolation->fresh()->load(['user', 'cctv', 'validator'])->toRoleSafeArray(Auth::user()),
        ]);
    }

    public function take(ParkingViolation $parkingViolation)
    {
        $user = Auth::user();

        $updated = ParkingViolation::where('id', $parkingViolation->id)
            ->where('status', 'validated')
            ->update([
                'status' => 'in_progress',
                'handled_by' => $user->id,
                'started_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas ini sudah diambil petugas lain atau belum berstatus validated.',
            ], 409);
        }

        $parkingViolation->refresh();
        ParkingViolationNotificationService::notifyInProgress($parkingViolation, $user);

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diambil.',
            'data' => $parkingViolation->load(['cctv', 'handler'])->toRoleSafeArray($user),
        ]);
    }

    public function complete(Request $request, ParkingViolation $parkingViolation)
    {
        $user = Auth::user();
        if ($parkingViolation->status !== 'in_progress' || $parkingViolation->handled_by !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang menyelesaikan tugas ini.',
            ], 403);
        }

        $validated = $request->validate([
            'action_taken' => 'required|in:tegur,pindah,gembok,catat_ktm,gembok_dan_ktm',
            'completion_image' => 'required|image|max:2048',
            'completion_note' => 'nullable|string|max:1000',
        ]);

        $path = $request->file('completion_image')->store('parking-violations/completions', 'public');

        $parkingViolation->update([
            'status' => 'completed',
            'action_taken' => $validated['action_taken'],
            'completion_image' => $path,
            'completion_note' => $validated['completion_note'] ?? null,
            'completed_at' => now(),
        ]);

        ParkingViolationNotificationService::notifyCompleted($parkingViolation, $user);

        return response()->json([
            'success' => true,
            'message' => 'Tugas penindakan selesai.',
            'data' => $parkingViolation->fresh()->load(['cctv', 'handler'])->toRoleSafeArray($user),
        ]);
    }

    public function statistics()
    {
        $stats = [
            'total' => ParkingViolation::count(),
            'pending' => ParkingViolation::where('status', 'pending')->count(),
            'validated' => ParkingViolation::where('status', 'validated')->count(),
            'in_progress' => ParkingViolation::where('status', 'in_progress')->count(),
            'completed' => ParkingViolation::where('status', 'completed')->count(),
            'rejected' => ParkingViolation::where('status', 'rejected')->count(),
            'by_source' => [
                'manual' => ParkingViolation::where('source', 'manual')->count(),
                'iot' => ParkingViolation::where('source', 'iot')->count(),
                'ml_cctv' => ParkingViolation::where('source', 'ml_cctv')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * External contract endpoint for IoT (ESP32) and ML (YOLOv8) ingestion.
     */
    public function ingestIotMl(Request $request)
    {
        $providedKey = $request->header('X-Device-Api-Key');
        $expectedKey = config('services.iot_ml.api_key');

        if (!$expectedKey || !hash_equals((string) $expectedKey, (string) $providedKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid device API key.',
            ], 401);
        }

        $validated = $request->validate([
            'source' => 'required|in:iot,ml_cctv',
            'location' => 'required|string|max:255',
            'cctv_id' => 'nullable|exists:cctvs,id',
            'violation_type' => 'nullable|in:parkir_melintang,zona_larangan,menghalangi_jalur,parkir_ganda,lainnya',
            'vehicle_type' => 'nullable|in:motor,mobil,lainnya',
            'license_plate' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:1000',
            'device_id' => 'nullable|string|max:64',
            'sensor_distance_cm' => 'nullable|numeric|min:0|max:1000',
            'ml_confidence' => 'nullable|numeric|min:0|max:100',
            'ml_metadata' => 'nullable|array',
            'evidence_image' => 'nullable|image|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('evidence_image')) {
            $imagePath = $request->file('evidence_image')->store('parking-violations/evidence', 'public');
        }

        $defaultDescription = $validated['source'] === 'ml_cctv'
            ? 'Deteksi otomatis kamera CCTV + YOLOv8.'
            : 'Deteksi otomatis node sensor IoT pada zona larangan parkir.';

        $violation = ParkingViolation::create([
            'ticket_code' => ParkingViolation::generateTicketCode(),
            'user_id' => null,
            'cctv_id' => $validated['cctv_id'] ?? null,
            'source' => $validated['source'],
            'violation_type' => $validated['violation_type'] ?? 'zona_larangan',
            'vehicle_type' => $validated['vehicle_type'] ?? 'motor',
            'license_plate' => $validated['license_plate'] ?? null,
            'location' => $validated['location'],
            'description' => $validated['description'] ?? $defaultDescription,
            'evidence_image' => $imagePath,
            'is_anonymous' => true,
            'status' => 'pending',
            'device_id' => $validated['device_id'] ?? null,
            'sensor_distance_cm' => $validated['sensor_distance_cm'] ?? null,
            'ml_confidence' => $validated['ml_confidence'] ?? null,
            'ml_metadata' => $validated['ml_metadata'] ?? null,
        ]);

        ParkingViolationNotificationService::notifyAdminsNewViolation($violation);

        return response()->json([
            'success' => true,
            'message' => 'Deteksi IoT/ML berhasil dicatat dan dikirim ke antrean verifikasi Admin.',
            'data' => $violation->toRoleSafeArray(null),
        ], 201);
    }
}
