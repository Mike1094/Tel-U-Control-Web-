<?php

namespace Database\Seeders;

use App\Models\Cctv;
use App\Models\NotificationLog;
use App\Models\ParkingViolation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ParkingViolationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $satpam = User::where('role', 'satpam')->first();
        $mahasiswa = User::where('email', 'mahasiswa@telkom.id')->first()
            ?? User::where('role', 'civitas')->first();
        $dosen = User::where('email', 'dosen@telkom.id')->first() ?? $mahasiswa;

        // Ensure sample CCTVs exist for parking zones
        $cctvGku = Cctv::firstOrCreate(
            ['name' => 'CCTV Area Depan Gedung Kuliah'],
            ['location' => 'Area Depan Gedung Kuliah (GKU)', 'status' => 'online', 'description' => 'Kamera pantau zona larangan parkir GKU']
        );
        $cctvFit = Cctv::firstOrCreate(
            ['name' => 'CCTV Parkiran Gedung FIT'],
            ['location' => 'Parkiran Gedung FIT', 'status' => 'online', 'description' => 'Kamera pantau akses masuk & jalur jalan FIT']
        );
        $cctvTult = Cctv::firstOrCreate(
            ['name' => 'CCTV Selasar TULT'],
            ['location' => 'Selasar Gedung TULT', 'status' => 'online', 'description' => 'Kamera pantau selasar dan drop-off TULT']
        );

        $now = now();
        $mondayMorning = $now->copy()->previous(\Carbon\Carbon::MONDAY)->setTime(7, 45);
        $wednesdayMorning = $now->copy()->previous(\Carbon\Carbon::WEDNESDAY)->setTime(8, 10);
        $todayMorning = $now->copy()->setTime(7, 55);

        $records = [
            [
                'ticket_code' => 'PLG-SEED-001',
                'user_id' => null,
                'cctv_id' => $cctvGku->id,
                'source' => 'ml_cctv',
                'violation_type' => 'parkir_melintang',
                'vehicle_type' => 'motor',
                'license_plate' => 'D 4821 UBV',
                'location' => 'Area Depan Gedung Kuliah',
                'description' => 'Deteksi otomatis YOLOv8: sepeda motor terparkir melintang di zona larangan bergaris merah menghalangi lajur kendaraan.',
                'evidence_image' => 'images/dummy-detections/yolo-illegal-parking-01.svg',
                'is_anonymous' => true,
                'status' => 'pending',
                'ml_confidence' => 94.2,
                'ml_metadata' => [
                    'model' => 'YOLOv8n-TelU-Park',
                    'label' => 'Illegal_Parking',
                    'camera_zone' => 'Zone-A1-GKU',
                    'duration_seconds' => 245,
                    'bbox' => ['x' => 33, 'y' => 45, 'w' => 30, 'h' => 37],
                ],
                'created_at' => $todayMorning->copy(),
                'updated_at' => $todayMorning->copy(),
            ],
            [
                'ticket_code' => 'PLG-SEED-002',
                'user_id' => null,
                'cctv_id' => $cctvGku->id,
                'source' => 'iot',
                'violation_type' => 'zona_larangan',
                'vehicle_type' => 'motor',
                'license_plate' => null,
                'location' => 'Area Depan Gedung Kuliah',
                'description' => 'Sensor ultrasonik mendeteksi objek kendaraan diam melebihi ambang waktu di zona steril trotoar GKU.',
                'evidence_image' => null,
                'is_anonymous' => true,
                'status' => 'pending',
                'device_id' => 'ESP32-NODE-GKU-01',
                'sensor_distance_cm' => 24.5,
                'ml_confidence' => 92.0,
                'ml_metadata' => [
                    'sensor_type' => 'HC-SR04 Ultrasonic',
                    'threshold_cm' => 60,
                    'occupied_duration_sec' => 180,
                ],
                'created_at' => $todayMorning->copy()->addMinutes(18),
                'updated_at' => $todayMorning->copy()->addMinutes(18),
            ],
            [
                'ticket_code' => 'PLG-SEED-003',
                'user_id' => $mahasiswa?->id,
                'cctv_id' => $cctvFit->id,
                'validated_by' => $admin?->id,
                'source' => 'manual',
                'violation_type' => 'menghalangi_jalur',
                'vehicle_type' => 'motor',
                'license_plate' => 'D 5519 ABC',
                'location' => 'Parkiran Gedung FIT',
                'description' => 'Dua motor parkir sembarangan di akses keluar masuk jalur pejalan kaki dan kendaraan dekat pintu FIT.',
                'evidence_image' => 'images/dummy-detections/yolo-road-obstruction-02.svg',
                'is_anonymous' => true,
                'status' => 'validated',
                'admin_note' => 'Terverifikasi menghalangi jalur akses FIT. Regu Satpam terdekat mohon segera ditertibkan.',
                'validated_at' => $mondayMorning->copy()->addMinutes(12),
                'created_at' => $mondayMorning->copy(),
                'updated_at' => $mondayMorning->copy()->addMinutes(12),
            ],
            [
                'ticket_code' => 'PLG-SEED-004',
                'user_id' => null,
                'cctv_id' => $cctvFit->id,
                'validated_by' => $admin?->id,
                'source' => 'ml_cctv',
                'violation_type' => 'menghalangi_jalur',
                'vehicle_type' => 'motor',
                'license_plate' => null,
                'location' => 'Parkiran Gedung FIT',
                'description' => 'Deteksi otomatis YOLOv8: dua unit skuter menghalangi jalur akses utama Gedung FIT pada jam masuk kuliah.',
                'evidence_image' => 'images/dummy-detections/yolo-road-obstruction-02.svg',
                'is_anonymous' => true,
                'status' => 'validated',
                'admin_note' => 'Prioritas jam sibuk pagi, mohon segera dipindahkan ke kantong parkir FIT.',
                'ml_confidence' => 89.5,
                'ml_metadata' => [
                    'model' => 'YOLOv8n-TelU-Park',
                    'label' => 'Road_Obstruction',
                    'camera_zone' => 'Zone-B2-FIT',
                    'duration_seconds' => 320,
                    'bbox' => ['x' => 23, 'y' => 42, 'w' => 48, 'h' => 38],
                ],
                'validated_at' => $wednesdayMorning->copy()->addMinutes(8),
                'created_at' => $wednesdayMorning->copy(),
                'updated_at' => $wednesdayMorning->copy()->addMinutes(8),
            ],
            [
                'ticket_code' => 'PLG-SEED-005',
                'user_id' => null,
                'cctv_id' => $cctvTult->id,
                'validated_by' => $admin?->id,
                'handled_by' => $satpam?->id,
                'source' => 'ml_cctv',
                'violation_type' => 'parkir_ganda',
                'vehicle_type' => 'mobil',
                'license_plate' => 'B 1904 KLM',
                'location' => 'Selasar Gedung TULT',
                'description' => 'Deteksi otomatis YOLOv8: mobil sedan terparkir paralel (double parking) mengunci kendaraan lain di area parkir.',
                'evidence_image' => 'images/dummy-detections/yolo-double-parking-03.svg',
                'is_anonymous' => true,
                'status' => 'in_progress',
                'admin_note' => 'Segera hubungi pemilik atau tindak lanjuti di lokasi.',
                'ml_confidence' => 91.8,
                'ml_metadata' => [
                    'model' => 'YOLOv8n-TelU-Park',
                    'label' => 'Double_Parking',
                    'camera_zone' => 'Zone-C1-TULT',
                    'duration_seconds' => 410,
                    'bbox' => ['x' => 30, 'y' => 44, 'w' => 42, 'h' => 36],
                ],
                'validated_at' => $mondayMorning->copy()->addMinutes(20),
                'started_at' => $mondayMorning->copy()->addMinutes(26),
                'created_at' => $mondayMorning->copy()->addMinutes(15),
                'updated_at' => $mondayMorning->copy()->addMinutes(26),
            ],
            [
                'ticket_code' => 'PLG-SEED-006',
                'user_id' => $mahasiswa?->id,
                'cctv_id' => $cctvGku->id,
                'validated_by' => $admin?->id,
                'handled_by' => $satpam?->id,
                'source' => 'manual',
                'violation_type' => 'parkir_melintang',
                'vehicle_type' => 'motor',
                'license_plate' => 'D 3310 XZQ',
                'location' => 'Area Depan Gedung Kuliah',
                'description' => 'Motor besar parkir melintang dan kunci setang di depan jalur masuk GKU sehingga menyulitkan arus lalu lintas.',
                'evidence_image' => 'images/dummy-detections/yolo-illegal-parking-01.svg',
                'is_anonymous' => true,
                'status' => 'completed',
                'admin_note' => 'Valid. Koordinasi penindakan di depan GKU.',
                'action_taken' => 'gembok_dan_ktm',
                'completion_image' => 'images/dummy-detections/yolo-illegal-parking-01.svg',
                'completion_note' => 'Kendaraan digembok sementara dan pemilik telah diberi edukasi serta dicatat KTM oleh regu patroli.',
                'validated_at' => $wednesdayMorning->copy()->subHours(24)->addMinutes(5),
                'started_at' => $wednesdayMorning->copy()->subHours(24)->addMinutes(9),
                'completed_at' => $wednesdayMorning->copy()->subHours(24)->addMinutes(18),
                'created_at' => $wednesdayMorning->copy()->subHours(24),
                'updated_at' => $wednesdayMorning->copy()->subHours(24)->addMinutes(18),
            ],
            [
                'ticket_code' => 'PLG-SEED-007',
                'user_id' => null,
                'cctv_id' => $cctvGku->id,
                'validated_by' => $admin?->id,
                'handled_by' => $satpam?->id,
                'source' => 'iot',
                'violation_type' => 'zona_larangan',
                'vehicle_type' => 'motor',
                'license_plate' => null,
                'location' => 'Area Depan Gedung Kuliah',
                'description' => 'Deteksi jarak dekat sensor ultrasonik pada zona merah depan lobi GKU saat jam pergantian kelas.',
                'evidence_image' => null,
                'is_anonymous' => true,
                'status' => 'completed',
                'admin_note' => 'Mohon sterilisasi area depan lobi.',
                'action_taken' => 'pindah',
                'completion_image' => 'images/dummy-detections/yolo-road-obstruction-02.svg',
                'completion_note' => 'Motor berhasil dipindahkan ke area parkir resmi dan diberi teguran lisan.',
                'device_id' => 'ESP32-NODE-GKU-02',
                'sensor_distance_cm' => 19.2,
                'ml_confidence' => 93.4,
                'ml_metadata' => [
                    'sensor_type' => 'HC-SR04 Ultrasonic',
                    'threshold_cm' => 60,
                    'occupied_duration_sec' => 210,
                ],
                'validated_at' => $mondayMorning->copy()->subDays(2)->addMinutes(6),
                'started_at' => $mondayMorning->copy()->subDays(2)->addMinutes(11),
                'completed_at' => $mondayMorning->copy()->subDays(2)->addMinutes(21),
                'created_at' => $mondayMorning->copy()->subDays(2),
                'updated_at' => $mondayMorning->copy()->subDays(2)->addMinutes(21),
            ],
            [
                'ticket_code' => 'PLG-SEED-008',
                'user_id' => $dosen?->id,
                'cctv_id' => $cctvTult->id,
                'validated_by' => $admin?->id,
                'source' => 'manual',
                'violation_type' => 'lainnya',
                'vehicle_type' => 'motor',
                'license_plate' => null,
                'location' => 'Selasar Gedung TULT',
                'description' => 'Laporan duplikat atau kendaraan sudah berpindah sebelum dicek petugas.',
                'evidence_image' => 'images/dummy-detections/yolo-road-obstruction-02.svg',
                'is_anonymous' => true,
                'status' => 'rejected',
                'admin_note' => 'Berdasarkan pantauan CCTV TULT, kendaraan sudah meninggalkan lokasi dan area kembali lancar.',
                'validated_at' => $wednesdayMorning->copy()->addMinutes(40),
                'created_at' => $wednesdayMorning->copy()->addMinutes(30),
                'updated_at' => $wednesdayMorning->copy()->addMinutes(40),
            ],
        ];

        $seeded = [];
        foreach ($records as $data) {
            $violation = ParkingViolation::firstOrCreate(
                ['ticket_code' => $data['ticket_code']],
                $data
            );
            $seeded[$data['ticket_code']] = $violation;
        }

        // Seed initial unread notifications for demo
        if ($admin && isset($seeded['PLG-SEED-001'])) {
            NotificationLog::firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'type' => 'parking_violation',
                    'notifiable_type' => ParkingViolation::class,
                    'notifiable_id' => $seeded['PLG-SEED-001']->id,
                ],
                [
                    'title' => 'Pelanggaran Parkir Baru (PLG-SEED-001)',
                    'message' => 'Deteksi AI YOLOv8 (94.2%) di Area Depan Gedung Kuliah menunggu verifikasi.',
                    'is_read' => false,
                ]
            );
        }

        if ($satpam && isset($seeded['PLG-SEED-003'])) {
            NotificationLog::firstOrCreate(
                [
                    'user_id' => $satpam->id,
                    'type' => 'parking_violation',
                    'notifiable_type' => ParkingViolation::class,
                    'notifiable_id' => $seeded['PLG-SEED-003']->id,
                ],
                [
                    'title' => 'Tugas Penertiban Parkir (PLG-SEED-003)',
                    'message' => 'Pelanggaran Menghalangi Jalur Kendaraan di Parkiran Gedung FIT siap ditindak.',
                    'is_read' => false,
                ]
            );
        }

        if ($mahasiswa && isset($seeded['PLG-SEED-006'])) {
            NotificationLog::firstOrCreate(
                [
                    'user_id' => $mahasiswa->id,
                    'type' => 'parking_violation',
                    'notifiable_type' => ParkingViolation::class,
                    'notifiable_id' => $seeded['PLG-SEED-006']->id,
                ],
                [
                    'title' => 'Pelanggaran Parkir Ditertibkan (PLG-SEED-006)',
                    'message' => 'Laporan Anda di Area Depan Gedung Kuliah telah selesai ditertibkan.',
                    'is_read' => false,
                ]
            );
        }
    }
}
