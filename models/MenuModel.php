
<?php
// models/MenuModel.php
// Model Katalog Menu, Resep, dan Kustomisasi Produk KolegaOps

class MenuModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Mengambil seluruh data menu beserta keuntungan.
     */
    public function getAllMenu(): array
    {
        $sql = "
            SELECT
                id_menu AS id,
                nama_menu AS nama,
                kategori,
                hpp,
                harga,
                (harga - hpp) AS keuntungan,
                stok_menu AS stok,
                status,
                CASE
                    WHEN LOWER(status) IN ('aktif', 'tersedia') THEN 'Aktif'
                    ELSE 'Non-Aktif'
                END AS status_label,
                update_at
            FROM menu
            ORDER BY
                CASE
                    WHEN LOWER(status) IN ('aktif', 'tersedia') THEN 0
                    ELSE 1
                END,
                kategori ASC,
                nama_menu ASC
        ";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil detail satu produk berdasarkan ID.
     */
    public function getMenuById(int $id): ?array
    {
        $sql = "
            SELECT
                id_menu AS id,
                nama_menu AS nama,
                kategori,
                hpp,
                harga,
                (harga - hpp) AS keuntungan,
                stok_menu AS stok,
                status,
                CASE
                    WHEN LOWER(status) IN ('aktif', 'tersedia') THEN 'Aktif'
                    ELSE 'Non-Aktif'
                END AS status_label,
                update_at
            FROM menu
            WHERE id_menu = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Menyimpan produk baru atau memperbarui produk.
     * Mengembalikan ID menu jika berhasil.
     */
    public function simpanMenu(array $data): int|false
    {
        $id = isset($data['id']) && (int) $data['id'] > 0
            ? (int) $data['id']
            : null;

        $nama = trim($data['nama'] ?? $data['nama_menu'] ?? '');
        $kategori = trim($data['kategori'] ?? 'Minuman');
        $hpp = is_numeric($data['hpp'] ?? null) ? (float) $data['hpp'] : -1;
        $harga = is_numeric($data['harga'] ?? null) ? (float) $data['harga'] : -1;
        $status = trim($data['status'] ?? 'Aktif');
        $stok = max(0, (int) ($data['stok'] ?? $data['stok_menu'] ?? 0));

        if ($nama === '' || $hpp < 0 || $harga < 0 || $harga < $hpp) {
            return false;
        }

        try {
            if ($id !== null) {
                $sql = "
                    UPDATE menu
                    SET nama_menu = :nama,
                        kategori = :kategori,
                        hpp = :hpp,
                        harga = :harga,
                        status = :status,
                        stok_menu = :stok,
                        update_at = CURRENT_TIMESTAMP
                    WHERE id_menu = :id
                ";

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    ':nama' => $nama,
                    ':kategori' => $kategori,
                    ':hpp' => $hpp,
                    ':harga' => $harga,
                    ':status' => $status,
                    ':stok' => $stok,
                    ':id' => $id,
                ]);

                return $stmt->rowCount() >= 0 ? $id : false;
            }

            // Pastikan sequence id_menu sinkron dengan MAX(id_menu) sebelum INSERT.
            $this->pdo->query("
                SELECT setval(
                    pg_get_serial_sequence('menu', 'id_menu'),
                    COALESCE((SELECT MAX(id_menu) FROM menu), 0) + 1,
                    false
                )
            ");

            $sql = "
                INSERT INTO menu (
                    nama_menu,
                    kategori,
                    hpp,
                    harga,
                    status,
                    stok_menu
                )
                VALUES (
                    :nama,
                    :kategori,
                    :hpp,
                    :harga,
                    :status,
                    :stok
                )
                RETURNING id_menu
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':nama' => $nama,
                ':kategori' => $kategori,
                ':hpp' => $hpp,
                ':harga' => $harga,
                ':status' => $status,
                ':stok' => $stok,
            ]);

            return (int) $stmt->fetchColumn();

        } catch (PDOException $e) {
            error_log('[MenuModel::simpanMenu] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Menghapus produk beserta resepnya.
     */
    public function hapusMenu(int $id): bool
    {
        try {
            $stmtResep = $this->pdo->prepare("
                DELETE FROM resep
                WHERE id_menu = :id_menu
            ");
            $stmtResep->execute([':id_menu' => $id]);

            $sql = "DELETE FROM menu WHERE id_menu = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);

            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            error_log('[MenuModel::hapusMenu] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mengambil produk terlaris hari ini.
     * Jika belum ada transaksi hari ini, gunakan data keseluruhan.
     */
    public function getProdukTerlarisHariIni(int $limit = 3): array
    {
        $sql = "
            SELECT
                m.id_menu,
                m.nama_menu,
                COALESCE(SUM(dt.jumlah), 0) AS terjual,
                COALESCE(SUM(dt.subtotal), 0) AS total_penjualan
            FROM detail_transaksi dt
            JOIN menu m ON dt.id_menu = m.id_menu
            JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
            WHERE DATE(t.create_at) = CURRENT_DATE
            GROUP BY m.id_menu, m.nama_menu
            ORDER BY terjual DESC, total_penjualan DESC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($results)) {
            $sqlAllTime = "
                SELECT
                    m.id_menu,
                    m.nama_menu,
                    COALESCE(SUM(dt.jumlah), 0) AS terjual,
                    COALESCE(SUM(dt.subtotal), 0) AS total_penjualan
                FROM menu m
                LEFT JOIN detail_transaksi dt
                    ON m.id_menu = dt.id_menu
                GROUP BY m.id_menu, m.nama_menu
                ORDER BY terjual DESC, m.nama_menu ASC
                LIMIT :limit
            ";

            $stmtAll = $this->pdo->prepare($sqlAllTime);
            $stmtAll->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmtAll->execute();

            $results = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
        }

        return $results;
    }

    /**
     * Mengambil katalog produk aktif untuk POS kasir.
     *
     * Ketersediaan menu diperiksa otomatis:
     * - Menu dengan resep: semua bahan harus mencukupi satu porsi.
     * - Menu tanpa resep: stok_menu harus tersedia.
     *
     * Pengecekan dilakukan langsung dari database.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                m.id_menu AS id,
                m.nama_menu AS nama,
                m.kategori,
                m.harga,
                m.hpp,
                m.stok_menu AS stok,
                m.status,
                m.gambar,

                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM resep r
                        WHERE r.id_menu = m.id_menu
                    ) THEN
                        NOT EXISTS (
                            SELECT 1
                            FROM resep r
                            LEFT JOIN bahan_baku b
                                ON b.id_bahan = r.id_bahan
                            WHERE r.id_menu = m.id_menu
                              AND (
                                  b.id_bahan IS NULL
                                  OR COALESCE(b.stok_bahan, 0)
                                     < COALESCE(r.jumlah_pemakaian, 0)
                              )
                        )
                    ELSE
                        (
                            m.stok_menu IS NULL
                            OR m.stok_menu > 0
                        )
                END AS stok_cukup

            FROM menu m

            WHERE LOWER(TRIM(m.status)) IN ('aktif', 'tersedia')

            ORDER BY
                CASE
                    WHEN m.kategori ILIKE '%kopi%' THEN 1
                    WHEN m.kategori ILIKE '%milk%' THEN 2
                    WHEN m.kategori ILIKE '%hot%'
                      OR m.kategori ILIKE '%ice%'
                      OR m.kategori ILIKE '%teh%'
                      OR m.kategori ILIKE '%minuman%' THEN 3
                    WHEN m.kategori ILIKE '%snack%'
                      OR m.kategori ILIKE '%camilan%' THEN 4
                    WHEN m.kategori ILIKE '%nakam%'
                      OR m.kategori ILIKE '%makanan%' THEN 5
                    ELSE 6
                END,
                m.nama_menu ASC
        ";

        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            // PostgreSQL dapat mengembalikan boolean sebagai t atau f.
            $tersedia = in_array(
                $row['stok_cukup'],
                [true, 1, '1', 't', 'true'],
                true
            );

            $row['stok_cukup'] = $tersedia;
            $row['tersedia'] = $tersedia;
            $row['status_ketersediaan'] = $tersedia
                ? 'Tersedia'
                : 'SOLD OUT';
        }

        unset($row);

        return $rows;
    }

    /**
     * Mengambil kategori produk aktif.
     */
    public function getKategoriAktif(): array
    {
        $sql = "
            SELECT DISTINCT kategori
            FROM menu
            WHERE LOWER(status) IN ('aktif', 'tersedia')
            ORDER BY kategori ASC
        ";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Mengambil daftar menu aktif beserta estimasi jumlah porsi.
     *
     * Menu dengan resep dihitung berdasarkan bahan yang
     * paling membatasi jumlah porsi.
     *
     * Menu tanpa resep menggunakan stok_menu.
     * Jika stok_menu NULL, stok dianggap tidak dibatasi.
     */
    public function getMenuDenganEstimasiStok(): array
    {
        $sql = "
            SELECT
                m.id_menu AS id,
                m.nama_menu AS nama,
                m.kategori,
                m.harga,
                m.status,

                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM resep r
                        WHERE r.id_menu = m.id_menu
                    ) THEN
                        COALESCE(
                            (
                                SELECT MIN(
                                    CASE
                                        WHEN COALESCE(r.jumlah_pemakaian, 0) > 0
                                         AND b.id_bahan IS NOT NULL
                                        THEN FLOOR(
                                            COALESCE(b.stok_bahan, 0)
                                            / r.jumlah_pemakaian
                                        )
                                        ELSE 0
                                    END
                                )
                                FROM resep r
                                LEFT JOIN bahan_baku b
                                    ON b.id_bahan = r.id_bahan
                                WHERE r.id_menu = m.id_menu
                            ),
                            0
                        )
                    ELSE
                        CASE
                            WHEN m.stok_menu IS NULL THEN NULL
                            ELSE GREATEST(m.stok_menu, 0)
                        END
                END AS estimasi_stok

            FROM menu m

            WHERE LOWER(TRIM(m.status)) IN ('aktif', 'tersedia')

            ORDER BY
                CASE
                    WHEN m.kategori ILIKE '%kopi%' THEN 1
                    WHEN m.kategori ILIKE '%milk%' THEN 2
                    WHEN m.kategori ILIKE '%hot%'
                      OR m.kategori ILIKE '%ice%'
                      OR m.kategori ILIKE '%teh%'
                      OR m.kategori ILIKE '%minuman%' THEN 3
                    WHEN m.kategori ILIKE '%snack%'
                      OR m.kategori ILIKE '%camilan%' THEN 4
                    WHEN m.kategori ILIKE '%makanan%' THEN 5
                    ELSE 6
                END,
                m.nama_menu ASC
        ";

        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $estimasi = $row['estimasi_stok'] !== null
                ? max(0, (int) $row['estimasi_stok'])
                : null;

            $row['estimasi_stok'] = $estimasi;
            $row['stok_cukup'] = $estimasi === null || $estimasi > 0;

            if ($estimasi === null) {
                $row['status_ketersediaan'] = 'Tersedia';
            } elseif ($estimasi <= 0) {
                $row['status_ketersediaan'] = 'Habis';
            } elseif ($estimasi <= 5) {
                $row['status_ketersediaan'] = 'Stok Menipis';
            } else {
                $row['status_ketersediaan'] = 'Tersedia';
            }
        }

        unset($row);

        return $rows;
    }

    // FITUR MENU_OPSI, MENU_OPSI_BAHAN & MENU_ADDON

    /**
     * Mengambil seluruh grup opsi dan pilihan beserta bahan terikat.
     */
    public function getOpsiVarianByMenu(int $idMenu): array
    {
        $sql = "
            SELECT
                mo.id_opsi,
                mo.id_menu,
                mo.grup_opsi,
                mo.nama_opsi,
                mo.tambahan_harga,
                mo.is_default,
                mob.id_opsi_bahan,
                mob.id_bahan,
                mob.faktor_pengali,
                bb.nama_bahan,
                bb.satuan
            FROM menu_opsi mo
            LEFT JOIN menu_opsi_bahan mob ON mo.id_opsi = mob.id_opsi
            LEFT JOIN bahan_baku bb ON mob.id_bahan = bb.id_bahan
            WHERE mo.id_menu = :id_menu
            ORDER BY mo.grup_opsi ASC, mo.id_opsi ASC, mob.id_opsi_bahan ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_menu' => $idMenu]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grupMap = [];

        foreach ($rows as $r) {
            $grup = $r['grup_opsi'];
            $idOpsi = (int) $r['id_opsi'];

            if (!isset($grupMap[$grup])) {
                $grupMap[$grup] = [
                    'grup_opsi' => $grup,
                    'opsi' => [],
                ];
            }

            if (!isset($grupMap[$grup]['opsi'][$idOpsi])) {
                $grupMap[$grup]['opsi'][$idOpsi] = [
                    'id_opsi' => $idOpsi,
                    'nama_opsi' => $r['nama_opsi'],
                    'tambahan_harga' => (float) $r['tambahan_harga'],
                    'is_default' => filter_var(
                        $r['is_default'],
                        FILTER_VALIDATE_BOOLEAN
                    ),
                    'bahan' => [],
                ];
            }

            if ($r['id_bahan'] !== null) {
                $grupMap[$grup]['opsi'][$idOpsi]['bahan'][] = [
                    'id_opsi_bahan' => (int) $r['id_opsi_bahan'],
                    'id_bahan' => (int) $r['id_bahan'],
                    'nama_bahan' => $r['nama_bahan'],
                    'satuan' => $r['satuan'],
                    'faktor_pengali' => (float) $r['faktor_pengali'],
                ];
            }
        }

        $hasil = [];

        foreach ($grupMap as $grupData) {
            $grupData['opsi'] = array_values($grupData['opsi']);
            $hasil[] = $grupData;
        }

        return $hasil;
    }

    /**
     * Mengambil ID master add-on yang diaktifkan pada menu tertentu.
     */
    public function getMenuAddonIds(int $idMenu): array
    {
        $sql = "
            SELECT id_addon
            FROM menu_addon
            WHERE id_menu = :id_menu
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_menu' => $idMenu]);

        return array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    /**
     * Mengambil konfigurasi opsi seluruh menu untuk POS kasir.
     */
    public function getAllOpsiForPOS(): array
    {
        $sql = "
            SELECT
                mo.id_opsi,
                mo.id_menu,
                mo.grup_opsi,
                mo.nama_opsi,
                mo.tambahan_harga,
                mo.is_default
            FROM menu_opsi mo
            ORDER BY mo.id_menu ASC, mo.grup_opsi ASC, mo.id_opsi ASC
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];

        foreach ($rows as $r) {
            $idMenu = (int) $r['id_menu'];
            $grup = $r['grup_opsi'];

            if (!isset($result[$idMenu])) {
                $result[$idMenu] = [];
            }

            if (!isset($result[$idMenu][$grup])) {
                $result[$idMenu][$grup] = [
                    'grup_opsi' => $grup,
                    'opsi' => []
                ];
            }

            $result[$idMenu][$grup]['opsi'][] = [
                'id_opsi' => (int) $r['id_opsi'],
                'nama_opsi' => $r['nama_opsi'],
                'tambahan_harga' => (float) $r['tambahan_harga'],
                'is_default' => filter_var(
                    $r['is_default'],
                    FILTER_VALIDATE_BOOLEAN
                )
            ];
        }

        $final = [];

        foreach ($result as $mId => $grups) {
            $final[$mId] = array_values($grups);
        }

        return $final;
    }

    /**
     * Mengambil seluruh add-on aktif yang dipetakan ke menu untuk POS.
     */
    public function getAllAddonsForPOS(): array
    {
        $sql = "
            SELECT
                ma.id_menu,
                a.id_addon,
                a.nama_addon,
                a.harga,
                a.id_bahan,
                a.jumlah_pemakaian,
                b.nama_bahan,
                b.satuan,
                b.stok_bahan,
                CASE
                    WHEN a.id_bahan IS NULL
                      OR a.jumlah_pemakaian <= 0 THEN TRUE
                    WHEN b.stok_bahan IS NOT NULL
                      AND b.stok_bahan >= a.jumlah_pemakaian THEN TRUE
                    ELSE FALSE
                END AS stok_cukup
            FROM menu_addon ma
            JOIN addon a ON ma.id_addon = a.id_addon
            LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
            WHERE LOWER(a.status) = 'aktif'
            ORDER BY ma.id_menu ASC, a.nama_addon ASC
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];

        foreach ($rows as $r) {
            $idMenu = (int) $r['id_menu'];

            if (!isset($result[$idMenu])) {
                $result[$idMenu] = [];
            }

            $result[$idMenu][] = [
                'id_addon' => (int) $r['id_addon'],
                'nama_addon' => $r['nama_addon'],
                'harga' => (float) $r['harga'],
                'id_bahan' => $r['id_bahan']
                    ? (int) $r['id_bahan']
                    : null,
                'jumlah_pemakaian' => (float) $r['jumlah_pemakaian'],
                'nama_bahan' => $r['nama_bahan'],
                'satuan' => $r['satuan'],
                'stok_bahan' => $r['stok_bahan'] !== null
                    ? (float) $r['stok_bahan']
                    : null,
                'stok_cukup' => in_array(
                    $r['stok_cukup'],
                    [true, 1, '1', 't', 'true'],
                    true
                )
            ];
        }

        return $result;
    }

    // BAHAN BAKU, RESEP, OPSI VARIAN & ADD-ON MENU

    /**
     * Mengambil daftar seluruh bahan baku untuk form resep.
     */
    public function getDaftarBahanBaku(): array
    {
        $sql = "
            SELECT id_bahan, nama_bahan, satuan
            FROM bahan_baku
            ORDER BY nama_bahan ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar master add-on aktif beserta info bahan untuk checklist pemetaan menu.
     */
    public function getDaftarAddonAktif(): array
    {
        $sql = "
            SELECT a.id_addon, a.nama_addon, a.harga, a.id_bahan, a.jumlah_pemakaian, b.nama_bahan, b.satuan
            FROM addon a
            LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
            WHERE LOWER(a.status) = 'aktif'
            ORDER BY a.nama_addon ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil data resep berdasarkan ID menu.
     */
    public function getResepByMenu(int $idMenu): array
    {
        $sql = "
            SELECT id_bahan, jumlah_pemakaian
            FROM resep
            WHERE id_menu = :id_menu
            ORDER BY id_resep ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_menu' => $idMenu]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menyimpan atau memperbarui resep menu.
     */
    public function simpanResepMenu(int $idMenu, array $resepBahan, array $resepTakaran): void
    {
        $stmtDeleteResep = $this->pdo->prepare("
            DELETE FROM resep
            WHERE id_menu = :id_menu
        ");
        $stmtDeleteResep->execute([':id_menu' => $idMenu]);

        if (empty($resepBahan)) {
            return;
        }

        $resepTerkumpul = [];
        foreach ($resepBahan as $index => $idBahan) {
            $idBahanInt = (int) $idBahan;
            $takaran = (float) ($resepTakaran[$index] ?? 0);

            if ($idBahanInt > 0 && $takaran > 0) {
                $resepTerkumpul[$idBahanInt] = ($resepTerkumpul[$idBahanInt] ?? 0) + $takaran;
            }
        }

        if (empty($resepTerkumpul)) {
            return;
        }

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

        foreach ($resepTerkumpul as $idBahanInt => $takaran) {
            $stmtInsertResep->execute([
                ':id_menu' => $idMenu,
                ':id_bahan' => $idBahanInt,
                ':jumlah_pemakaian' => $takaran,
            ]);
        }
    }

    /**
     * Menyimpan atau memperbarui opsi varian beserta bahan terikat untuk menu.
     */
    public function simpanOpsiVarianMenu(int $idMenu, array $grupOpsiInput): void
    {
        // Hapus opsi lama menu ini (ON DELETE CASCADE otomatis membersihkan menu_opsi_bahan)
        $stmtHapusOpsi = $this->pdo->prepare("DELETE FROM menu_opsi WHERE id_menu = :id_menu");
        $stmtHapusOpsi->execute([':id_menu' => $idMenu]);

        if (empty($grupOpsiInput)) {
            return;
        }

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

        foreach ($grupOpsiInput as $grup) {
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

    /**
     * Menyimpan atau memperbarui pemetaan master add-on pada menu.
     */
    public function simpanMenuAddon(int $idMenu, array $addonIds): void
    {
        $stmtHapusMenuAddon = $this->pdo->prepare("DELETE FROM menu_addon WHERE id_menu = :id_menu");
        $stmtHapusMenuAddon->execute([':id_menu' => $idMenu]);

        if (empty($addonIds)) {
            return;
        }

        $stmtInsertMenuAddon = $this->pdo->prepare("
            INSERT INTO menu_addon (id_menu, id_addon)
            VALUES (:id_menu, :id_addon)
            ON CONFLICT DO NOTHING
        ");

        foreach ($addonIds as $idAddon) {
            $idAddon = (int) $idAddon;
            if ($idAddon > 0) {
                $stmtInsertMenuAddon->execute([
                    ':id_menu' => $idMenu,
                    ':id_addon' => $idAddon,
                ]);
            }
        }
    }
}
