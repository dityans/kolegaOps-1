
<?php
// models/TransaksiModel.php
// Model Transaksi Penjualan KolegaOps POS Warkop

class TransaksiModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getStatistikHariIni(): array
    {
        $sqlHariIni = "
            SELECT
                COALESCE(SUM(total), 0) AS total_penjualan,
                COUNT(id_transaksi) AS jumlah_transaksi,
                COALESCE(SUM(CASE WHEN LOWER(metode_pembayaran) IN ('tunai', 'cash') THEN total ELSE 0 END), 0) AS total_cash,
                COALESCE(SUM(CASE WHEN LOWER(metode_pembayaran) = 'qris' THEN total ELSE 0 END), 0) AS total_qris
            FROM transaksi
            WHERE DATE(create_at) = CURRENT_DATE
        ";

        $stmtHariIni = $this->pdo->query($sqlHariIni);

        $hariIni = $stmtHariIni->fetch(PDO::FETCH_ASSOC) ?: [
            'total_penjualan' => 0,
            'jumlah_transaksi' => 0,
            'total_cash' => 0,
            'total_qris' => 0,
        ];

        $sqlKemarin = "
            SELECT COALESCE(SUM(total), 0)
            FROM transaksi
            WHERE DATE(create_at) = CURRENT_DATE - INTERVAL '1 day'
        ";

        $totalKemarin = (float) $this->pdo->query($sqlKemarin)->fetchColumn();

        $totalHariIni = (float) $hariIni['total_penjualan'];
        $jumlahTrx = (int) $hariIni['jumlah_transaksi'];

        $rataRata = $jumlahTrx > 0
            ? $totalHariIni / $jumlahTrx
            : 0;

        $persenTeks = '0% vs kemarin';

        if ($totalKemarin > 0) {
            $selisih = (($totalHariIni - $totalKemarin) / $totalKemarin) * 100;
            $tanda = $selisih >= 0 ? '▲' : '▼';
            $persenTeks = sprintf('%s %.1f%% vs kemarin', $tanda, abs($selisih));
        } elseif ($totalHariIni > 0) {
            $persenTeks = '▲ 100% vs kemarin';
        }

        return [
            'total_penjualan' => $totalHariIni,
            'jumlah_transaksi' => $jumlahTrx,
            'total_cash' => (float) $hariIni['total_cash'],
            'total_qris' => (float) $hariIni['total_qris'],
            'rata_rata' => $rataRata,
            'persen_vs_kemarin' => $persenTeks,
        ];
    }

    public function getPendapatan7Hari(): array
    {
        $sql = "
            SELECT
                d.date::date AS tanggal,
                TO_CHAR(d.date, 'Dy') AS hari_eng,
                COALESCE(SUM(t.total), 0) AS total
            FROM generate_series(
                CURRENT_DATE - INTERVAL '6 days',
                CURRENT_DATE,
                INTERVAL '1 day'
            ) AS d(date)
            LEFT JOIN transaksi t ON DATE(t.create_at) = d.date::date
            GROUP BY d.date
            ORDER BY d.date ASC
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $petaHari = [
            'Mon' => 'Sen',
            'Tue' => 'Sel',
            'Wed' => 'Rab',
            'Thu' => 'Kam',
            'Fri' => 'Jum',
            'Sat' => 'Sab',
            'Sun' => 'Min',
        ];

        $maxNominal = 0;
        $totalMingguan = 0;

        foreach ($rows as $r) {
            $val = (float) $r['total'];
            $totalMingguan += $val;

            if ($val > $maxNominal) {
                $maxNominal = $val;
            }
        }

        $hasil = [];
        $today = date('Y-m-d');

        foreach ($rows as $r) {
            $nominal = (float) $r['total'];
            $tgl = $r['tanggal'];

            $tinggiPersen = $maxNominal > 0
                ? round(($nominal / $maxNominal) * 100)
                : 12;

            if ($tinggiPersen < 12) {
                $tinggiPersen = 12;
            }

            if ($nominal >= 1000000) {
                $labelNominal = number_format($nominal / 1000000, 1, ',', '.') . ' jt';
            } elseif ($nominal >= 1000) {
                $labelNominal = number_format($nominal / 1000, 0, ',', '.') . ' rb';
            } else {
                $labelNominal = (string) $nominal;
            }

            $hasil[] = [
                'tanggal' => $tgl,
                'hari' => $petaHari[$r['hari_eng']] ?? $r['hari_eng'],
                'nominal' => $nominal,
                'label_nominal' => $labelNominal,
                'tinggi_persen' => $tinggiPersen,
                'is_today' => ($tgl === $today),
            ];
        }

        return [
            'daftar_hari' => $hasil,
            'total_mingguan' => $totalMingguan
        ];
    }

    public function getTransaksiTerbaru(int $limit = 4): array
    {
        $sql = "
            SELECT
                t.id_transaksi,
                t.kode_transaksi,
                t.total,
                t.metode_pembayaran,
                t.create_at,
                COALESCE(u.username, 'Kasir') AS kasir
            FROM transaksi t
            LEFT JOIN users u ON t.id_user = u.id_user
            ORDER BY t.create_at DESC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTransaksiTerbaruKasir(int $id_user, int $limit = 4): array
    {
        $sql = "
            SELECT
                t.id_transaksi,
                t.kode_transaksi,
                t.total,
                t.metode_pembayaran,
                TO_CHAR(t.create_at, 'HH24:MI') AS waktu,
                t.create_at
            FROM transaksi t
            WHERE t.id_user = :id_user
              AND DATE(t.create_at) = CURRENT_DATE
            ORDER BY t.create_at DESC, t.id_transaksi DESC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_user', $id_user, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRiwayatTransaksiFilter(
        string $tanggal = 'Semua',
        string $shift = 'Semua'
    ): array {
        $conditions = [];
        $params = [];

        if ($tanggal !== 'Semua' && !empty($tanggal)) {
            $conditions[] = "DATE(t.create_at) = :tanggal";
            $params[':tanggal'] = $tanggal;
        }

        if ($shift !== 'Semua' && !empty($shift)) {
            $conditions[] = "(s.nama_shift ILIKE :shift OR u.username ILIKE :shift)";
            $params[':shift'] = '%' . $shift . '%';
        }

        $whereClause = !empty($conditions)
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $sqlTrx = "
            SELECT
                t.id_transaksi,
                t.kode_transaksi,
                t.nama_customer,
                t.total_item,
                t.subtotal,
                t.diskon,
                t.total,
                t.metode_pembayaran,
                t.nominal_bayar,
                t.kembalian,
                t.catatan_transaksi,
                t.create_at,
                DATE(t.create_at) AS tanggal,
                TO_CHAR(t.create_at, 'HH24:MI') AS waktu,
                COALESCE(s.nama_shift, 'Umum') AS nama_shift,
                COALESCE(u.username, 'Kasir') AS nama_kasir
            FROM transaksi t
            LEFT JOIN shift s ON t.id_shift = s.id_shift
            LEFT JOIN users u ON t.id_user = u.id_user
            {$whereClause}
            ORDER BY t.create_at DESC, t.id_transaksi DESC
        ";

        $stmt = $this->pdo->prepare($sqlTrx);
        $stmt->execute($params);

        $daftarTrx = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($daftarTrx)) {
            return [];
        }

        $trxIds = array_column($daftarTrx, 'id_transaksi');
        $inClause = implode(',', array_fill(0, count($trxIds), '?'));

        $sqlItems = "
            SELECT
                dt.id_transaksi,
                dt.jumlah AS qty,
                dt.subtotal,
                dt.harga_satuan,
                COALESCE(m.nama_menu, 'Menu Dihapus') AS nama
            FROM detail_transaksi dt
            LEFT JOIN menu m ON dt.id_menu = m.id_menu
            WHERE dt.id_transaksi IN ({$inClause})
            ORDER BY dt.id_detail ASC
        ";

        $stmtItems = $this->pdo->prepare($sqlItems);
        $stmtItems->execute($trxIds);

        $allItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        $itemsMap = [];

        foreach ($allItems as $item) {
            $itemsMap[$item['id_transaksi']][] = [
                'nama' => $item['nama'],
                'qty' => (int) $item['qty'],
                'subtotal' => (float) $item['subtotal'],
                'harga_satuan' => (float) $item['harga_satuan'],
            ];
        }

        $hasil = [];

        foreach ($daftarTrx as $trx) {
            $tId = $trx['id_transaksi'];

            $hasil[] = [
                'id_transaksi' => (int) $trx['id_transaksi'],
                'id' => $trx['kode_transaksi'] ?: 'TRX-' . $trx['id_transaksi'],
                'kode' => $trx['kode_transaksi'],
                'waktu' => $trx['waktu'],
                'tanggal' => $trx['tanggal'],
                'tgl_teks' => function_exists('format_tanggal')
                    ? format_tanggal($trx['tanggal'])
                    : $trx['tanggal'],
                'shift' => $trx['nama_shift'] . ' · ' . ucfirst($trx['nama_kasir']),
                'nama_shift' => $trx['nama_shift'],
                'nama_kasir' => $trx['nama_kasir'],
                'metode' => strtolower(trim($trx['metode_pembayaran'])) === 'qris'
                    ? 'QRIS'
                    : 'Cash',
                'total' => (float) $trx['total'],
                'status' => 'Lunas',
                'customer' => $trx['nama_customer'] ?? '-',
                'items' => $itemsMap[$tId] ?? [],
            ];
        }

        return $hasil;
    }

    public function getTransaksiShiftAktif(string $tanggal, string $namaKasir): array
    {
        return $this->getRiwayatTransaksiFilter($tanggal, $namaKasir);
    }

    public function getRekapPembayaran(
        string $tanggal = 'Semua',
        string $shift = 'Semua'
    ): array {
        $conditions = [];
        $params = [];

        if ($tanggal !== 'Semua' && !empty($tanggal)) {
            $conditions[] = "DATE(t.create_at) = :tanggal";
            $params[':tanggal'] = $tanggal;
        }

        if ($shift !== 'Semua' && !empty($shift)) {
            $conditions[] = "(s.nama_shift ILIKE :shift OR u.username ILIKE :shift)";
            $params[':shift'] = '%' . $shift . '%';
        }

        $whereClause = !empty($conditions)
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN LOWER(t.metode_pembayaran) IN ('cash', 'tunai') THEN t.total ELSE 0 END), 0) AS total_cash,
                COALESCE(SUM(CASE WHEN LOWER(t.metode_pembayaran) = 'qris' THEN t.total ELSE 0 END), 0) AS total_qris,
                COALESCE(SUM(t.total), 0) AS total_omzet,
                COUNT(t.id_transaksi) AS jumlah_transaksi
            FROM transaksi t
            LEFT JOIN shift s ON t.id_shift = s.id_shift
            LEFT JOIN users u ON t.id_user = u.id_user
            {$whereClause}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_cash' => (float) ($row['total_cash'] ?? 0),
            'total_qris' => (float) ($row['total_qris'] ?? 0),
            'total_omzet' => (float) ($row['total_omzet'] ?? 0),
            'jumlah_transaksi' => (int) ($row['jumlah_transaksi'] ?? 0),
        ];
    }

    public function getRekapPembayaranShiftAktif(
        string $tanggal,
        string $namaKasir
    ): array {
        return $this->getRekapPembayaran($tanggal, $namaKasir);
    }

    public function getPenjualanShiftKasir(?int $id_shift, int $id_user): array
    {
        $conditions = ["t.id_user = :id_user"];
        $params = [':id_user' => $id_user];

        if ($id_shift && $id_shift > 0) {
            $conditions[] = "t.id_shift = :id_shift";
            $params[':id_shift'] = $id_shift;
        } else {
            $conditions[] = "DATE(t.create_at) = CURRENT_DATE";
        }

        $whereClause = 'WHERE ' . implode(' AND ', $conditions);

        $sql = "
            SELECT
                COALESCE(SUM(t.total), 0) AS total_penjualan,
                COUNT(t.id_transaksi) AS jumlah_transaksi,
                COALESCE(SUM(CASE WHEN LOWER(t.metode_pembayaran) IN ('tunai', 'cash') THEN t.total ELSE 0 END), 0) AS total_cash,
                COALESCE(SUM(CASE WHEN LOWER(t.metode_pembayaran) = 'qris' THEN t.total ELSE 0 END), 0) AS total_qris
            FROM transaksi t
            {$whereClause}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_penjualan' => (float) ($row['total_penjualan'] ?? 0),
            'jumlah_transaksi' => (int) ($row['jumlah_transaksi'] ?? 0),
            'total_cash' => (float) ($row['total_cash'] ?? 0),
            'total_qris' => (float) ($row['total_qris'] ?? 0),
        ];
    }

    /**
     * Menyimpan transaksi, mengurangi stok menu dan bahan baku,
     * serta mencatat riwayat pengurangan stok dari POS.
     */
    public function simpanTransaksi(array $data): array
    {
        $kode = 'KG-' . date('ymd') . '-' .
            str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);

        try {
            if (empty($data['items']) || !is_array($data['items'])) {
                throw new RuntimeException('Daftar pesanan masih kosong.');
            }

            $idUser = (int) ($data['id_user'] ?? 0);
            $idShift = (int) ($data['id_shift'] ?? 0);

            if ($idUser <= 0 || $idShift <= 0) {
                throw new RuntimeException('Akun kasir atau shift tidak valid.');
            }

            $this->pdo->beginTransaction();

            // 1. PASTIKAN SHIFT MASIH AKTIF DAN MILIK KASIR
            $sqlCekShift = "
                SELECT id_shift
                FROM shift
                WHERE id_shift = :id_shift
                  AND id_user = :id_user
                  AND status = 'buka'
                FOR UPDATE
            ";

            $stmtCekShift = $this->pdo->prepare($sqlCekShift);
            $stmtCekShift->execute([
                ':id_shift' => $idShift,
                ':id_user' => $idUser,
            ]);

            if (!$stmtCekShift->fetch(PDO::FETCH_ASSOC)) {
                throw new RuntimeException(
                    'Shift sudah ditutup atau bukan milik akun kasir ini.'
                );
            }

            // 2. QUERY PREPARED STATEMENTS UNTUK VALIDASI DAN PERHITUNGAN
            $stmtCekMenu = $this->pdo->prepare("
                SELECT id_menu, nama_menu, harga, stok_menu, status
                FROM menu
                WHERE id_menu = :id_menu
                FOR UPDATE
            ");

            $stmtCekOpsi = $this->pdo->prepare("
                SELECT id_opsi, id_menu, grup_opsi, nama_opsi, tambahan_harga
                FROM menu_opsi
                WHERE id_opsi = :id_opsi
            ");

            $stmtCekAddon = $this->pdo->prepare("
                SELECT id_addon, nama_addon, harga, id_bahan, jumlah_pemakaian, status
                FROM addon
                WHERE id_addon = :id_addon
            ");

            $stmtResep = $this->pdo->prepare("
                SELECT r.id_bahan, r.jumlah_pemakaian
                FROM resep r
                WHERE r.id_menu = :id_menu
                ORDER BY r.id_bahan ASC
            ");

            // Query untuk mengecek apakah menu memiliki baris resep (bahan baku)
            $stmtCekAdaResep = $this->pdo->prepare("
                SELECT COUNT(*) FROM resep WHERE id_menu = :id_menu
            ");

            $stmtOpsiBahan = $this->pdo->prepare("
                SELECT mob.id_bahan, mob.faktor_pengali
                FROM menu_opsi_bahan mob
                WHERE mob.id_opsi = :id_opsi
            ");

            // 3. PROSES & VALIDASI HARGA SELURUH ITEM DARI DATABASE
            $processedItems = [];
            $subtotalKalkulasi = 0.0;
            $totalItemKalkulasi = 0;

            foreach ($data['items'] as $item) {
                $idMenu = (int) ($item['id_menu'] ?? $item['id'] ?? 0);
                $jumlah = (int) ($item['jumlah'] ?? $item['qty'] ?? 0);

                if ($idMenu <= 0 || $jumlah <= 0) {
                    throw new RuntimeException('Data menu atau jumlah pesanan tidak valid.');
                }

                $stmtCekMenu->execute([':id_menu' => $idMenu]);
                $menu = $stmtCekMenu->fetch(PDO::FETCH_ASSOC);

                if (!$menu) {
                    throw new RuntimeException("Menu dengan ID {$idMenu} tidak ditemukan.");
                }

                $statusMenu = strtolower(trim((string) ($menu['status'] ?? '')));
                if (!in_array($statusMenu, ['aktif', 'tersedia'], true)) {
                    throw new RuntimeException("Menu '{$menu['nama_menu']}' saat ini tidak tersedia.");
                }

                $hargaDasar = (float) $menu['harga'];
                $totalTambahanOpsi = 0.0;
                $daftarOpsiValid = [];

                // Ambil ID opsi yang dipilih
                $opsiIds = [];
                if (!empty($item['opsi_ids']) && is_array($item['opsi_ids'])) {
                    $opsiIds = array_map('intval', $item['opsi_ids']);
                } elseif (!empty($item['opsi']) && is_array($item['opsi'])) {
                    foreach ($item['opsi'] as $o) {
                        $oId = (int) (is_array($o) ? ($o['id_opsi'] ?? 0) : $o);
                        if ($oId > 0) $opsiIds[] = $oId;
                    }
                }

                // Ambil data opsi dari DB & pastikan opsi milik menu ini (maks 1 per grup)
                $grupDipilih = [];
                foreach ($opsiIds as $idOpsi) {
                    $stmtCekOpsi->execute([':id_opsi' => $idOpsi]);
                    $rowOpsi = $stmtCekOpsi->fetch(PDO::FETCH_ASSOC);

                    if (!$rowOpsi) {
                        throw new RuntimeException("Pilihan opsi dengan ID {$idOpsi} tidak ditemukan.");
                    }

                    if ((int) $rowOpsi['id_menu'] !== $idMenu) {
                        throw new RuntimeException("Opsi '{$rowOpsi['nama_opsi']}' tidak berlaku untuk menu '{$menu['nama_menu']}'.");
                    }

                    $grupOpsiNama = $rowOpsi['grup_opsi'];
                    if (isset($grupDipilih[$grupOpsiNama])) {
                        throw new RuntimeException("Hanya boleh memilih maksimal 1 opsi untuk grup '{$grupOpsiNama}'.");
                    }
                    $grupDipilih[$grupOpsiNama] = true;

                    $tambahanOpsi = (float) $rowOpsi['tambahan_harga'];
                    $totalTambahanOpsi += $tambahanOpsi;

                    $daftarOpsiValid[] = $rowOpsi;
                }

                // Ambil ID addon yang dipilih
                $addonIds = [];
                if (!empty($item['addon_ids']) && is_array($item['addon_ids'])) {
                    $addonIds = array_map('intval', $item['addon_ids']);
                } elseif (!empty($item['addon']) && is_array($item['addon'])) {
                    foreach ($item['addon'] as $a) {
                        $aId = (int) (is_array($a) ? ($a['id_addon'] ?? 0) : $a);
                        if ($aId > 0) $addonIds[] = $aId;
                    }
                }

                $totalTambahanAddon = 0.0;
                $daftarAddonValid = [];

                foreach ($addonIds as $idAddon) {
                    $stmtCekAddon->execute([':id_addon' => $idAddon]);
                    $rowAddon = $stmtCekAddon->fetch(PDO::FETCH_ASSOC);

                    if (!$rowAddon) {
                        throw new RuntimeException("Add-On dengan ID {$idAddon} tidak ditemukan.");
                    }

                    $totalTambahanAddon += (float) $rowAddon['harga'];
                    $daftarAddonValid[] = $rowAddon;
                }

                $hargaSatuanItem = $hargaDasar + $totalTambahanOpsi + $totalTambahanAddon;
                $subtotalItem = $hargaSatuanItem * $jumlah;

                $subtotalKalkulasi += $subtotalItem;
                $totalItemKalkulasi += $jumlah;

                // Format catatan_item ringkasan (opsi, add-on, catatan)
                $catatanMurni = !empty($item['catatan']) ? trim((string) $item['catatan']) : '';
                $ringkasanBagian = [];

                if (!empty($daftarOpsiValid)) {
                    $ringkasanBagian[] = implode(', ', array_map(fn($o) => $o['grup_opsi'] . ': ' . $o['nama_opsi'], $daftarOpsiValid));
                }
                if (!empty($daftarAddonValid)) {
                    $ringkasanBagian[] = 'Topping: ' . implode(', ', array_map(fn($a) => $a['nama_addon'], $daftarAddonValid));
                }
                if ($catatanMurni !== '') {
                    $ringkasanBagian[] = 'Catatan: ' . $catatanMurni;
                }

                $catatanItemDetail = !empty($ringkasanBagian) ? implode(' | ', $ringkasanBagian) : null;

                // Cek apakah menu memiliki resep bahan baku
                $stmtCekAdaResep->execute([':id_menu' => $idMenu]);
                $punyaResep = (int) $stmtCekAdaResep->fetchColumn() > 0;

                $processedItems[] = [
                    'id_menu' => $idMenu,
                    'menu' => $menu,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $hargaSatuanItem,
                    'subtotal' => $subtotalItem,
                    'catatan_item' => $catatanItemDetail,
                    'opsi' => $daftarOpsiValid,
                    'addon' => $daftarAddonValid,
                    'punya_resep' => $punyaResep,
                ];
            }

            // 4. HITUNG DISKON DAN TOTAL TRANSAKSI
            $diskon = max(0, (float) ($data['diskon'] ?? 0));
            $diskon = min($diskon, $subtotalKalkulasi);
            $total = max(0, $subtotalKalkulasi - $diskon);

            $metodeBayar = strtolower(trim((string) ($data['metode_pembayaran'] ?? 'tunai'))) === 'qris'
                ? 'qris'
                : 'tunai';

            $nominalBayar = $metodeBayar === 'qris'
                ? $total
                : max(0, (float) ($data['nominal_bayar'] ?? 0));

            if ($metodeBayar === 'tunai' && $nominalBayar < $total) {
                throw new RuntimeException('Uang yang diterima kurang dari total tagihan pesanan!');
            }

            $kembalian = max(0, $nominalBayar - $total);

            // 5. SIMPAN HEADER TRANSAKSI
            $sqlTrx = "
                INSERT INTO transaksi (
                    kode_transaksi,
                    nama_customer,
                    total_item,
                    subtotal,
                    diskon,
                    total,
                    metode_pembayaran,
                    nominal_bayar,
                    kembalian,
                    catatan_transaksi,
                    id_user,
                    id_shift
                ) VALUES (
                    :kode,
                    :nama_customer,
                    :total_item,
                    :subtotal,
                    :diskon,
                    :total,
                    :metode_pembayaran,
                    :nominal_bayar,
                    :kembalian,
                    :catatan_transaksi,
                    :id_user,
                    :id_shift
                )
                RETURNING id_transaksi
            ";

            $stmtTrx = $this->pdo->prepare($sqlTrx);
            $stmtTrx->execute([
                ':kode' => $kode,
                ':nama_customer' => $data['nama_customer'] ?? null,
                ':total_item' => $totalItemKalkulasi,
                ':subtotal' => $subtotalKalkulasi,
                ':diskon' => $diskon,
                ':total' => $total,
                ':metode_pembayaran' => $metodeBayar,
                ':nominal_bayar' => $nominalBayar,
                ':kembalian' => $kembalian,
                ':catatan_transaksi' => $data['catatan_transaksi'] ?? null,
                ':id_user' => $idUser,
                ':id_shift' => $idShift,
            ]);

            $idTransaksi = (int) $stmtTrx->fetchColumn();

            if ($idTransaksi <= 0) {
                throw new RuntimeException('Gagal menyimpan data transaksi.');
            }

            // 6. SIMPAN DETAIL_TRANSAKSI & DETAIL_TRANSAKSI_OPSI
            $sqlDetail = "
                INSERT INTO detail_transaksi (
                    id_transaksi,
                    id_menu,
                    jumlah,
                    harga_satuan,
                    subtotal,
                    catatan_item
                ) VALUES (
                    :id_transaksi,
                    :id_menu,
                    :jumlah,
                    :harga_satuan,
                    :subtotal,
                    :catatan_item
                )
                RETURNING id_detail
            ";
            $stmtDetail = $this->pdo->prepare($sqlDetail);

            $sqlDetailOpsi = "
                INSERT INTO detail_transaksi_opsi (
                    id_detail,
                    jenis,
                    id_referensi,
                    nama_pilihan,
                    harga_tambahan
                ) VALUES (
                    :id_detail,
                    :jenis,
                    :id_referensi,
                    :nama_pilihan,
                    :harga_tambahan
                )
            ";
            $stmtDetailOpsi = $this->pdo->prepare($sqlDetailOpsi);

            $sqlKurangMenu = "
                UPDATE menu
                SET stok_menu = stok_menu - :jumlah,
                    update_at = CURRENT_TIMESTAMP
                WHERE id_menu = :id_menu
                  AND stok_menu >= :jumlah_cek
            ";
            $stmtKurangMenu = $this->pdo->prepare($sqlKurangMenu);

            foreach ($processedItems as $pItem) {
                $idMenu = $pItem['id_menu'];
                $jumlah = $pItem['jumlah'];

                $stmtDetail->execute([
                    ':id_transaksi' => $idTransaksi,
                    ':id_menu' => $idMenu,
                    ':jumlah' => $jumlah,
                    ':harga_satuan' => $pItem['harga_satuan'],
                    ':subtotal' => $pItem['subtotal'],
                    ':catatan_item' => $pItem['catatan_item'],
                ]);

                $idDetail = (int) $stmtDetail->fetchColumn();

                // Simpan opsi terpilih ke detail_transaksi_opsi
                foreach ($pItem['opsi'] as $opsiRow) {
                    $namaPilihan = $opsiRow['grup_opsi'] . ': ' . $opsiRow['nama_opsi'];
                    $stmtDetailOpsi->execute([
                        ':id_detail' => $idDetail,
                        ':jenis' => 'opsi',
                        ':id_referensi' => (int) $opsiRow['id_opsi'],
                        ':nama_pilihan' => $namaPilihan,
                        ':harga_tambahan' => (float) $opsiRow['tambahan_harga'],
                    ]);
                }

                // Simpan addon terpilih ke detail_transaksi_opsi
                foreach ($pItem['addon'] as $addonRow) {
                    $stmtDetailOpsi->execute([
                        ':id_detail' => $idDetail,
                        ':jenis' => 'addon',
                        ':id_referensi' => (int) $addonRow['id_addon'],
                        ':nama_pilihan' => $addonRow['nama_addon'],
                        ':harga_tambahan' => (float) $addonRow['harga'],
                    ]);
                }

                // Kurangi stok_menu HANYA jika menu ini TIDAK memiliki resep bahan baku.
                // Jika menu punya resep, stok dikurangi melalui kalkulasi bahan baku (langkah 7-8),
                // bukan dari stok_menu — sehingga menu dengan stok_menu=0 tidak memblokir transaksi.
                if (!$pItem['punya_resep'] && $pItem['menu']['stok_menu'] !== null) {
                    if ((float) $pItem['menu']['stok_menu'] < $jumlah) {
                        throw new RuntimeException("Stok produk '{$pItem['menu']['nama_menu']}' tidak mencukupi.");
                    }

                    $stmtKurangMenu->execute([
                        ':jumlah' => $jumlah,
                        ':id_menu' => $idMenu,
                        ':jumlah_cek' => $jumlah,
                    ]);

                    if ($stmtKurangMenu->rowCount() !== 1) {
                        throw new RuntimeException("Gagal memperbarui stok produk '{$pItem['menu']['nama_menu']}'.");
                    }
                }
            }

            // 7. KALKULASI KEBUTUHAN BAHAN BAKU AGREGAT (RESEP + OPSI_BAHAN + ADDON)
            $kebutuhanBahan = []; // [$idBahan => float totalKebutuhan]
            $menuBahanRef = [];   // [$idBahan => id_menu]

            foreach ($processedItems as $pItem) {
                $idMenu = $pItem['id_menu'];
                $jumlah = $pItem['jumlah'];

                // 7A. Ambil faktor pengali per bahan dari opsi varian yang dipilih pada item ini
                $faktorPerBahan = [];
                foreach ($pItem['opsi'] as $o) {
                    $idOpsi = (int) $o['id_opsi'];
                    $stmtOpsiBahan->execute([':id_opsi' => $idOpsi]);
                    $rowsOpsiBahan = $stmtOpsiBahan->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($rowsOpsiBahan as $ob) {
                        $idB = (int) $ob['id_bahan'];
                        $f = (float) $ob['faktor_pengali'];
                        if (!isset($faktorPerBahan[$idB])) {
                            $faktorPerBahan[$idB] = $f;
                        } else {
                            // Jika ada beberapa opsi mengikat bahan yang sama, kalikan faktor pengalinya
                            $faktorPerBahan[$idB] *= $f;
                        }
                    }
                }

                // 7B. Kebutuhan dari resep menu
                $stmtResep->execute([':id_menu' => $idMenu]);
                $daftarResep = $stmtResep->fetchAll(PDO::FETCH_ASSOC);

                foreach ($daftarResep as $r) {
                    $idBahan = (int) $r['id_bahan'];
                    $pemakaian = (float) $r['jumlah_pemakaian'];
                    $faktorEfektif = isset($faktorPerBahan[$idBahan]) ? (float) $faktorPerBahan[$idBahan] : 1.00;

                    $kebutuhanResep = $pemakaian * $faktorEfektif * $jumlah;

                    if (!isset($kebutuhanBahan[$idBahan])) {
                        $kebutuhanBahan[$idBahan] = 0.0;
                    }
                    $kebutuhanBahan[$idBahan] += $kebutuhanResep;
                    $menuBahanRef[$idBahan] = $idMenu;
                }

                // 7C. Kebutuhan dari addon terpilih
                foreach ($pItem['addon'] as $a) {
                    $idBahanAddon = !empty($a['id_bahan']) ? (int) $a['id_bahan'] : 0;
                    $pemakaianAddon = (float) ($a['jumlah_pemakaian'] ?? 0);

                    if ($idBahanAddon > 0 && $pemakaianAddon > 0) {
                        $kebutuhanAddon = $pemakaianAddon * $jumlah;
                        if (!isset($kebutuhanBahan[$idBahanAddon])) {
                            $kebutuhanBahan[$idBahanAddon] = 0.0;
                        }
                        $kebutuhanBahan[$idBahanAddon] += $kebutuhanAddon;
                        if (!isset($menuBahanRef[$idBahanAddon])) {
                            $menuBahanRef[$idBahanAddon] = $idMenu;
                        }
                    }
                }
            }

            // 8. EKSEKUSI PEMOTONGAN STOK BAHAN BAKU & PENCATATAN RIWAYAT MUTASI POS
            // Urutkan id_bahan untuk mencegah potensi deadlock database
            ksort($kebutuhanBahan);

            $sqlCekBahan = "
                SELECT id_bahan, nama_bahan, stok_bahan, satuan, minimum_stok
                FROM bahan_baku
                WHERE id_bahan = :id_bahan
                FOR UPDATE
            ";
            $stmtCekBahan = $this->pdo->prepare($sqlCekBahan);

            $sqlKurangBahan = "
                UPDATE bahan_baku
                SET stok_bahan = stok_bahan - :kurang,
                    status_stok = CASE
                        WHEN (stok_bahan - :kurang_status) <= 0 THEN 'habis'
                        WHEN (stok_bahan - :kurang_status2) <= COALESCE(minimum_stok, 0) THEN 'menipis'
                        ELSE 'aman'
                    END,
                    update_at = CURRENT_TIMESTAMP
                WHERE id_bahan = :id_bahan
                  AND stok_bahan >= :kurang_batas
            ";
            $stmtKurangBahan = $this->pdo->prepare($sqlKurangBahan);

            $sqlRiwayatPOS = "
                INSERT INTO riwayat_stok (
                    id_bahan,
                    id_menu,
                    id_user,
                    id_transaksi,
                    nama_bahan,
                    satuan,
                    jenis,
                    jumlah,
                    stok_sebelum,
                    stok_sesudah,
                    sumber,
                    keterangan
                ) VALUES (
                    :id_bahan,
                    :id_menu,
                    :id_user,
                    :id_transaksi,
                    :nama_bahan,
                    :satuan,
                    'keluar',
                    :jumlah,
                    :stok_sebelum,
                    :stok_sesudah,
                    'pos',
                    :keterangan
                )
            ";
            $stmtRiwayatPOS = $this->pdo->prepare($sqlRiwayatPOS);

            foreach ($kebutuhanBahan as $idBahan => $totalKebutuhan) {
                // Jika kebutuhan suatu bahan bernilai 0 (misal No Sugar), lewati pemotongan dan jangan catat mutasi 0
                if ($totalKebutuhan <= 0) {
                    continue;
                }

                $stmtCekBahan->execute([':id_bahan' => $idBahan]);
                $bahan = $stmtCekBahan->fetch(PDO::FETCH_ASSOC);

                if (!$bahan) {
                    throw new RuntimeException("Bahan baku dengan ID {$idBahan} tidak ditemukan.");
                }

                $stokSebelum = (float) $bahan['stok_bahan'];

                if ($stokSebelum < $totalKebutuhan) {
                    throw new RuntimeException(
                        "Stok bahan baku '{$bahan['nama_bahan']}' tidak mencukupi. Tersedia: {$stokSebelum} {$bahan['satuan']}, Dibutuhkan: {$totalKebutuhan} {$bahan['satuan']}."
                    );
                }

                $stokSesudah = $stokSebelum - $totalKebutuhan;

                $stmtKurangBahan->execute([
                    ':kurang' => $totalKebutuhan,
                    ':kurang_status' => $totalKebutuhan,
                    ':kurang_status2' => $totalKebutuhan,
                    ':kurang_batas' => $totalKebutuhan,
                    ':id_bahan' => $idBahan,
                ]);

                if ($stmtKurangBahan->rowCount() !== 1) {
                    throw new RuntimeException("Gagal memperbarui stok bahan baku '{$bahan['nama_bahan']}'.");
                }

                $stmtRiwayatPOS->execute([
                    ':id_bahan' => $idBahan,
                    ':id_menu' => $menuBahanRef[$idBahan] ?? null,
                    ':id_user' => $idUser,
                    ':id_transaksi' => $idTransaksi,
                    ':nama_bahan' => $bahan['nama_bahan'],
                    ':satuan' => $bahan['satuan'],
                    ':jumlah' => $totalKebutuhan,
                    ':stok_sebelum' => $stokSebelum,
                    ':stok_sesudah' => $stokSesudah,
                    ':keterangan' => 'Pengurangan otomatis dari transaksi POS',
                ]);
            }

            // 9. SIMPAN SEMUA PERUBAHAN
            $this->pdo->commit();

            return [
                'success' => true,
                'id_transaksi' => $idTransaksi,
                'kode_transaksi' => $kode,
                'error' => '',
            ];

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                '[KolegaOps] simpanTransaksi error: ' .
                $e->getMessage()
            );

            return [
                'success' => false,
                'id_transaksi' => 0,
                'kode_transaksi' => '',
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getDetailTransaksi(int $id_transaksi): ?array
    {
        $sqlTrx = "
            SELECT
                t.id_transaksi,
                t.id_user,
                t.kode_transaksi,
                t.nama_customer,
                t.total_item,
                t.subtotal,
                t.diskon,
                t.total,
                t.metode_pembayaran,
                t.nominal_bayar,
                t.kembalian,
                t.catatan_transaksi,
                t.create_at,
                TO_CHAR(t.create_at, 'HH24:MI') AS waktu,
                DATE(t.create_at) AS tanggal,
                COALESCE(s.nama_shift, 'Umum') AS nama_shift,
                COALESCE(u.username, 'Kasir') AS nama_kasir
            FROM transaksi t
            LEFT JOIN shift s ON t.id_shift = s.id_shift
            LEFT JOIN users u ON t.id_user = u.id_user
            WHERE t.id_transaksi = :id_transaksi
            LIMIT 1
        ";

        $stmtTrx = $this->pdo->prepare($sqlTrx);
        $stmtTrx->bindValue(':id_transaksi', $id_transaksi, PDO::PARAM_INT);
        $stmtTrx->execute();

        $trx = $stmtTrx->fetch(PDO::FETCH_ASSOC);

        if (!$trx) {
            return null;
        }

        $sqlItems = "
            SELECT
                dt.id_detail,
                dt.jumlah AS qty,
                dt.harga_satuan,
                dt.subtotal,
                dt.catatan_item,
                COALESCE(m.nama_menu, 'Menu Dihapus') AS nama,
                COALESCE(m.nama_menu, 'Menu Dihapus') AS nama_menu,
                COALESCE(m.kategori, 'Umum') AS kategori
            FROM detail_transaksi dt
            LEFT JOIN menu m ON dt.id_menu = m.id_menu
            WHERE dt.id_transaksi = :id_transaksi
            ORDER BY dt.id_detail ASC
        ";

        $stmtItems = $this->pdo->prepare($sqlItems);
        $stmtItems->bindValue(':id_transaksi', $id_transaksi, PDO::PARAM_INT);
        $stmtItems->execute();

        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        $sqlOpsi = "
            SELECT id_detail_opsi, jenis, id_referensi, nama_pilihan, harga_tambahan
            FROM detail_transaksi_opsi
            WHERE id_detail = :id_detail
            ORDER BY jenis DESC, id_detail_opsi ASC
        ";
        $stmtOpsi = $this->pdo->prepare($sqlOpsi);

        foreach ($items as &$it) {
            $stmtOpsi->execute([':id_detail' => (int) $it['id_detail']]);
            $it['opsi_addon'] = $stmtOpsi->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($it);

        $trx['items'] = $items;

        return $trx;
    }
}
