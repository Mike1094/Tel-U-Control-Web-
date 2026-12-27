<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ambang Batas & Batas Hasil Rekomendasi
    |--------------------------------------------------------------------------
    */
    'threshold' => (float) env('LOST_FOUND_ML_THRESHOLD', 0.25),
    'max_recommendations' => (int) env('LOST_FOUND_ML_MAX_RESULTS', 5),
    'top_terms_limit' => 5,
    'min_token_length' => 2,

    /*
    |--------------------------------------------------------------------------
    | Status Laporan Aktif yang Dilibatkan dalam Pencocokan
    |--------------------------------------------------------------------------
    */
    'active_statuses' => ['open', 'pending', 'claimed'],

    /*
    |--------------------------------------------------------------------------
    | Label Tingkat Kemiripan (Cosine Similarity 0.0 - 1.0)
    |--------------------------------------------------------------------------
    */
    'levels' => [
        'sangat_mirip_min' => 0.60,
        'cukup_mirip_min' => 0.35,
    ],

    /*
    |--------------------------------------------------------------------------
    | Normalisasi Kata / Sinonim Umum Barang Hilang & Temuan (ID & EN)
    |--------------------------------------------------------------------------
    */
    'synonyms' => [
        'coklat' => 'cokelat',
        'hp' => 'handphone',
        'hape' => 'handphone',
        'smartphone' => 'handphone',
        'ponsel' => 'handphone',
        'cellphone' => 'handphone',
        'phone' => 'handphone',
        'fd' => 'flashdisk',
        'flashdrive' => 'flashdisk',
        'usb' => 'flashdisk',
        'tws' => 'earphone',
        'earbuds' => 'earphone',
        'headset' => 'earphone',
        'ransel' => 'tas',
        'backpack' => 'tas',
        'bag' => 'tas',
        'wallet' => 'dompet',
        'key' => 'kunci',
        'keys' => 'kunci',
        'glasses' => 'kacamata',
        'watch' => 'jam',
        'bottle' => 'botol',
        'tumbler' => 'botol',
        'tumblur' => 'botol',
        'black' => 'hitam',
        'white' => 'putih',
        'blue' => 'biru',
        'red' => 'merah',
        'brown' => 'cokelat',
        'silver' => 'silver',
        'abu' => 'abuabu',
        'abunya' => 'abuabu',
    ],

    /*
    |--------------------------------------------------------------------------
    | Stopwords Bahasa Indonesia, Inggris, & Kata Umum Domain Lost & Found
    |--------------------------------------------------------------------------
    */
    'stopwords' => [
        // Bahasa Indonesia umum
        'yang', 'dan', 'di', 'ke', 'dari', 'pada', 'dalam', 'untuk', 'dengan', 'atau',
        'ini', 'itu', 'adalah', 'ada', 'juga', 'sudah', 'telah', 'akan', 'bisa', 'dapat',
        'saya', 'aku', 'kami', 'kita', 'anda', 'mereka', 'dia', 'nya', 'sebuah', 'suatu',
        'tersebut', 'karena', 'seperti', 'saat', 'ketika', 'sekitar', 'dekat', 'area',
        'bagian', 'depan', 'belakang', 'samping', 'atas', 'bawah', 'dalam', 'luar',
        'jika', 'bila', 'kalau', 'atau', 'serta', 'maupun', 'oleh', 'tentang', 'antara',
        'hanya', 'masih', 'sedang', 'pernah', 'belum', 'tidak', 'bukan', 'sangat', 'cukup',
        'lebih', 'kurang', 'mohon', 'tolong', 'hubungi', 'kontak', 'wa', 'whatsapp',
        'nomor', 'no', 'terima', 'kasih', 'makasih', 'info', 'informasi', 'lain', 'dll',

        // Kata pengisi khusus domain laporan Lost & Found (agar tidak memicu false match)
        'barang', 'hilang', 'kehilangan', 'ditemukan', 'temuan', 'menemukan', 'tertinggal',
        'jatuh', 'terjatuh', 'lupa', 'kemungkinan', 'kira', 'sepertinya', 'milik', 'punya',
        'warna', 'berwarna', 'ciri', 'cirinya', 'berisi', 'isinya', 'bentuk', 'ukuran',
        'terlihat', 'terakhir', 'kejadian', 'lokasi', 'tempat', 'waktu', 'jam', 'hari',
        'pagi', 'siang', 'sore', 'malam', 'kemarin', 'tadi', 'barusan', 'baru', 'lama',

        // Bahasa Inggris umum
        'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of',
        'with', 'by', 'from', 'is', 'are', 'was', 'were', 'be', 'been', 'being',
        'this', 'that', 'these', 'those', 'my', 'your', 'our', 'their', 'his', 'her',
        'it', 'its', 'lost', 'found', 'item', 'items', 'near', 'around', 'color', 'colour',
        'inside', 'please', 'contact', 'last', 'seen', 'left', 'missing',
    ],
];
