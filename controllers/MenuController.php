
<?php
// controllers/MenuController.php
// Controller Katalog Menu, Resep, dan Kustomisasi Produk KolegaOps

require_once BASE_PATH . '/models/MenuModel.php';

class MenuController
{
    private PDO $pdo;
    private MenuModel $menuModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->menuModel = new MenuModel($pdo);
    }

    /**
     * Menampilkan daftar seluruh produk.
     */
    public function index(): void
    {
        require_role(['super_admin', 'owner', 'admin']);

        $daftarProduk = $this->menuModel->getAllMenu();

        $totalAktif = count(array_filter(
            $daftarProduk,
            fn($p) => ($p['status_label'] ?? '') === 'Aktif'
        ));

        $hargaList = array_map(
            fn($p) => (float) $p['harga'],
            $daftarProduk
        );

        $minHarga = !empty($hargaList) ? min($hargaList) : 0;
        $maxHarga = !empty($hargaList) ? max($hargaList) : 0;

        $pesanSukses = get_flash('success');
        $pesanError = get_flash('error');

        require_once BASE_PATH . '/views/admin/produk.php';
    }

    /**
     * Form tambah produk.
     */
    public function tambah(): void
    {
        require_role(['super_admin', 'owner', 'admin']);
        $this->form(null);
    }

    /**
     * Form edit produk.
     */
    public function edit($id = null): void
    {
        require_role(['super_admin', 'owner', 'admin']);
        $this->form($id);
    }

    /**
     * Menampilkan dan memproses form produk, resep, dan kustomisasi.
     */
    public function form($id = null): void
    {
        require_role(['super_admin', 'owner', 'admin']);

        $id = (int) ($id ?? $_GET['id'] ?? 0);
        $isEdit = $id > 0;
        $formKey = $isEdit ? "edit_{$id}" : 'tambah';

        // Ambil daftar bahan baku untuk form resep.
        $stmtBahan = $this->pdo->query("
            SELECT id_bahan, nama_bahan, satuan
            FROM bahan_baku
            ORDER BY nama_bahan ASC
        ");

        $daftarBahan = $stmtBahan->fetchAll(PDO::FETCH_ASSOC);

        $dataResepAktif = [];
        $dataKustomisasiAktif = [];
        $dataOpsiVarianAktif = [];
        $dataMenuAddonIds = [];

        // Ambil daftar master add-on aktif untuk checklist pemetaan
        $stmtAddon = $this->pdo->query("
            SELECT a.id_addon, a.nama_addon, a.harga, a.id_bahan, a.jumlah_pemakaian, b.nama_bahan, b.satuan
            FROM addon a
            LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
            WHERE LOWER(a.status) = 'aktif'
            ORDER BY a.nama_addon ASC
        ");
        $daftarMasterAddon = $stmtAddon->fetchAll(PDO::FETCH_ASSOC);

        // Ambil data produk saat mode edit.
        if ($isEdit) {
            $dataProduk = $this->menuModel->getMenuById($id);

            if (!$dataProduk) {
                set_flash('error', 'Data produk tidak ditemukan!');
                header('Location: index.php?controller=menu&action=index');
                exit;
            }

            // Samakan nama key agar tetap kompatibel dengan view lama.
            $dataProduk['id_menu'] = $dataProduk['id'];
            $dataProduk['nama_menu'] = $dataProduk['nama'];

            // Ambil resep produk.
            $stmtResep = $this->pdo->prepare("
                SELECT id_bahan, jumlah_pemakaian
                FROM resep
                WHERE id_menu = :id_menu
                ORDER BY id_resep ASC
            ");

            $stmtResep->execute([':id_menu' => $id]);
            $dataResepAktif = $stmtResep->fetchAll(PDO::FETCH_ASSOC);

            // Ambil opsi varian baru beserta bahan terikat
            $dataOpsiVarianAktif = $this->menuModel->getOpsiVarianByMenu($id);

            // Ambil mapping add-on aktif
            $dataMenuAddonIds = $this->menuModel->getMenuAddonIds($id);

            // Ambil kelompok kustomisasi dan pilihan produk lama (kompatibilitas)
            $dataKustomisasiAktif = $this->menuModel
                ->getKustomisasiByMenu($id, false);

        } else {
            $dataProduk = [
                'id' => null,
                'id_menu' => null,
                'nama' => '',
                'nama_menu' => '',
                'kategori' => 'Minuman',
                'hpp' => '',
                'harga' => '',
                'status' => 'Aktif',
                'status_label' => 'Aktif',
                'stok' => 0,
            ];
        }

        // =====================================================
        // PROSES FORM POST
        // =====================================================

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            if (isset($_POST['csrf_token']) && function_exists('csrf_verify')) {
                csrf_verify($_POST['csrf_token']);
            }

            $nama = trim($_POST['nama'] ?? $_POST['nama_menu'] ?? '');
            $kategori = trim($_POST['kategori'] ?? 'Minuman');
            $hppParsed = $this->parseNominal($_POST['hpp'] ?? null);
            $hargaParsed = $this->parseNominal($_POST['harga'] ?? null);
            $status = trim($_POST['status'] ?? 'Aktif');
            $redirectUrl = 'index.php?controller=menu&action=' . ($isEdit ? "edit&id={$id}" : 'tambah');

            $redirectDenganError = function (string $pesan) use ($formKey, $redirectUrl): void {
                $this->simpanOldFormInput($formKey, $_POST);
                set_flash('error', $pesan);
                header('Location: ' . $redirectUrl);
                exit;
            };

            // Validasi produk.
            if ($nama === '') {
                $redirectDenganError('Nama produk wajib diisi!');
            }

            if ($hppParsed === null || $hargaParsed === null) {
                $redirectDenganError('HPP dan harga jual harus berupa angka yang valid!');
            }

            $hpp = $hppParsed;
            $harga = $hargaParsed;

            if ($hpp < 0 || $harga < 0) {
                $redirectDenganError('HPP dan harga jual tidak boleh negatif!');
            }

            if ($harga < $hpp) {
                $redirectDenganError(
                    'Harga jual (Rp ' . number_format($harga, 0, ',', '.')
                    . ') tidak boleh lebih rendah dari HPP (Rp ' . number_format($hpp, 0, ',', '.') . ').'
                );
            }

            $payload = [
                'id' => $isEdit ? $id : null,
                'nama' => $nama,
                'kategori' => $kategori,
                'hpp' => $hpp,
                'harga' => $harga,
                'status' => $status,
                'stok' => (int) ($_POST['stok'] ?? 0),
            ];

            try {
                $this->pdo->beginTransaction();

                // 1. Simpan produk utama.
                $idMenu = $this->menuModel->simpanMenu($payload);

                if (!$idMenu) {
                    throw new RuntimeException('Gagal menyimpan produk.');
                }

                $idMenu = (int) $idMenu;

                // 2. Perbarui resep produk.
                $stmtDeleteResep = $this->pdo->prepare("
                    DELETE FROM resep
                    WHERE id_menu = :id_menu
                ");

                $stmtDeleteResep->execute([':id_menu' => $idMenu]);

                if (
                    isset($_POST['resep_bahan']) &&
                    is_array($_POST['resep_bahan'])
                ) {
                    $stmtInsertResep = $this->pdo->prepare("
                        INSERT INTO resep (
                            id_menu,
                            id_bahan,
                            jumlah_pemakaian
                        )
                        VALUES (
                            :id_menu,
                            :id_bahan,
                            :jumlah_pemakaian
                        )
                    ");

                    foreach ($_POST['resep_bahan'] as $index => $idBahan) {
                        $takaran = (float) (
                            $_POST['resep_takaran'][$index] ?? 0
                        );

                        if ((int) $idBahan > 0 && $takaran > 0) {
                            $stmtInsertResep->execute([
                                ':id_menu' => $idMenu,
                                ':id_bahan' => (int) $idBahan,
                                ':jumlah_pemakaian' => $takaran,
                            ]);
                        }
                    }
                }

                // 3. Simpan Opsi Varian & Bahan Terikat
                // Hapus opsi lama menu ini (ON DELETE CASCADE otomatis membersihkan menu_opsi_bahan)
                $stmtHapusOpsi = $this->pdo->prepare("DELETE FROM menu_opsi WHERE id_menu = :id_menu");
                $stmtHapusOpsi->execute([':id_menu' => $idMenu]);

                if (isset($_POST['grup_opsi']) && is_array($_POST['grup_opsi'])) {
                    $stmtInsertOpsi = $this->pdo->prepare("
                        INSERT INTO menu_opsi (id_menu, grup_opsi, nama_opsi, tambahan_harga, is_default)
                        VALUES (:id_menu, :grup_opsi, :nama_opsi, :tambahan_harga, :is_default)
                        RETURNING id_opsi
                    ");

                    $stmtInsertOpsiBahan = $this->pdo->prepare("
                        INSERT INTO menu_opsi_bahan (id_opsi, id_bahan, faktor_pengali)
                        VALUES (:id_opsi, :id_bahan, :faktor_pengali)
                        ON CONFLICT (id_opsi, id_bahan) DO UPDATE SET faktor_pengali = EXCLUDED.faktor_pengali
                    ");

                    foreach ($_POST['grup_opsi'] as $gIndex => $grup) {
                        $namaGrup = trim((string) ($grup['nama_grup'] ?? ''));
                        if ($namaGrup === '') {
                            continue;
                        }

                        $daftarOpsi = $grup['opsi'] ?? [];
                        if (!is_array($daftarOpsi)) {
                            continue;
                        }

                        $defaultIndex = isset($grup['default_opsi']) ? (int) $grup['default_opsi'] : -1;

                        foreach ($daftarOpsi as $oIndex => $opsi) {
                            $namaOpsi = trim((string) ($opsi['nama_opsi'] ?? ''));
                            if ($namaOpsi === '') {
                                continue;
                            }

                            $tambahanHarga = max(0, (float) ($opsi['tambahan_harga'] ?? 0));
                            $isDefault = ($defaultIndex === (int) $oIndex) || !empty($opsi['is_default']);

                            $stmtInsertOpsi->execute([
                                ':id_menu' => $idMenu,
                                ':grup_opsi' => $namaGrup,
                                ':nama_opsi' => $namaOpsi,
                                ':tambahan_harga' => $tambahanHarga,
                                ':is_default' => $isDefault ? 'true' : 'false',
                            ]);

                            $idOpsiBaru = (int) $stmtInsertOpsi->fetchColumn();

                            $daftarBahan = $opsi['bahan'] ?? [];
                            if (is_array($daftarBahan)) {
                                foreach ($daftarBahan as $b) {
                                    $idBahan = (int) ($b['id_bahan'] ?? 0);
                                    $faktor = isset($b['faktor_pengali']) && $b['faktor_pengali'] !== ''
                                        ? (float) $b['faktor_pengali']
                                        : 1.00;

                                    if ($idBahan > 0) {
                                        $stmtInsertOpsiBahan->execute([
                                            ':id_opsi' => $idOpsiBaru,
                                            ':id_bahan' => $idBahan,
                                            ':faktor_pengali' => $faktor,
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }

                // 4. Simpan Pemetaan Master Add-On Menu
                $stmtHapusMenuAddon = $this->pdo->prepare("DELETE FROM menu_addon WHERE id_menu = :id_menu");
                $stmtHapusMenuAddon->execute([':id_menu' => $idMenu]);

                if (isset($_POST['menu_addon']) && is_array($_POST['menu_addon'])) {
                    $stmtInsertMenuAddon = $this->pdo->prepare("
                        INSERT INTO menu_addon (id_menu, id_addon)
                        VALUES (:id_menu, :id_addon)
                        ON CONFLICT DO NOTHING
                    ");

                    foreach ($_POST['menu_addon'] as $idAddon) {
                        $idAddon = (int) $idAddon;
                        if ($idAddon > 0) {
                            $stmtInsertMenuAddon->execute([
                                ':id_menu' => $idMenu,
                                ':id_addon' => $idAddon,
                            ]);
                        }
                    }
                }

                // 5. Semua penyimpanan berhasil.
                $this->pdo->commit();

                $pesan = $isEdit
                    ? "Produk '{$nama}', resep, dan pengaturannya berhasil diperbarui!"
                    : "Produk '{$nama}' berhasil ditambahkan beserta resep dan pengaturannya!";

                set_flash('success', $pesan);

                header('Location: index.php?controller=menu&action=index');
                exit;

            } catch (Throwable $e) {

                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                error_log(
                    '[MenuController::form] ' . $e->getMessage()
                );

                $redirectDenganError(
                    'Gagal menyimpan data produk. Periksa kembali isian dan koneksi database.'
                );
            }
        }

        // Pulihkan isian form jika sebelumnya gagal validasi / simpan.
        if (isset($_SESSION['old_menu_form'][$formKey]) && is_array($_SESSION['old_menu_form'][$formKey])) {
            $oldInput = $_SESSION['old_menu_form'][$formKey];
            unset($_SESSION['old_menu_form'][$formKey]);

            $dataProduk['nama'] = $oldInput['nama'] ?? $dataProduk['nama'];
            $dataProduk['nama_menu'] = $dataProduk['nama'];
            $dataProduk['kategori'] = $oldInput['kategori'] ?? $dataProduk['kategori'];
            $dataProduk['hpp'] = $oldInput['hpp'] ?? $dataProduk['hpp'];
            $dataProduk['harga'] = $oldInput['harga'] ?? $dataProduk['harga'];
            $dataProduk['status'] = $oldInput['status'] ?? $dataProduk['status'];
            $dataProduk['stok'] = $oldInput['stok'] ?? $dataProduk['stok'];

            if (array_key_exists('resep', $oldInput)) {
                $dataResepAktif = $oldInput['resep'];
            }
            if (array_key_exists('opsi_varian', $oldInput)) {
                $dataOpsiVarianAktif = $oldInput['opsi_varian'];
            }
            if (array_key_exists('menu_addon', $oldInput)) {
                $dataMenuAddonIds = $oldInput['menu_addon'];
            }
        }

        // =====================================================
        // DATA UNTUK TAMPILAN FORM
        // =====================================================

        $hppAwal = is_numeric($dataProduk['hpp'] ?? 0)
            ? (float) $dataProduk['hpp']
            : 0;

        $hargaAwal = is_numeric($dataProduk['harga'] ?? 0)
            ? (float) $dataProduk['harga']
            : 0;

        $profitAwal = $hargaAwal - $hppAwal;

        $marginAwal = $hargaAwal > 0
            ? ($profitAwal / $hargaAwal) * 100
            : 0;

        $pesanError = get_flash('error');

        require_once BASE_PATH . '/views/admin/form-produk.php';
    }

    /**
     * Menghapus produk dari katalog.
     */
    public function hapus($id = null): void
    {
        require_role(['super_admin', 'owner', 'admin']);

        $id = (int) ($id ?? $_GET['id'] ?? 0);

        if ($id <= 0) {
            set_flash('error', 'ID produk tidak valid!');
            header('Location: index.php?controller=menu&action=index');
            exit;
        }

        $item = $this->menuModel->getMenuById($id);
        $nama = $item['nama'] ?? 'Produk';

        try {
            $this->pdo->beginTransaction();

            // Hapus resep.
            $stmtResep = $this->pdo->prepare("
                DELETE FROM resep
                WHERE id_menu = :id_menu
            ");

            $stmtResep->execute([':id_menu' => $id]);

            // Hapus produk.
            // Kelompok dan pilihan kustomisasi ikut terhapus
            // melalui ON DELETE CASCADE pada database.
            $berhasil = $this->menuModel->hapusMenu($id);

            if (!$berhasil) {
                throw new RuntimeException('Produk gagal dihapus.');
            }

            $this->pdo->commit();

            set_flash(
                'success',
                "Produk '{$nama}' berhasil dihapus dari katalog."
            );

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                '[MenuController::hapus] ' . $e->getMessage()
            );

            set_flash(
                'error',
                "Produk '{$nama}' gagal dihapus. Produk mungkin masih digunakan dalam transaksi."
            );
        }

        header('Location: index.php?controller=menu&action=index');
        exit;
    }

    /**
     * Membersihkan dan mengonversi input nominal menjadi float, atau null jika tidak valid.
     */
    private function parseNominal($value): ?float
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            return (float) $raw;
        }

        $cleaned = preg_replace('/^Rp\.?\s*/i', '', $raw);
        $cleaned = str_replace(' ', '', (string) $cleaned);

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } elseif (strpos($cleaned, ',') !== false && strpos($cleaned, '.') === false) {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    /**
     * Menyimpan isian form ke session agar tidak hilang saat validasi gagal.
     */
    private function simpanOldFormInput(string $formKey, array $postData): void
    {
        $resep = [];
        if (isset($postData['resep_bahan']) && is_array($postData['resep_bahan'])) {
            foreach ($postData['resep_bahan'] as $index => $idBahan) {
                $idBahanInt = (int) $idBahan;
                $takaran = $postData['resep_takaran'][$index] ?? '';
                if ($idBahanInt > 0 || $takaran !== '') {
                    $resep[] = [
                        'id_bahan' => $idBahanInt,
                        'jumlah_pemakaian' => $takaran,
                    ];
                }
            }
        }

        $opsiVarian = [];
        if (isset($postData['grup_opsi']) && is_array($postData['grup_opsi'])) {
            foreach ($postData['grup_opsi'] as $grup) {
                $namaGrup = trim((string) ($grup['nama_grup'] ?? ''));
                $daftarOpsi = is_array($grup['opsi'] ?? null) ? $grup['opsi'] : [];
                $defaultIndex = isset($grup['default_opsi']) ? (int) $grup['default_opsi'] : -1;
                $opsiList = [];

                foreach ($daftarOpsi as $oIndex => $opsi) {
                    $bahanList = [];
                    if (is_array($opsi['bahan'] ?? null)) {
                        foreach ($opsi['bahan'] as $b) {
                            $bahanList[] = [
                                'id_bahan' => (int) ($b['id_bahan'] ?? 0),
                                'faktor_pengali' => $b['faktor_pengali'] ?? 1.00,
                            ];
                        }
                    }

                    $opsiList[] = [
                        'nama_opsi' => trim((string) ($opsi['nama_opsi'] ?? '')),
                        'tambahan_harga' => (float) ($opsi['tambahan_harga'] ?? 0),
                        'is_default' => ($defaultIndex === (int) $oIndex) || !empty($opsi['is_default']),
                        'bahan' => $bahanList,
                    ];
                }

                $opsiVarian[] = [
                    'grup_opsi' => $namaGrup,
                    'opsi' => $opsiList,
                ];
            }
        }

        $menuAddon = [];
        if (isset($postData['menu_addon']) && is_array($postData['menu_addon'])) {
            $menuAddon = array_map('intval', $postData['menu_addon']);
        }

        $_SESSION['old_menu_form'][$formKey] = [
            'nama' => trim((string) ($postData['nama'] ?? $postData['nama_menu'] ?? '')),
            'kategori' => trim((string) ($postData['kategori'] ?? 'Minuman')),
            'hpp' => $postData['hpp'] ?? '',
            'harga' => $postData['harga'] ?? '',
            'status' => trim((string) ($postData['status'] ?? 'Aktif')),
            'stok' => (int) ($postData['stok'] ?? 0),
            'resep' => $resep,
            'opsi_varian' => $opsiVarian,
            'menu_addon' => $menuAddon,
        ];
    }
}
