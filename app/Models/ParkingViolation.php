<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ParkingViolation extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_code',
        'user_id',
        'cctv_id',
        'validated_by',
        'handled_by',
        'source',
        'violation_type',
        'vehicle_type',
        'license_plate',
        'location',
        'description',
        'evidence_image',
        'is_anonymous',
        'status',
        'admin_note',
        'action_taken',
        'completion_image',
        'completion_note',
        'validated_at',
        'started_at',
        'completed_at',
        'device_id',
        'sensor_distance_cm',
        'ml_confidence',
        'ml_metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'validated_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'sensor_distance_cm' => 'float',
            'ml_confidence' => 'float',
            'ml_metadata' => 'array',
        ];
    }

    /**
     * Generate a unique ticket code (e.g., PLG-20261202-001).
     */
    public static function generateTicketCode(): string
    {
        $prefix = 'PLG-' . now()->format('Ymd') . '-';
        $latest = static::where('ticket_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->ticket_code, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        $candidate = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        while (static::where('ticket_code', $candidate)->exists()) {
            $nextNumber++;
            $candidate = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Build role-based initial status, attribution, and anonymity settings for manual reports.
     */
    public static function manualInitialAttributesFor(User $reporter, bool $requestedAnonymous = true): array
    {
        return match ($reporter->role) {
            'admin' => [
                'status' => 'validated',
                'validated_by' => $reporter->id,
                'validated_at' => now(),
                'is_anonymous' => false,
            ],
            'satpam' => [
                'status' => 'in_progress',
                'handled_by' => $reporter->id,
                'started_at' => now(),
                'is_anonymous' => false,
            ],
            default => [
                'status' => 'pending',
                'is_anonymous' => $requestedAnonymous,
            ],
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cctv()
    {
        return $this->belongsTo(Cctv::class);
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function notificationLogs()
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }

    public function getEvidenceImageUrlAttribute(): ?string
    {
        if (!$this->evidence_image) {
            return null;
        }

        if (Str::startsWith($this->evidence_image, ['images/', 'http://', 'https://'])) {
            return Str::startsWith($this->evidence_image, 'images/')
                ? asset($this->evidence_image)
                : $this->evidence_image;
        }

        return Storage::url($this->evidence_image);
    }

    public function getCompletionImageUrlAttribute(): ?string
    {
        if (!$this->completion_image) {
            return null;
        }

        if (Str::startsWith($this->completion_image, ['images/', 'http://', 'https://'])) {
            return Str::startsWith($this->completion_image, 'images/')
                ? asset($this->completion_image)
                : $this->completion_image;
        }

        return Storage::url($this->completion_image);
    }

    /**
     * Enforce strict anonymity per viewer role.
     */
    public function getDisplayReporterFor(?User $viewer): string
    {
        if ($this->source === 'ml_cctv') {
            return 'AI Detection - YOLOv8';
        }

        if ($this->source === 'iot') {
            return 'IoT Sensor Node';
        }

        if ($viewer && $viewer->isAdmin()) {
            return $this->user?->name ?? 'Civitas Akademika';
        }

        if ($viewer && $this->user_id && $viewer->id === $this->user_id) {
            return $this->is_anonymous ? 'Anda (Anonim bagi Publik)' : ($viewer->name . ' (Anda)');
        }

        return $this->is_anonymous ? 'Civitas (Anonim)' : ($this->user?->name ?? 'Civitas Akademika');
    }

    public function getSourceBadgeLabelAttribute(): string
    {
        return match ($this->source) {
            'ml_cctv' => 'AI Detection - YOLOv8',
            'iot' => 'IoT Sensor Node',
            default => match ($this->user?->role) {
                'admin' => 'Laporan Admin',
                'satpam' => 'Laporan Satpam',
                default => 'Laporan Civitas',
            },
        };
    }

    public function getViolationTypeLabelAttribute(): string
    {
        return match ($this->violation_type) {
            'parkir_melintang' => 'Parkir Melintang',
            'zona_larangan' => 'Zona Larangan Parkir',
            'menghalangi_jalur' => 'Menghalangi Jalur Kendaraan',
            'parkir_ganda' => 'Parkir Ganda',
            default => 'Pelanggaran Lainnya',
        };
    }

    public function getVehicleTypeLabelAttribute(): string
    {
        return match ($this->vehicle_type) {
            'motor' => 'Sepeda Motor',
            'mobil' => 'Mobil',
            default => 'Kendaraan Lainnya',
        };
    }

    public function getActionTakenLabelAttribute(): ?string
    {
        if (!$this->action_taken) {
            return null;
        }

        return match ($this->action_taken) {
            'tegur' => 'Teguran & Edukasi Pemilik',
            'pindah' => 'Pemindahan Kendaraan',
            'gembok' => 'Penggembokan (Kunci Ganda)',
            'catat_ktm' => 'Pencatatan KTM Pelanggar',
            'gembok_dan_ktm' => 'Penggembokan & Pencatatan KTM',
            default => ucfirst(str_replace('_', ' ', $this->action_taken)),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'validated' => 'Validated',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            default => ucfirst($this->status),
        };
    }

    /**
     * Build a role-safe JSON representation so reporter identity is NEVER leaked to non-admins.
     */
    public function toRoleSafeArray(?User $viewer): array
    {
        $isAdmin = $viewer && $viewer->isAdmin();
        $isOwner = $viewer && $this->user_id && $viewer->id === $this->user_id;

        $data = [
            'id' => $this->id,
            'ticket_code' => $this->ticket_code,
            'source' => $this->source,
            'source_label' => $this->source_badge_label,
            'violation_type' => $this->violation_type,
            'violation_type_label' => $this->violation_type_label,
            'vehicle_type' => $this->vehicle_type,
            'vehicle_type_label' => $this->vehicle_type_label,
            'license_plate' => $this->license_plate,
            'location' => $this->location,
            'description' => $this->description,
            'evidence_image' => $this->evidence_image,
            'evidence_image_url' => $this->evidence_image_url,
            'is_anonymous' => $this->is_anonymous,
            'reporter_display' => $this->getDisplayReporterFor($viewer),
            'is_own_report' => $isOwner,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'admin_note' => $this->admin_note,
            'action_taken' => $this->action_taken,
            'action_taken_label' => $this->action_taken_label,
            'completion_image' => $this->completion_image,
            'completion_image_url' => $this->completion_image_url,
            'completion_note' => $this->completion_note,
            'cctv_id' => $this->cctv_id,
            'cctv' => $this->relationLoaded('cctv') && $this->cctv ? [
                'id' => $this->cctv->id,
                'name' => $this->cctv->name,
                'location' => $this->cctv->location,
            ] : null,
            'device_id' => $this->device_id,
            'sensor_distance_cm' => $this->sensor_distance_cm,
            'ml_confidence' => $this->ml_confidence,
            'ml_metadata' => $this->ml_metadata,
            'validated_at' => $this->validated_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'handler' => $this->relationLoaded('handler') && $this->handler ? [
                'id' => $this->handler->id,
                'name' => $this->handler->name,
            ] : null,
        ];

        if ($isAdmin) {
            $data['user_id'] = $this->user_id;
            $data['reporter'] = $this->relationLoaded('user') && $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'nim_nip' => $this->user->nim_nip,
                'role' => $this->user->display_role,
            ] : null;
            $data['validator'] = $this->relationLoaded('validator') && $this->validator ? [
                'id' => $this->validator->id,
                'name' => $this->validator->name,
            ] : null;
        }

        return $data;
    }
}
