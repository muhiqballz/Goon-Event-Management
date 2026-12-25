<?php
// Kumpulan fungsi bantu yang dipakai di seluruh aplikasi.

/** Escape teks untuk ditampilkan di HTML (aman untuk nilai NULL). */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/** Potong teks panjang tanpa merusak karakter UTF-8. */
function ringkas($teks, int $panjang = 100): string
{
    return mb_strimwidth((string) $teks, 0, $panjang, '...', 'UTF-8');
}

function alihkan(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function kirim_json(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/** Ambil ID bilangan bulat positif dari $_GET/$_POST, atau null bila tidak valid. */
function ambil_id(array $sumber, string $kunci): ?int
{
    $nilai = filter_var($sumber[$kunci] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $nilai === false ? null : $nilai;
}

/** Ambil input teks yang sudah di-trim. Input berupa array dianggap kosong. */
function ambil_teks(array $sumber, string $kunci, string $bawaan = ''): string
{
    $nilai = $sumber[$kunci] ?? $bawaan;
    return is_string($nilai) ? trim($nilai) : $bawaan;
}

// ---------- Database ----------

/**
 * Jalankan query dengan prepared statement. Mengembalikan null bila gagal;
 * detail error hanya dicatat ke log server, tidak pernah ditampilkan ke pengguna.
 */
function db_query(string $sql, string $tipe = '', ...$param): ?mysqli_stmt
{
    global $mysqli;
    $stmt = $mysqli->prepare($sql);
    if ($stmt && ($tipe === '' || $stmt->bind_param($tipe, ...$param)) && $stmt->execute()) {
        return $stmt;
    }
    error_log('Query gagal: ' . ($stmt ? $stmt->error : $mysqli->error) . ' | SQL: ' . $sql);
    return null;
}

/** Ambil semua baris hasil SELECT. */
function db_semua(string $sql, string $tipe = '', ...$param): array
{
    $stmt = db_query($sql, $tipe, ...$param);
    return $stmt ? $stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];
}

/** Ambil satu baris hasil SELECT, atau null bila tidak ada. */
function db_satu(string $sql, string $tipe = '', ...$param): ?array
{
    return db_semua($sql, $tipe, ...$param)[0] ?? null;
}

/** Ambil satu nilai angka, mis. hasil COUNT(*). */
function db_angka(string $sql, string $tipe = '', ...$param): int
{
    $baris = db_satu($sql, $tipe, ...$param);
    return $baris ? (int) reset($baris) : 0;
}

// ---------- Autentikasi ----------

function sudah_login(): bool
{
    return ($_SESSION['loggedin'] ?? false) === true
        && in_array($_SESSION['user_role'] ?? '', ['peserta', 'panitia'], true);
}

function halaman_beranda(): string
{
    return ($_SESSION['user_role'] ?? '') === 'panitia' ? 'dashboard-panitia.php' : 'index.php';
}

/**
 * Batasi akses berdasarkan peran. $peran null berarti cukup login saja.
 * $awalan diisi '../' bila dipanggil dari dalam folder php/.
 */
function wajib_login(?string $peran = null, string $awalan = ''): void
{
    if (!sudah_login()) {
        $_SESSION['login_error'] = 'Silakan login terlebih dahulu.';
        alihkan($awalan . 'login.php');
    }
    if ($peran !== null && $_SESSION['user_role'] !== $peran) {
        alihkan($awalan . halaman_beranda());
    }
}

// ---------- Perlindungan CSRF ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_valid(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

/** Untuk proses form biasa: pastikan request POST dengan token yang sah. */
function wajib_post(string $url_kembali): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        alihkan($url_kembali);
    }
    // PHP mengosongkan $_POST bila ukuran upload melebihi post_max_size.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        set_pesan('Data yang dikirim terlalu besar. Perkecil ukuran file lalu coba lagi.', 'danger');
        alihkan($url_kembali);
    }
    if (!csrf_valid()) {
        set_pesan('Sesi formulir sudah kedaluwarsa. Silakan ulangi.', 'danger');
        alihkan($url_kembali);
    }
}

/** Untuk proses AJAX: pastikan peran, metode POST, dan token sah. */
function wajib_ajax(string $peran): void
{
    if (!sudah_login() || $_SESSION['user_role'] !== $peran) {
        http_response_code(403);
        kirim_json(['status' => 'error', 'message' => "Anda harus login sebagai $peran untuk melakukan aksi ini."]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        kirim_json(['status' => 'error', 'message' => 'Metode request tidak valid.']);
    }
    if (!csrf_valid()) {
        http_response_code(403);
        kirim_json(['status' => 'error', 'message' => 'Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.']);
    }
}

// ---------- Pesan sekali tampil (flash message) ----------

function set_pesan(string $pesan, string $tipe = 'success'): void
{
    $_SESSION['page_message'] = $pesan;
    $_SESSION['page_message_type'] = $tipe;
}

/** Tampilkan lalu hapus pesan dari sesi. */
function tampilkan_pesan(): void
{
    $pesan = $_SESSION['page_message'] ?? '';
    $tipe = $_SESSION['page_message_type'] ?? 'info';
    unset($_SESSION['page_message'], $_SESSION['page_message_type']);

    if ($pesan !== '') {
        echo '<div class="alert alert-' . e($tipe) . ' alert-dismissible fade show" role="alert">' . e($pesan)
            . '<button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>';
    }
}

// ---------- File upload ----------

/**
 * Validasi dan simpan file upload.
 *
 * @param array  $tipe_diizinkan peta ekstensi => MIME, mis. ['jpg' => 'image/jpeg']
 * @param string $folder         folder relatif terhadap ROOT_PATH, mis. 'uploads/banners'
 * @return array{path: ?string, error: ?string} path null tanpa error berarti tidak ada file dipilih
 */
function simpan_upload(string $kunci, array $tipe_diizinkan, int $maks_byte, string $folder, string $awalan): array
{
    $file = $_FILES[$kunci] ?? null;
    if ($file === null || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }

    $maks_mb = $maks_byte / 1048576;
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > $maks_byte) {
        return ['path' => null, 'error' => "Ukuran file terlalu besar (maks {$maks_mb}MB)."];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        error_log("Upload '$kunci' gagal, kode error: " . $file['error']);
        return ['path' => null, 'error' => 'File gagal diupload. Silakan coba lagi.'];
    }

    // Periksa isi file, bukan hanya ekstensinya.
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($tipe_diizinkan[$ekstensi]) || $tipe_diizinkan[$ekstensi] !== $mime) {
        return ['path' => null, 'error' => 'Format file tidak didukung. Gunakan: ' . strtoupper(implode(', ', array_keys($tipe_diizinkan))) . '.'];
    }

    $folder_absolut = ROOT_PATH . $folder;
    if (!is_dir($folder_absolut) && !mkdir($folder_absolut, 0755, true) && !is_dir($folder_absolut)) {
        error_log("Gagal membuat folder upload: $folder_absolut");
        return ['path' => null, 'error' => 'Folder upload tidak dapat dibuat.'];
    }

    $path = $folder . '/' . $awalan . bin2hex(random_bytes(12)) . '.' . $ekstensi;
    if (!move_uploaded_file($file['tmp_name'], ROOT_PATH . $path)) {
        error_log("Gagal memindahkan file upload ke: $path");
        return ['path' => null, 'error' => 'File gagal disimpan di server.'];
    }
    return ['path' => $path, 'error' => null];
}

/** Hapus file milik aplikasi. Hanya file di dalam folder uploads/ yang boleh dihapus. */
function hapus_file_upload(?string $path): void
{
    if (empty($path)) {
        return;
    }
    $folder_upload = realpath(ROOT_PATH . 'uploads');
    $target = realpath(ROOT_PATH . trim($path));
    if ($folder_upload && $target && is_file($target) && strpos($target, $folder_upload . DIRECTORY_SEPARATOR) === 0) {
        unlink($target);
    }
}

function file_ada(?string $path): bool
{
    return !empty($path) && is_file(ROOT_PATH . trim($path));
}

// ---------- Event ----------

const TIPE_BANNER = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];

const KATEGORI_EVENT = [
    'seminar' => 'Seminar',
    'workshop' => 'Workshop',
    'kompetisi' => 'Kompetisi',
    'olahraga' => 'Olahraga',
    'seni_budaya' => 'Seni & Budaya',
    'lainnya' => 'Lainnya',
];

const STATUS_EVENT = [
    'draft' => ['Draft', 'badge-light border text-muted'],
    'dipublikasikan' => ['Dipublikasikan', 'badge-success'],
    'berlangsung' => ['Berlangsung', 'badge-primary'],
    'selesai' => ['Selesai', 'badge-info'],
    'dibatalkan' => ['Dibatalkan', 'badge-danger'],
];

const STATUS_PENDAFTARAN = [
    'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'badge-warning'],
    'terkonfirmasi' => ['Terkonfirmasi', 'badge-success'],
    'ditolak' => ['Ditolak', 'badge-danger'],
    'dibatalkan_peserta' => ['Dibatalkan', 'badge-secondary'],
    'dibatalkan_panitia' => ['Dibatalkan Panitia', 'badge-danger'],
    'hadir' => ['Hadir', 'badge-success'],
    'tidak_hadir' => ['Tidak Hadir', 'badge-secondary'],
];

/** Untuk SQL IN (...): status yang menempati kuota event. Peserta yang tidak hadir tetap memakai kursinya. */
const STATUS_PEMEGANG_KURSI = "'terkonfirmasi', 'hadir', 'tidak_hadir'";

function badge_status(array $daftar, ?string $status): string
{
    [$teks, $kelas] = $daftar[$status] ?? [ucfirst(str_replace('_', ' ', (string) $status)), 'badge-secondary'];
    return '<span class="badge ' . $kelas . '">' . e($teks) . '</span>';
}

/** Event dianggap selesai bila statusnya selesai atau tanggal selesainya sudah lewat. */
function event_sudah_selesai(array $event): bool
{
    return $event['status_event'] === 'selesai' || $event['tanggal_selesai_event'] < date('Y-m-d');
}

/**
 * Alasan pendaftaran event ditutup, atau null bila masih dibuka.
 * Dipakai halaman (menentukan tombol) dan proses pendaftaran (validasi) agar aturannya selalu sama.
 * $event perlu kolom: status_event, tanggal_selesai_event, batas_pendaftaran, kuota_peserta, jumlah_terkonfirmasi.
 */
function alasan_pendaftaran_ditutup(array $event): ?string
{
    if ($event['status_event'] === 'dibatalkan') {
        return 'Event Dibatalkan';
    }
    if (event_sudah_selesai($event)) {
        return 'Event Telah Selesai';
    }
    if (!in_array($event['status_event'], ['dipublikasikan', 'berlangsung'], true)) {
        return 'Pendaftaran Belum Dibuka';
    }
    // Pendaftaran masih dibuka sampai akhir hari batas pendaftaran.
    if (!empty($event['batas_pendaftaran']) && date('Y-m-d') > $event['batas_pendaftaran']) {
        return 'Pendaftaran Ditutup';
    }
    if (!empty($event['kuota_peserta']) && $event['jumlah_terkonfirmasi'] >= $event['kuota_peserta']) {
        return 'Kuota Penuh';
    }
    return null;
}

/**
 * Alasan pendaftaran tidak bisa dibatalkan peserta, atau null bila bisa.
 * $event perlu kolom: status_pendaftaran, status_event, tanggal_mulai_event, waktu_mulai_event, tanggal_selesai_event, punya_sertifikat.
 */
function alasan_tidak_bisa_batal(array $event): ?string
{
    if (!in_array($event['status_pendaftaran'], ['menunggu_konfirmasi', 'terkonfirmasi'], true)) {
        return 'Pendaftaran dengan status ini tidak dapat dibatalkan.';
    }
    if ($event['status_event'] === 'dibatalkan' || event_sudah_selesai($event)
        || strtotime($event['tanggal_mulai_event'] . ' ' . $event['waktu_mulai_event']) <= time()) {
        return 'Pendaftaran tidak dapat dibatalkan karena event sudah dimulai atau berakhir.';
    }
    if ($event['punya_sertifikat']) {
        return 'Pendaftaran tidak dapat dibatalkan karena sertifikat Anda sudah diterbitkan. Hubungi panitia.';
    }
    return null;
}

/** Alasan kehadiran belum/tidak bisa dicatat, atau null bila bisa. $event perlu kolom status_event dan tanggal_mulai_event. */
function alasan_tidak_bisa_catat_kehadiran(array $event): ?string
{
    if (in_array($event['status_event'], ['draft', 'dibatalkan'], true)) {
        return 'Kehadiran tidak dapat dicatat untuk event draft atau dibatalkan.';
    }
    if ($event['tanggal_mulai_event'] > date('Y-m-d')) {
        return 'Kehadiran dapat dicatat mulai hari event berlangsung (' . date('d M Y', strtotime($event['tanggal_mulai_event'])) . ').';
    }
    return null;
}

/** Alasan peserta tidak boleh mengulas event, atau null bila boleh. $event perlu kolom status_pendaftaran. */
function alasan_tidak_bisa_ulas(array $event, int $peserta_id): ?string
{
    if (!in_array($event['status_pendaftaran'], ['terkonfirmasi', 'hadir'], true)) {
        return 'Hanya peserta terkonfirmasi yang dapat memberi ulasan untuk event ini.';
    }
    if ($event['status_event'] === 'dibatalkan' || !event_sudah_selesai($event)) {
        return 'Anda hanya dapat memberikan ulasan untuk event yang telah selesai.';
    }
    if (db_angka('SELECT COUNT(*) FROM ulasan_dan_rating WHERE event_id = ? AND peserta_id = ?', 'ii', $event['event_id'], $peserta_id) > 0) {
        return 'Anda sudah pernah memberikan ulasan untuk event ini.';
    }
    return null;
}

/** Nilai awal semua isian form event. */
function data_event_kosong(): array
{
    return [
        'nama_event' => '', 'kategori_event' => '', 'tanggal_mulai_event' => '', 'waktu_mulai_event' => '',
        'tanggal_selesai_event' => '', 'waktu_selesai_event' => '', 'lokasi_event' => '', 'deskripsi_event' => '',
        'target_audiens' => '', 'pembicara' => '', 'agenda' => '', 'harga_tiket' => '0', 'kuota_peserta' => null,
        'batas_pendaftaran' => null, 'narahubung_nama' => '', 'narahubung_email' => '', 'narahubung_telepon' => '',
        'banner_path' => null,
    ];
}

/** Baca isian form event dari $_POST; kuota dan batas pendaftaran yang kosong menjadi NULL. */
function baca_input_event(): array
{
    $data = data_event_kosong();
    unset($data['banner_path']);
    foreach ($data as $kolom => $bawaan) {
        $data[$kolom] = ambil_teks($_POST, $kolom, (string) $bawaan);
    }
    foreach (['kuota_peserta', 'batas_pendaftaran'] as $kolom) {
        $data[$kolom] = $data[$kolom] === '' ? null : $data[$kolom];
    }
    return $data;
}

/**
 * Validasi data event; dipakai saat membuat maupun mengedit. Mengembalikan daftar pesan error.
 */
function validasi_event(array $d): array
{
    $errors = [];
    $wajib = [
        'nama_event' => 'Nama event',
        'tanggal_mulai_event' => 'Tanggal mulai event',
        'waktu_mulai_event' => 'Waktu mulai event',
        'tanggal_selesai_event' => 'Tanggal selesai event',
        'waktu_selesai_event' => 'Waktu selesai event',
        'lokasi_event' => 'Lokasi event',
        'deskripsi_event' => 'Deskripsi event',
    ];
    foreach ($wajib as $kolom => $label) {
        if ($d[$kolom] === '') {
            $errors[] = "$label wajib diisi.";
        }
    }
    if (!isset(KATEGORI_EVENT[$d['kategori_event']])) {
        $errors[] = 'Kategori event wajib dipilih.';
    }

    $jadwal = [$d['tanggal_mulai_event'], $d['waktu_mulai_event'], $d['tanggal_selesai_event'], $d['waktu_selesai_event']];
    if (!in_array('', $jadwal, true)) {
        $mulai = strtotime("$jadwal[0] $jadwal[1]");
        $selesai = strtotime("$jadwal[2] $jadwal[3]");
        if ($mulai === false || $selesai === false) {
            $errors[] = 'Format tanggal atau waktu event tidak valid.';
        } elseif ($selesai <= $mulai) {
            $errors[] = 'Waktu selesai event harus setelah waktu mulai.';
        }
    }

    if ($d['batas_pendaftaran'] !== null && $d['tanggal_mulai_event'] !== '') {
        if (strtotime($d['batas_pendaftaran']) === false) {
            $errors[] = 'Format batas akhir pendaftaran tidak valid.';
        } elseif (strtotime($d['batas_pendaftaran']) > strtotime($d['tanggal_mulai_event'])) {
            $errors[] = 'Batas akhir pendaftaran tidak boleh setelah tanggal mulai event.';
        }
    }

    if (!is_numeric($d['harga_tiket']) || $d['harga_tiket'] < 0 || $d['harga_tiket'] > 99999999) {
        $errors[] = 'Harga tiket tidak valid.';
    }
    if ($d['kuota_peserta'] !== null && filter_var($d['kuota_peserta'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
        $errors[] = 'Kuota peserta tidak valid.';
    }
    if ($d['narahubung_email'] !== '' && !filter_var($d['narahubung_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email narahubung tidak valid.';
    }
    if ($d['narahubung_telepon'] !== '' && !telepon_valid($d['narahubung_telepon'])) {
        $errors[] = 'Format telepon narahubung tidak valid.';
    }
    return $errors;
}

/** Hapus file banner, kecuali masih dipakai event lain. Panggil setelah event diubah/dihapus. */
function hapus_banner_tak_terpakai(?string $path): void
{
    if (!empty($path) && db_angka('SELECT COUNT(*) FROM event WHERE banner_path = ?', 's', $path) === 0) {
        hapus_file_upload($path);
    }
}

/** Ambil sertifikat hanya bila event-nya milik panitia tersebut. */
function ambil_sertifikat_panitia(?int $sertifikat_id, int $panitia_id): ?array
{
    return $sertifikat_id === null ? null : db_satu(
        'SELECT s.sertifikat_id, s.event_id, s.file_path
         FROM sertifikat_digital s
         JOIN event e ON s.event_id = e.event_id
         WHERE s.sertifikat_id = ? AND e.panitia_id = ?',
        'ii', $sertifikat_id, $panitia_id
    );
}

function telepon_valid(string $telepon): bool
{
    return preg_match('/^[0-9\-\+\s\(\)]{7,20}$/', $telepon) === 1;
}

// ---------- Paginasi ----------

/** Hitung [halaman aktif, total halaman, offset] dari ?hal=... */
function hitung_halaman(int $total_data, int $per_halaman): array
{
    $total_halaman = max(1, (int) ceil($total_data / $per_halaman));
    $halaman = min(ambil_id($_GET, 'hal') ?? 1, $total_halaman);
    return [$halaman, $total_halaman, ($halaman - 1) * $per_halaman];
}

/** Tampilkan navigasi halaman dengan mempertahankan parameter URL lain (pencarian, event_id, dst). */
function tampilkan_paginasi(int $halaman, int $total_halaman): void
{
    if ($total_halaman <= 1) {
        return;
    }
    $tautan = function (int $tujuan, string $label, string $kelas = ''): string {
        $url = '?' . http_build_query(array_merge($_GET, ['hal' => $tujuan]));
        return '<li class="page-item ' . $kelas . '"><a class="page-link" href="' . e($url) . '">' . $label . '</a></li>';
    };

    echo '<nav aria-label="Navigasi halaman" class="mt-4 d-flex justify-content-center"><ul class="pagination">';
    echo $tautan(max(1, $halaman - 1), 'Sebelumnya', $halaman === 1 ? 'disabled' : '');
    for ($i = max(1, $halaman - 2); $i <= min($total_halaman, $halaman + 2); $i++) {
        echo $tautan($i, (string) $i, $i === $halaman ? 'active' : '');
    }
    echo $tautan(min($total_halaman, $halaman + 1), 'Berikutnya', $halaman === $total_halaman ? 'disabled' : '');
    echo '</ul></nav>';
}
