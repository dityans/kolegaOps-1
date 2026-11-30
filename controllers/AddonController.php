<?php
// controllers/AddonController.php
// Controller Manajemen Master Add-On / Topping KolegaOps

require_once BASE_PATH . '/models/AddonModel.php';

class AddonController
{
    private PDO $pdo;
    private AddonModel $addonModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->addonModel = new AddonModel($pdo);
    }

    /**
     * Menampilkan daftar master add-on & modal kelola.
     */
    public function index(): void
    {
        require_role(['super_admin', 'owner', 'admin']);

        $daftarAddon = $this->addonModel->getAllAddon();

        // Ambil daftar bahan baku untuk dropdown relasi bahan
        $stmtBahan = $this->pdo->query("
            SELECT id_bahan, nama_bahan, satuan, stok_bahan
            FROM bahan_baku
            ORDER BY nama_bahan ASC
        ");
        $daftarBahan = $stmtBahan->fetchAll(PDO::FETCH_ASSOC);

        $totalAddon = count($daftarAddon);
        $totalAktif = count(array_filter($daftarAddon, fn($a) => strtolower($a['status']) === 'aktif'));
        $totalNonaktif = $totalAddon - $totalAktif;

        $pesanSukses = get_flash('success');
        $pesanError = get_flash('error');

        require_once BASE_PATH . '/views/admin/addon.php';
    }

    /**
     * Menyimpan data add-on (tambah / edit).
     */
    public function simpan(): void
    {
        require_role(['super_admin', 'owner', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=addon&action=index');
            exit;
        }

        if (isset($_POST['csrf_token']) && function_exists('csrf_verify')) {
            csrf_verify($_POST['csrf_token']);
        }

        $idAddon = (int) ($_POST['id_addon'] ?? 0);
        $nama = trim($_POST['nama_addon'] ?? '');
        $harga = (float) ($_POST['harga'] ?? 0);
        $idBahan = !empty($_POST['id_bahan']) ? (int) $_POST['id_bahan'] : null;
        $jumlahPemakaian = (float) ($_POST['jumlah_pemakaian'] ?? 0);
        $status = strtolower(trim($_POST['status'] ?? 'aktif'));

        if ($nama === '') {
            set_flash('error', 'Nama Add-On wajib diisi!');
            header('Location: index.php?controller=addon&action=index');
            exit;
        }

        if ($harga < 0) {
            set_flash('error', 'Harga Add-On tidak boleh negatif!');
            header('Location: index.php?controller=addon&action=index');
            exit;
        }

        if ($idBahan !== null && $idBahan > 0 && $jumlahPemakaian <= 0) {
            set_flash('error', 'Jumlah pemakaian bahan per porsi harus lebih dari 0 jika bahan baku dipilih!');
            header('Location: index.php?controller=addon&action=index');
            exit;
        }

        $data = [
            'id_addon' => $idAddon > 0 ? $idAddon : null,
            'nama_addon' => $nama,
            'harga' => $harga,
            'id_bahan' => $idBahan,
            'jumlah_pemakaian' => $idBahan ? $jumlahPemakaian : 0,
            'status' => $status === 'nonaktif' ? 'nonaktif' : 'aktif',
        ];

        $result = $this->addonModel->simpanAddon($data);

        if ($result) {
            $pesan = $idAddon > 0
                ? "Master Add-On '{$nama}' berhasil diperbarui!"
                : "Master Add-On '{$nama}' berhasil ditambahkan!";
            set_flash('success', $pesan);
        } else {
            set_flash('error', 'Gagal menyimpan Master Add-On.');
        }

        header('Location: index.php?controller=addon&action=index');
        exit;
    }

    /**
     * Menghapus master add-on.
     */
    public function hapus(): void
    {
        require_role(['super_admin', 'owner', 'admin']);

        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            set_flash('error', 'ID Add-On tidak valid.');
            header('Location: index.php?controller=addon&action=index');
            exit;
        }

        $addon = $this->addonModel->getAddonById($id);
        $nama = $addon['nama_addon'] ?? 'Add-On';

        $berhasil = $this->addonModel->hapusAddon($id);

        if ($berhasil) {
            set_flash('success', "Master Add-On '{$nama}' berhasil dihapus.");
        } else {
            set_flash('error', "Gagal menghapus Add-On '{$nama}'.");
        }

        header('Location: index.php?controller=addon&action=index');
        exit;
    }
}
