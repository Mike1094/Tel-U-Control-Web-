<?php

namespace Tests\Feature;

use App\Models\Cctv;
use App\Models\NotificationLog;
use App\Models\ParkingViolation;
use App\Models\User;
use Database\Seeders\ParkingViolationSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParkingViolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_12_26_200159_create_reports_table.php',
            'database/migrations/2025_12_26_200200_create_gates_table.php',
            'database/migrations/2025_12_26_200200_create_lost_found_items_table.php',
            'database/migrations/2025_12_26_200200_create_traffic_updates_table.php',
            'database/migrations/2026_01_07_124531_create_personal_access_tokens_table.php',
            'database/migrations/2026_01_07_140000_create_cctvs_table.php',
            'database/migrations/2026_01_07_140100_add_sub_role_to_users_table.php',
            'database/migrations/2026_01_07_140200_create_notifications_log_table.php',
            'database/migrations/2026_01_09_200000_add_last_updated_by_to_gates_table.php',
            'database/migrations/2026_12_02_000001_create_parking_violations_table.php',
        ];

        foreach ($migrations as $path) {
            Artisan::call('migrate', ['--path' => $path, '--force' => true]);
        }
    }

    private function fakePngFile(string $name): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function createUsers(): array
    {
        return [
            'admin' => User::factory()->create(['name' => 'Admin TelU', 'role' => 'admin']),
            'satpam1' => User::factory()->create(['name' => 'Satpam Satu', 'role' => 'satpam']),
            'satpam2' => User::factory()->create(['name' => 'Satpam Dua', 'role' => 'satpam']),
            'civitas1' => User::factory()->create(['name' => 'Budi Mahasiswa', 'role' => 'civitas']),
            'civitas2' => User::factory()->create(['name' => 'Siti Mahasiswa', 'role' => 'civitas']),
            'warga' => User::factory()->create(['name' => 'Warga Sekitar', 'role' => 'warga']),
        ];
    }

    public function test_role_access_control_on_web_and_api_and_sidebar(): void
    {
        $users = $this->createUsers();

        // Warga gets 403 on web & API, and sidebar hides Pelanggaran Parkir
        $this->actingAs($users['warga'])
            ->get(route('parking-violations.index'))
            ->assertStatus(403);

        $this->actingAs($users['warga'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pelanggaran Parkir');

        Sanctum::actingAs($users['warga']);
        $this->getJson('/api/v1/parking-violations')->assertStatus(403);
        $this->postJson('/api/v1/parking-violations', [])->assertStatus(403);

        // Warga gets 403 on create/store too
        $this->actingAs($users['warga'])->get(route('parking-violations.create'))->assertStatus(403);
        $this->actingAs($users['warga'])->post(route('parking-violations.store'), [])->assertStatus(403);

        // Civitas, Admin, Satpam can all access create form (anonymous toggle shown only to Civitas)
        $this->actingAs($users['civitas1'])
            ->get(route('parking-violations.create'))
            ->assertOk()
            ->assertSee('Laporkan Secara Anonim');

        $this->actingAs($users['admin'])
            ->get(route('parking-violations.create'))
            ->assertOk()
            ->assertDontSee('Laporkan Secara Anonim');

        $this->actingAs($users['satpam1'])
            ->get(route('parking-violations.create'))
            ->assertOk()
            ->assertDontSee('Laporkan Secara Anonim');

        // Civitas, Admin, Satpam can access index (+ Laporkan Pelanggaran CTA) & dashboard sidebar
        $this->actingAs($users['civitas1'])
            ->get(route('parking-violations.index'))
            ->assertOk()
            ->assertSee('btn-create-parking-violation');
        $this->actingAs($users['admin'])
            ->get(route('parking-violations.index'))
            ->assertOk()
            ->assertSee('btn-create-parking-violation');
        $this->actingAs($users['satpam1'])
            ->get(route('parking-violations.index'))
            ->assertOk()
            ->assertSee('btn-create-parking-violation');

        $this->actingAs($users['admin'])->get(route('dashboard'))->assertOk()->assertSee('Pelanggaran Parkir');
        $this->actingAs($users['satpam1'])->get(route('dashboard'))->assertOk()->assertSee('Pelanggaran Parkir');
        $this->actingAs($users['civitas1'])->get(route('dashboard'))->assertOk()->assertSee('Pelanggaran Parkir');
    }

    public function test_civitas_manual_report_requires_evidence_image_and_notifies_admin(): void
    {
        Storage::fake('public');
        $users = $this->createUsers();

        // Missing image fails validation
        $this->actingAs($users['civitas1'])
            ->post(route('parking-violations.store'), [
                'location' => 'Area Depan Gedung Kuliah',
                'violation_type' => 'parkir_melintang',
                'vehicle_type' => 'motor',
                'description' => 'Motor parkir melintang menghalangi jalan.',
            ])
            ->assertSessionHasErrors('evidence_image');

        // Valid upload succeeds
        $file = $this->fakePngFile('pelanggaran.png');
        $response = $this->actingAs($users['civitas1'])
            ->post(route('parking-violations.store'), [
                'location' => 'Area Depan Gedung Kuliah',
                'violation_type' => 'parkir_melintang',
                'vehicle_type' => 'motor',
                'license_plate' => 'D 9999 TEL',
                'description' => 'Motor parkir melintang menghalangi jalan.',
                'evidence_image' => $file,
                'is_anonymous' => '1',
            ]);

        $violation = ParkingViolation::first();
        $this->assertNotNull($violation);
        $response->assertRedirect(route('parking-violations.show', $violation));
        $this->assertSame('pending', $violation->status);
        $this->assertNull($violation->validated_by);
        $this->assertNull($violation->handled_by);
        $this->assertTrue($violation->is_anonymous);
        Storage::disk('public')->assertExists($violation->evidence_image);

        // Admin received notification
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $users['admin']->id,
            'type' => 'parking_violation',
            'notifiable_id' => $violation->id,
        ]);
    }

    public function test_admin_and_satpam_manual_reports_set_initial_status_ownership_and_notifications(): void
    {
        Storage::fake('public');
        $users = $this->createUsers();

        // 1. Admin creates report -> auto-validated, validated_by filled, is_anonymous forced false
        $adminResponse = $this->actingAs($users['admin'])
            ->post(route('parking-violations.store'), [
                'location' => 'Area Depan Gedung Kuliah',
                'violation_type' => 'parkir_ganda',
                'vehicle_type' => 'mobil',
                'license_plate' => 'D 1111 ADM',
                'description' => 'Temuan patroli CCTV Admin, mobil parkir ganda.',
                'evidence_image' => $this->fakePngFile('admin-report.png'),
                'is_anonymous' => '1',
            ]);

        $adminViolation = ParkingViolation::where('user_id', $users['admin']->id)->latest('id')->first();
        $this->assertNotNull($adminViolation);
        $adminResponse->assertRedirect(route('parking-violations.show', $adminViolation));
        $this->assertSame('validated', $adminViolation->status);
        $this->assertSame($users['admin']->id, $adminViolation->validated_by);
        $this->assertNotNull($adminViolation->validated_at);
        $this->assertNull($adminViolation->handled_by);
        $this->assertFalse($adminViolation->is_anonymous);
        $this->assertSame('Laporan Admin', $adminViolation->source_badge_label);
        Storage::disk('public')->assertExists($adminViolation->evidence_image);

        // Satpam notified, Admin not self-notified
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $users['satpam1']->id,
            'type' => 'parking_violation',
            'notifiable_id' => $adminViolation->id,
        ]);
        $this->assertDatabaseMissing('notification_logs', [
            'user_id' => $users['admin']->id,
            'notifiable_id' => $adminViolation->id,
        ]);

        // 2. Satpam creates report -> auto in_progress, handled_by filled, is_anonymous forced false
        $satpamResponse = $this->actingAs($users['satpam1'])
            ->post(route('parking-violations.store'), [
                'location' => 'Selasar Gedung TULT',
                'violation_type' => 'zona_larangan',
                'vehicle_type' => 'motor',
                'license_plate' => 'D 2222 STP',
                'description' => 'Temuan langsung patroli Satpam di selasar TULT.',
                'evidence_image' => $this->fakePngFile('satpam-report.png'),
                'is_anonymous' => '1',
            ]);

        $satpamViolation = ParkingViolation::where('user_id', $users['satpam1']->id)->latest('id')->first();
        $this->assertNotNull($satpamViolation);
        $satpamResponse->assertRedirect(route('parking-violations.show', $satpamViolation));
        $this->assertSame('in_progress', $satpamViolation->status);
        $this->assertSame($users['satpam1']->id, $satpamViolation->handled_by);
        $this->assertNotNull($satpamViolation->started_at);
        $this->assertNull($satpamViolation->validated_by);
        $this->assertFalse($satpamViolation->is_anonymous);
        $this->assertSame('Laporan Satpam', $satpamViolation->source_badge_label);
        Storage::disk('public')->assertExists($satpamViolation->evidence_image);

        // Admin notified, Satpam1 not self-notified
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $users['admin']->id,
            'type' => 'parking_violation',
            'notifiable_id' => $satpamViolation->id,
        ]);
        $this->assertDatabaseMissing('notification_logs', [
            'user_id' => $users['satpam1']->id,
            'notifiable_id' => $satpamViolation->id,
        ]);

        // Show page renders completion action panel directly for owning Satpam
        $this->actingAs($users['satpam1'])
            ->get(route('parking-violations.show', $satpamViolation))
            ->assertOk()
            ->assertSee('btn-complete-violation')
            ->assertSee('Laporan Satpam');

        // 3. REST API parity checks across Civitas, Admin, Satpam
        Sanctum::actingAs($users['civitas1']);
        $apiCivitas = $this->postJson('/api/v1/parking-violations', [
            'location' => 'Parkiran FIT',
            'violation_type' => 'parkir_melintang',
            'vehicle_type' => 'motor',
            'description' => 'Laporan API Civitas.',
            'evidence_image' => $this->fakePngFile('api-civitas.png'),
            'is_anonymous' => true,
        ])->assertStatus(201);
        $apiCivitas->assertJsonPath('data.status', 'pending');
        $apiCivitas->assertJsonPath('data.is_anonymous', true);
        $apiCivitas->assertJsonPath('data.source_label', 'Laporan Civitas');

        Sanctum::actingAs($users['admin']);
        $apiAdmin = $this->postJson('/api/v1/parking-violations', [
            'location' => 'Gerbang Utama',
            'violation_type' => 'menghalangi_jalur',
            'vehicle_type' => 'mobil',
            'description' => 'Laporan API Admin.',
            'evidence_image' => $this->fakePngFile('api-admin.png'),
            'is_anonymous' => true,
        ])->assertStatus(201);
        $apiAdmin->assertJsonPath('data.status', 'validated');
        $apiAdmin->assertJsonPath('data.is_anonymous', false);
        $apiAdmin->assertJsonPath('data.source_label', 'Laporan Admin');
        $apiAdmin->assertJsonPath('data.validator.id', $users['admin']->id);

        Sanctum::actingAs($users['satpam1']);
        $apiSatpam = $this->postJson('/api/v1/parking-violations', [
            'location' => 'Area Kantin',
            'violation_type' => 'zona_larangan',
            'vehicle_type' => 'motor',
            'description' => 'Laporan API Satpam.',
            'evidence_image' => $this->fakePngFile('api-satpam.png'),
            'is_anonymous' => true,
        ])->assertStatus(201);
        $apiSatpam->assertJsonPath('data.status', 'in_progress');
        $apiSatpam->assertJsonPath('data.is_anonymous', false);
        $apiSatpam->assertJsonPath('data.source_label', 'Laporan Satpam');
        $apiSatpam->assertJsonPath('data.handler.id', $users['satpam1']->id);
    }

    public function test_full_lifecycle_anonymity_and_atomic_satpam_claim(): void
    {
        Storage::fake('public');
        $users = $this->createUsers();

        $violation = ParkingViolation::create([
            'ticket_code' => 'PLG-TEST-001',
            'user_id' => $users['civitas1']->id,
            'source' => 'manual',
            'violation_type' => 'parkir_melintang',
            'vehicle_type' => 'motor',
            'location' => 'Parkiran Gedung FIT',
            'description' => 'Menghalangi jalur keluar.',
            'evidence_image' => 'images/dummy-detections/yolo-illegal-parking-01.svg',
            'is_anonymous' => true,
            'status' => 'pending',
        ]);

        // Admin sees real reporter name
        $this->actingAs($users['admin'])
            ->get(route('parking-violations.show', $violation))
            ->assertOk()
            ->assertSee('Budi Mahasiswa');

        // Admin validates report
        $this->actingAs($users['admin'])
            ->patch(route('parking-violations.validate', $violation), [
                'decision' => 'validated',
                'admin_note' => 'Mohon segera ditertibkan.',
            ])
            ->assertRedirect();

        $violation->refresh();
        $this->assertSame('validated', $violation->status);

        // Both Satpam & Civitas1 get notification
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $users['satpam1']->id,
            'notifiable_id' => $violation->id,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $users['civitas1']->id,
            'notifiable_id' => $violation->id,
        ]);

        // Satpam & other Civitas NEVER see reporter name on Web or API
        $this->actingAs($users['satpam1'])
            ->get(route('parking-violations.show', $violation))
            ->assertOk()
            ->assertDontSee('Budi Mahasiswa')
            ->assertSee('Civitas (Anonim)');

        $this->actingAs($users['civitas2'])
            ->get(route('parking-violations.show', $violation))
            ->assertOk()
            ->assertDontSee('Budi Mahasiswa')
            ->assertSee('Civitas (Anonim)');

        Sanctum::actingAs($users['satpam1']);
        $apiResponse = $this->getJson("/api/v1/parking-violations/{$violation->id}")
            ->assertOk()
            ->assertJsonMissing(['name' => 'Budi Mahasiswa']);
        $this->assertArrayNotHasKey('reporter', $apiResponse->json('data'));
        $this->assertArrayNotHasKey('user_id', $apiResponse->json('data'));

        // Satpam 1 claims task atomically
        $this->actingAs($users['satpam1'])
            ->patch(route('parking-violations.take', $violation))
            ->assertRedirect();

        $violation->refresh();
        $this->assertSame('in_progress', $violation->status);
        $this->assertSame($users['satpam1']->id, $violation->handled_by);

        // Satpam 2 tries to claim same ticket and is blocked gracefully
        $this->actingAs($users['satpam2'])
            ->patch(route('parking-violations.take', $violation))
            ->assertSessionHas('error');

        // Satpam 1 completes task with action_taken & completion_image
        $completionFile = $this->fakePngFile('selesai.png');
        $this->actingAs($users['satpam1'])
            ->post(route('parking-violations.complete', $violation), [
                'action_taken' => 'gembok_dan_ktm',
                'completion_image' => $completionFile,
                'completion_note' => 'Sudah ditindak dan dicatat KTM.',
            ])
            ->assertRedirect();

        $violation->refresh();
        $this->assertSame('completed', $violation->status);
        $this->assertSame('gembok_dan_ktm', $violation->action_taken);
        Storage::disk('public')->assertExists($violation->completion_image);
    }

    public function test_admin_simulation_iot_api_ingest_seeder_and_notifications(): void
    {
        $users = $this->createUsers();
        $cctv = Cctv::create([
            'name' => 'CCTV Area Depan Gedung Kuliah',
            'location' => 'GKU',
            'status' => 'online',
        ]);

        // Run ParkingViolationSeeder (idempotent)
        $this->seed(ParkingViolationSeeder::class);
        $this->seed(ParkingViolationSeeder::class);
        $this->assertSame(8, ParkingViolation::count());

        // Admin YOLOv8 simulation
        $this->actingAs($users['admin'])
            ->post(route('parking-violations.simulate'), [
                'mode' => 'ml_cctv',
                'preset' => 'yolo_illegal_parking',
                'cctv_id' => $cctv->id,
            ])
            ->assertRedirect();

        $mlViolation = ParkingViolation::where('source', 'ml_cctv')->latest('id')->first();
        $this->assertNotNull($mlViolation);
        $this->assertSame('pending', $mlViolation->status);
        $this->assertSame(94.2, $mlViolation->ml_confidence);

        // Admin sees predictive analytics widget & YOLOv8 badge
        $this->actingAs($users['admin'])
            ->get(route('parking-violations.index'))
            ->assertOk()
            ->assertSee('AI Detection - YOLOv8')
            ->assertSee('Prediksi Jam Rawan Parkir Liar');

        // Civitas does NOT see predictive analytics widget
        $this->actingAs($users['civitas1'])
            ->get(route('parking-violations.index'))
            ->assertOk()
            ->assertDontSee('Prediksi Jam Rawan Parkir Liar');

        // IoT API endpoint rejects invalid key and accepts valid key
        $this->postJson('/api/v1/iot/parking-violations', [
            'source' => 'iot',
            'location' => 'GKU',
        ], ['X-Device-Api-Key' => 'wrong-key'])
            ->assertStatus(401);

        $this->postJson('/api/v1/iot/parking-violations', [
            'source' => 'iot',
            'location' => 'Selasar TULT',
            'device_id' => 'ESP32-NODE-TULT-01',
            'sensor_distance_cm' => 21.4,
            'ml_confidence' => 93.0,
        ], ['X-Device-Api-Key' => config('services.iot_ml.api_key')])
            ->assertStatus(201);

        $this->assertDatabaseHas('parking_violations', [
            'source' => 'iot',
            'device_id' => 'ESP32-NODE-TULT-01',
            'status' => 'pending',
        ]);

        // Notification polling & mark as read
        $poll = $this->actingAs($users['admin'])
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonStructure(['unread_count', 'notifications']);
        $this->assertGreaterThan(0, $poll->json('unread_count'));

        $notif = NotificationLog::where('user_id', $users['admin']->id)->first();
        $this->actingAs($users['admin'])
            ->postJson(route('notifications.read', $notif))
            ->assertOk();
        $this->assertTrue($notif->fresh()->is_read);
    }
}
