<?php

namespace Tests\Feature;

use App\Models\LostFoundClaim;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LostFoundDetailAndClaimTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        $this->app['db']->purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('civitas');
            $table->string('sub_role')->nullable();
            $table->string('phone')->nullable();
            $table->string('nim_nip')->nullable();
            $table->string('avatar')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('lost_found_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_barang');
            $table->text('deskripsi');
            $table->string('lokasi_ditemukan')->nullable();
            $table->string('foto')->nullable();
            $table->string('jenis');
            $table->string('status')->default('open');
            $table->foreignId('linked_lost_id')->nullable();
            $table->timestamps();
        });

        Schema::create('lost_found_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_found_item_id')->constrained('lost_found_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('keterangan_klaim');
            $table->string('kontak_pengklaim', 50);
            $table->string('foto_bukti')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('verified_by')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_index_filter_and_show_detail_display_item_and_claims(): void
    {
        $reporter = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);
        $other = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);

        $foundItem = LostFoundItem::create([
            'user_id' => $reporter->id,
            'jenis' => 'ditemukan',
            'nama_barang' => 'Dompet Kulit Coklat',
            'deskripsi' => 'Berisi kartu mahasiswa atas nama Budi',
            'lokasi_ditemukan' => 'Kantin Gedung A',
            'status' => 'open',
        ]);

        LostFoundItem::create([
            'user_id' => $reporter->id,
            'jenis' => 'hilang',
            'nama_barang' => 'Kunci Motor Honda',
            'deskripsi' => 'Gantungan merah',
            'lokasi_ditemukan' => 'Parkiran TULT',
            'status' => 'open',
        ]);

        $this->actingAs($other);

        $indexResp = $this->get(route('lost-found.index', ['jenis' => 'ditemukan', 'search' => 'Dompet']));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Dompet Kulit Coklat');
        $indexResp->assertDontSee('Kunci Motor Honda');

        $showResp = $this->get(route('lost-found.show', $foundItem));
        $showResp->assertStatus(200);
        $showResp->assertSee('Dompet Kulit Coklat');
        $showResp->assertSee('Kantin Gedung A');
        $showResp->assertSee('Ajukan Klaim Barang');
    }

    public function test_user_can_submit_claim_and_satpam_can_verify_and_approve(): void
    {
        $reporter = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);
        $claimant = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);
        $otherClaimant = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);
        $satpam = User::factory()->create(['email_verified_at' => now(), 'role' => 'satpam']);

        $item = LostFoundItem::create([
            'user_id' => $reporter->id,
            'jenis' => 'ditemukan',
            'nama_barang' => 'Tumbler Corkcicle Hitam',
            'deskripsi' => 'Ada stiker Telkom di bagian bawah',
            'lokasi_ditemukan' => 'Ruang Baca TULT',
            'status' => 'open',
        ]);

        // Reporter cannot claim own report
        $this->actingAs($reporter);
        $selfResp = $this->post(route('lost-found.claims.store', $item), [
            'keterangan_klaim' => 'Ini barang saya sendiri',
            'kontak_pengklaim' => '081234567890',
        ]);
        $selfResp->assertSessionHas('error');

        // Two users submit claims
        $this->actingAs($claimant);
        $claimResp = $this->post(route('lost-found.claims.store', $item), [
            'keterangan_klaim' => 'Tumbler hitam doff ada lecet kecil dan stiker putih',
            'kontak_pengklaim' => '081111111111',
        ]);
        $claimResp->assertSessionHas('success');

        $this->actingAs($otherClaimant);
        $this->post(route('lost-found.claims.store', $item), [
            'keterangan_klaim' => 'Kemungkinan milik saya yang tertinggal kemarin',
            'kontak_pengklaim' => '082222222222',
        ])->assertSessionHas('success');

        $claim1 = LostFoundClaim::where('user_id', $claimant->id)->firstOrFail();
        $claim2 = LostFoundClaim::where('user_id', $otherClaimant->id)->firstOrFail();

        // Privacy check on Web: unauthorized user (claimant/other) CANNOT see claim details or list
        $this->actingAs($otherClaimant);
        $privateShow = $this->get(route('lost-found.show', $item));
        $privateShow->assertStatus(200);
        $privateShow->assertDontSee('Tumbler hitam doff ada lecet kecil dan stiker putih');
        $privateShow->assertDontSee('081111111111');
        $privateShow->assertDontSee('Riwayat Pengajuan Klaim');
        $privateShow->assertSee('bersifat');

        // Index should not leak claims count badge to unauthorized user
        $privateIndex = $this->get(route('lost-found.index'));
        $privateIndex->assertStatus(200);
        $privateIndex->assertDontSee('2 Klaim');

        // Reporter, Satpam, and Admin CAN see all claim details
        foreach ([$reporter, $satpam] as $authorizedViewer) {
            $this->actingAs($authorizedViewer);
            $authShow = $this->get(route('lost-found.show', $item));
            $authShow->assertStatus(200);
            $authShow->assertSee('Riwayat Pengajuan Klaim (2)');
            $authShow->assertSee('Tumbler hitam doff ada lecet kecil dan stiker putih');
            $authShow->assertSee('081111111111');
        }

        // Unauthorized third party cannot verify
        $this->actingAs($otherClaimant);
        $this->patch(route('lost-found.claims.verify', $claim1), ['action' => 'approve'])
            ->assertStatus(403);

        // Satpam approves claim1 -> item becomes claimed, claim2 auto-rejected
        $this->actingAs($satpam);
        $this->patch(route('lost-found.claims.verify', $claim1), [
            'action' => 'approve',
            'catatan_verifikasi' => 'Ciri fisik sesuai setelah dicek.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('lost_found_claims', [
            'id' => $claim1->id,
            'status' => 'approved',
            'verified_by' => $satpam->id,
        ]);
        $this->assertDatabaseHas('lost_found_claims', [
            'id' => $claim2->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('lost_found_items', [
            'id' => $item->id,
            'status' => 'claimed',
        ]);

        // Reporter or Satpam marks item resolved
        $this->actingAs($reporter);
        $this->put(route('lost-found.update', $item))->assertStatus(302);
        $this->assertDatabaseHas('lost_found_items', [
            'id' => $item->id,
            'status' => 'resolved',
        ]);
    }

    public function test_api_detail_and_claim_endpoints_work_correctly(): void
    {
        $reporter = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);
        $claimant = User::factory()->create(['email_verified_at' => now(), 'role' => 'civitas']);
        $admin = User::factory()->create(['email_verified_at' => now(), 'role' => 'admin']);

        $item = LostFoundItem::create([
            'user_id' => $reporter->id,
            'jenis' => 'hilang',
            'nama_barang' => 'Kacamata Minus',
            'deskripsi' => 'Frame hitam tipis',
            'lokasi_ditemukan' => 'GKU Lantai 3',
            'status' => 'open',
        ]);

        $this->actingAs($claimant, 'sanctum');
        $storeRes = $this->postJson("/api/v1/lost-found/{$item->id}/claims", [
            'keterangan_klaim' => 'Saya menemukan kacamata frame hitam di kursi belakang GKU',
            'kontak_pengklaim' => '085555555555',
        ]);
        $storeRes->assertStatus(201)->assertJsonPath('success', true);

        $detailRes = $this->getJson("/api/v1/lost-found/{$item->id}");
        $detailRes->assertStatus(200)->assertJsonCount(0, 'data.claims');

        // Unauthorized user gets 403 on GET claims endpoint
        $this->getJson("/api/v1/lost-found/{$item->id}/claims")->assertStatus(403);

        // Reporter, Admin, and Satpam can view claims in API detail & claims endpoints
        $this->actingAs($reporter, 'sanctum');
        $this->getJson("/api/v1/lost-found/{$item->id}")->assertStatus(200)->assertJsonCount(1, 'data.claims');
        $this->getJson("/api/v1/lost-found/{$item->id}/claims")->assertStatus(200)->assertJsonCount(1, 'data');

        $claimId = $storeRes->json('data.id');

        $this->actingAs($admin, 'sanctum');
        $this->getJson("/api/v1/lost-found/{$item->id}/claims")->assertStatus(200)->assertJsonCount(1, 'data');
        $rejectRes = $this->patchJson("/api/v1/lost-found/claims/{$claimId}/verify", [
            'action' => 'reject',
            'catatan_verifikasi' => 'Bentuk frame berbeda setelah dikonfirmasi.',
        ]);
        $rejectRes->assertStatus(200)->assertJsonPath('data.status', 'rejected');

        // Item remains open because claim was rejected
        $this->assertDatabaseHas('lost_found_items', [
            'id' => $item->id,
            'status' => 'open',
        ]);
    }
}
