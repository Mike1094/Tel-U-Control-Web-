<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Data dummy 20 laporan kerusakan fasilitas Telkom University
     * (masing-masing 5 laporan untuk status pending, validated, in_progress, completed).
     *
     * @return array<int, array{title: string, description: string, location: string, status: string, feedback: ?string, minutes_ago: int}>
     */
    private function getDummyReports(): array
    {
        return [
            // =================================================================
            // 5 Laporan Status: pending (Menunggu Validasi)
            // =================================================================
            [
                'title' => 'Korsleting Stop Kontak & Percikan Api Lab Jaringan',
                'description' => 'Terjadi korsleting listrik disertai percikan api kecil dan bau kabel terbakar pada stop kontak meja praktikum.',
                'location' => 'Gedung TULT Lantai 6 R. TULT-0604',
                'status' => 'pending',
                'feedback' => null,
                'minutes_ago' => 35,
            ],
            [
                'title' => 'AC Mati Total Ruang Kuliah Besar GKU',
                'description' => 'Dua unit pendingin ruangan (AC mati total) saat kelas berlangsung sehingga suhu ruangan sangat panas dan pengap.',
                'location' => 'Gedung Kuliah Umum (GKU) R. KU2.02.07',
                'status' => 'pending',
                'feedback' => null,
                'minutes_ago' => 95,
            ],
            [
                'title' => 'Pipa Wastafel Bocor & Genangan Toilet Lantai 2',
                'description' => 'Pipa pembuangan di bawah wastafel mengalami bocor dan menimbulkan genangan air di lantai toilet mahasiswa.',
                'location' => 'Gedung Fakultas Ilmu Terapan (FIT) Lt. 2',
                'status' => 'pending',
                'feedback' => null,
                'minutes_ago' => 180,
            ],
            [
                'title' => 'Plafon Koridor Retak & Cat Dinding Mengelupas',
                'description' => 'Permukaan plafon koridor terlihat retak ringan dan cat dinding mengelupas pada sudut dekat tangga.',
                'location' => 'Gedung Manterawu Lantai 2 Sayap Selatan',
                'status' => 'pending',
                'feedback' => null,
                'minutes_ago' => 310,
            ],
            [
                'title' => 'Proyektor Mati Total & Kabel Listrik Terkelupas',
                'description' => 'Proyektor gantung di ruang kuliah mati total dan ditemukan isolasi kabel daya yang mulai terkelupas.',
                'location' => 'Gedung Tokong Nanas (GKU) R. KU3.04.01',
                'status' => 'pending',
                'feedback' => null,
                'minutes_ago' => 460,
            ],

            // =================================================================
            // 5 Laporan Status: validated (Tervalidasi Admin)
            // =================================================================
            [
                'title' => 'Panel MCB Koridor Bau Hangus & Listrik Padam',
                'description' => 'Panel MCB utama tercium bau hangus menyengat dan menyebabkan aliran listrik sebagian ruang kelas padam.',
                'location' => 'Gedung Cacuk Lantai 3 (Koridor Utara)',
                'status' => 'validated',
                'feedback' => 'Laporan tervalidasi oleh Admin. Tim teknisi listrik siaga dijadwalkan melakukan pengamanan panel.',
                'minutes_ago' => 110,
            ],
            [
                'title' => 'AC Ruang Ujian Tidak Dingin & Suhu Panas',
                'description' => 'Pendingin ruangan hanya mengeluarkan angin dan suhu ruangan terasa panas menjelang jadwal ujian tengah semester.',
                'location' => 'Gedung FKB Lantai 2 R. FKB-203',
                'status' => 'validated',
                'feedback' => 'Validasi selesai. Unit pendingin masuk antrean pengecekan freon dan kompresor hari ini.',
                'minutes_ago' => 240,
            ],
            [
                'title' => 'Saluran Toilet Pria Mampet & Air Meluap',
                'description' => 'Saluran pembuangan kloset dan lantai toilet pria mampet total sehingga air kotor meluap ke area wastafel.',
                'location' => 'Gedung Fakultas Ekonomi & Bisnis (FEB) Lt. 1',
                'status' => 'validated',
                'feedback' => 'Laporan tervalidasi. Petugas sanitasi telah diteruskan ke daftar prioritas penanganan.',
                'minutes_ago' => 390,
            ],
            [
                'title' => 'Kunci Pintu Ruang Praktikum Macet Sulit Dibuka',
                'description' => 'Silinder kunci pintu kayu ruang praktikum macet dan handle pintu longgar saat dibuka maupun dikunci.',
                'location' => 'Lab Telekomunikasi Gedung N Lt. 1',
                'status' => 'validated',
                'feedback' => 'Tervalidasi. Penggantian silinder kunci masuk jadwal perbaikan teknisi sipil.',
                'minutes_ago' => 540,
            ],
            [
                'title' => 'Engsel Pintu Ruang Diskusi Berderit Ringan',
                'description' => 'Engsel pintu kaca dan kusen kayu berderit saat dibuka sehingga membutuhkan pelumasan dan penyetelan rutin.',
                'location' => 'Perpustakaan Open Library Lt. 3',
                'status' => 'validated',
                'feedback' => 'Laporan diterima dan masuk antrean pemeliharaan berkala Direktorat Aset.',
                'minutes_ago' => 700,
            ],

            // =================================================================
            // 5 Laporan Status: in_progress (Proses Penanganan)
            // =================================================================
            [
                'title' => 'Pipa Utama Air Pecah Menyebabkan Banjir Selasar',
                'description' => 'Pipa utama suplai air bersih pecah di balik dinding sehingga terjadi banjir di selasar depan ruang administrasi.',
                'location' => 'Gedung TULT Lantai 1 (Lobby Timur)',
                'status' => 'in_progress',
                'feedback' => 'Katup utama telah diamankan Satpam; teknisi pipa sedang mengganti sambungan pipa yang pecah.',
                'minutes_ago' => 75,
            ],
            [
                'title' => 'Blower AC Bocor Deras Menetes ke Meja Dosen',
                'description' => 'Unit AC ruangan mengalami bocor deras pada selang drainase dan air menetes mengenai area meja dosen.',
                'location' => 'Gedung Kuliah Umum (GKU) R. KU1.04.03',
                'status' => 'in_progress',
                'feedback' => 'Teknisi HVAC sedang membersihkan saluran pembuangan AC dan memeriksa evaporator.',
                'minutes_ago' => 210,
            ],
            [
                'title' => 'Lampu Koridor Berkedip Redup di Tangga Darurat',
                'description' => 'Tiga buah lampu LED koridor tangga darurat berkedip dan redup sehingga pencahayaan malam hari kurang optimal.',
                'location' => 'Gedung FIT Lantai 3 (Tangga Barat)',
                'status' => 'in_progress',
                'feedback' => 'Teknisi kelistrikan sedang melakukan penggantian ballast dan unit lampu LED.',
                'minutes_ago' => 420,
            ],
            [
                'title' => 'Kaca Jendela Ruang Kelas Retak & Rawan Pecah',
                'description' => 'Daun jendela lantai empat mengalami kaca retak memanjang akibat benturan angin dan berisiko pecah jika digeser.',
                'location' => 'Gedung Manterawu Lantai 4 R. M402',
                'status' => 'in_progress',
                'feedback' => 'Area jendela telah diberi pembatas aman; proses pengukuran dan pemasangan kaca baru berlangsung.',
                'minutes_ago' => 640,
            ],
            [
                'title' => 'Keran Air Tempat Wudhu Menetes Terus-Menerus',
                'description' => 'Dua keran air di area wudhu putra tidak dapat tertutup rapat dan air terus menetes memboroskan air.',
                'location' => 'Masjid Syamsul Ulum Area Wudhu Putra',
                'status' => 'in_progress',
                'feedback' => 'Petugas utilitas sedang melakukan penggantian seal karet dan kepala keran baru.',
                'minutes_ago' => 920,
            ],

            // =================================================================
            // 5 Laporan Status: completed (Selesai Diperbaiki)
            // =================================================================
            [
                'title' => 'Saklar Lampu Kelas Korslet & Sudah Diganti Baru',
                'description' => 'Saklar lampu utama kelas sempat mengeluarkan percikan saat ditekan dan kabel terminal terlihat gosong.',
                'location' => 'Gedung Cacuk Lantai 2 R. C205',
                'status' => 'completed',
                'feedback' => 'Saklar dan kabel penghubung telah diganti komponen baru serta diuji kelistrikannya dalam kondisi aman.',
                'minutes_ago' => 1320,
            ],
            [
                'title' => 'Pengisian Freon & Pembersihan Kompresor AC Kelas',
                'description' => 'Kinerja AC ruang kuliah menurun drastis sehingga suhu tidak dingin saat perkuliahan siang hari.',
                'location' => 'Gedung TULT Lantai 8 R. TULT-0802',
                'status' => 'completed',
                'feedback' => 'Pencucian filter indoor, pengecekan kompresor, dan pengisian freon selesai dikerjakan.',
                'minutes_ago' => 1850,
            ],
            [
                'title' => 'Perbaikan Kloset Tersumbat Ringan Toilet Wanita',
                'description' => 'Aliran pembilasan pada salah satu bilik toilet wanita berjalan lambat akibat penyumbatan saluran ringan.',
                'location' => 'Gedung FKB Lantai 1 (Sayap Barat)',
                'status' => 'completed',
                'feedback' => 'Saluran pembuangan telah dibersihkan dan aliran pembilasan kloset kembali normal.',
                'minutes_ago' => 2500,
            ],
            [
                'title' => 'Perbaikan Kursi Kuliah Patah & Meja Goyang',
                'description' => 'Sebanyak empat unit kursi kuliah mengalami baut sandaran lepas/patah dan satu meja dosen goyang.',
                'location' => 'Gedung Kuliah Umum (GKU) R. KU1.01.08',
                'status' => 'completed',
                'feedback' => 'Seluruh baut pengikat kursi dan kaki meja telah dikencangkan serta unit yang patah sudah diganti.',
                'minutes_ago' => 3300,
            ],
            [
                'title' => 'Pengecatan Ulang Dinding Terkelupas Area Baca',
                'description' => 'Lapisan cat dinding bagian bawah area baca asrama mengelupas akibat kelembapan ringan.',
                'location' => 'Asrama Putra Gedung B Lantai 1',
                'status' => 'completed',
                'feedback' => 'Permukaan dinding telah didempul dan dicat ulang menggunakan cat pelapis anti-lembap.',
                'minutes_ago' => 4200,
            ],
        ];
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = Carbon::now();

        $userIds = DB::table('users')
            ->where('role', 'civitas')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if (empty($userIds)) {
            $userIds = DB::table('users')->orderBy('id')->pluck('id')->all();
        }

        if (empty($userIds)) {
            $userIds = [
                DB::table('users')->insertGetId([
                    'name' => 'Civitas Pelapor',
                    'email' => 'civitas.pelapor@telkom.id',
                    'password' => Hash::make('password'),
                    'role' => 'civitas',
                    'sub_role' => 'mahasiswa',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
            ];
        }

        foreach ($this->getDummyReports() as $index => $item) {
            $exists = DB::table('reports')
                ->where('title', $item['title'])
                ->exists();

            if ($exists) {
                continue;
            }

            $createdAt = $now->copy()->subMinutes($item['minutes_ago']);
            $updatedAt = $now->copy()->subMinutes(max(5, intdiv($item['minutes_ago'], 2)));

            DB::table('reports')->insert([
                'user_id' => $userIds[$index % count($userIds)],
                'title' => $item['title'],
                'description' => $item['description'],
                'location' => $item['location'],
                'image' => null,
                'status' => $item['status'],
                'feedback' => $item['feedback'],
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $titles = array_column($this->getDummyReports(), 'title');
        DB::table('reports')->whereIn('title', $titles)->delete();
    }
};
