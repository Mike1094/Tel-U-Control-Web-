<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\ParkingViolation;
use App\Models\User;

class ParkingViolationNotificationService
{
    public static function notifyAdminsNewViolation(ParkingViolation $violation): void
    {
        $admins = User::where('role', 'admin')->get();
        $sourceText = match ($violation->source) {
            'ml_cctv' => 'Deteksi AI YOLOv8',
            'iot' => 'Sensor IoT Node',
            default => 'Laporan Civitas',
        };

        foreach ($admins as $admin) {
            NotificationLog::create([
                'user_id' => $admin->id,
                'type' => 'parking_violation',
                'title' => "Pelanggaran Parkir Baru ({$violation->ticket_code})",
                'message' => "{$sourceText} di {$violation->location} menunggu verifikasi Admin.",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }
    }

    public static function notifyValidated(ParkingViolation $violation): void
    {
        $satpams = User::where('role', 'satpam')->get();
        foreach ($satpams as $satpam) {
            NotificationLog::create([
                'user_id' => $satpam->id,
                'type' => 'parking_violation',
                'title' => "Tugas Penertiban Parkir ({$violation->ticket_code})",
                'message' => "Pelanggaran {$violation->violation_type_label} di {$violation->location} siap ditindak.",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }

        if ($violation->user_id && $violation->user_id !== $violation->validated_by) {
            NotificationLog::create([
                'user_id' => $violation->user_id,
                'type' => 'parking_violation',
                'title' => "Laporan Parkir Divalidasi ({$violation->ticket_code})",
                'message' => "Laporan Anda di {$violation->location} telah divalidasi dan diteruskan ke regu Satpam.",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }
    }

    public static function notifyRejected(ParkingViolation $violation): void
    {
        if (!$violation->user_id) {
            return;
        }

        $reason = $violation->admin_note ? " Alasan: {$violation->admin_note}" : '';
        NotificationLog::create([
            'user_id' => $violation->user_id,
            'type' => 'parking_violation',
            'title' => "Laporan Parkir Ditolak ({$violation->ticket_code})",
            'message' => "Laporan Anda di {$violation->location} ditolak oleh Admin.{$reason}",
            'is_read' => false,
            'notifiable_type' => ParkingViolation::class,
            'notifiable_id' => $violation->id,
        ]);
    }

    public static function notifyInProgress(ParkingViolation $violation, User $satpam): void
    {
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            NotificationLog::create([
                'user_id' => $admin->id,
                'type' => 'parking_violation',
                'title' => "Penertiban Berjalan ({$violation->ticket_code})",
                'message' => "Petugas {$satpam->name} sedang menangani pelanggaran di {$violation->location}.",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }

        if ($violation->user_id && $violation->user_id !== $satpam->id && $violation->user?->role !== 'admin') {
            NotificationLog::create([
                'user_id' => $violation->user_id,
                'type' => 'parking_violation',
                'title' => "Laporan Sedang Ditangani ({$violation->ticket_code})",
                'message' => "Regu Satpam sedang menuju lokasi {$violation->location} untuk menindak pelanggaran.",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }
    }

    public static function notifyCompleted(ParkingViolation $violation, User $satpam): void
    {
        $actionLabel = $violation->action_taken_label ?? 'Penertiban selesai';
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            NotificationLog::create([
                'user_id' => $admin->id,
                'type' => 'parking_violation',
                'title' => "Penertiban Selesai ({$violation->ticket_code})",
                'message' => "{$satpam->name} menyelesaikan tiket di {$violation->location} ({$actionLabel}).",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }

        if ($violation->user_id && $violation->user_id !== $satpam->id && $violation->user?->role !== 'admin') {
            NotificationLog::create([
                'user_id' => $violation->user_id,
                'type' => 'parking_violation',
                'title' => "Pelanggaran Parkir Ditertibkan ({$violation->ticket_code})",
                'message' => "Laporan Anda di {$violation->location} telah selesai ditertibkan ({$actionLabel}).",
                'is_read' => false,
                'notifiable_type' => ParkingViolation::class,
                'notifiable_id' => $violation->id,
            ]);
        }
    }

    /**
     * Dispatch initial workflow notifications matching the reporter role's starting status.
     */
    public static function notifyManualReportCreated(ParkingViolation $violation, User $reporter): void
    {
        match ($violation->status) {
            'validated' => self::notifyValidated($violation),
            'in_progress' => self::notifyInProgress($violation, $reporter),
            default => self::notifyAdminsNewViolation($violation),
        };
    }
}
