<?php
// models/AddonModel.php
// Model Pengelolaan Master Add-On / Topping KolegaOps

class AddonModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Mengambil semua master add-on beserta informasi bahan baku jika ada.
     */
    public function getAllAddon(?string $status = null): array
    {
        $where = "";
        $params = [];

        if ($status !== null) {
            $where = "WHERE LOWER(a.status) = :status";
            $params[':status'] = strtolower($status);
        }

        $sql = "
            SELECT
                a.id_addon,
                a.nama_addon,
                a.harga,
                a.id_bahan,
                a.jumlah_pemakaian,
                a.status,
                a.create_at,
                a.update_at,
                b.nama_bahan,
                b.satuan,
                b.stok_bahan,
                b.status_stok
            FROM addon a
            LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
            {$where}
            ORDER BY
                CASE WHEN LOWER(a.status) = 'aktif' THEN 0 ELSE 1 END,
                a.nama_addon ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu master add-on berdasarkan ID.
     */
    public function getAddonById(int $id): ?array
    {
        $sql = "
            SELECT
                a.id_addon,
                a.nama_addon,
                a.harga,
                a.id_bahan,
                a.jumlah_pemakaian,
                a.status,
                b.nama_bahan,
                b.satuan,
                b.stok_bahan
            FROM addon a
            LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
            WHERE a.id_addon = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Menyimpan baru atau memperbarui master add-on.
     */
    public function simpanAddon(array $data): int|false
    {
        $id = isset($data['id_addon']) && (int) $data['id_addon'] > 0
            ? (int) $data['id_addon']
            : null;

        $nama = trim($data['nama_addon'] ?? '');
        $harga = max(0, (float) ($data['harga'] ?? 0));
        $idBahan = !empty($data['id_bahan']) && (int) $data['id_bahan'] > 0
            ? (int) $data['id_bahan']
            : null;
        $jumlahPemakaian = max(0, (float) ($data['jumlah_pemakaian'] ?? 0));
        $status = strtolower(trim($data['status'] ?? 'aktif'));
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = 'aktif';
        }

        if ($nama === '') {
            return false;
        }

        try {
            if ($id !== null) {
                $sql = "
                    UPDATE addon
                    SET nama_addon = :nama,
                        harga = :harga,
                        id_bahan = :id_bahan,
                        jumlah_pemakaian = :jumlah_pemakaian,
                        status = :status,
                        update_at = CURRENT_TIMESTAMP
                    WHERE id_addon = :id
                ";

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    ':nama' => $nama,
                    ':harga' => $harga,
                    ':id_bahan' => $idBahan,
                    ':jumlah_pemakaian' => $jumlahPemakaian,
                    ':status' => $status,
                    ':id' => $id,
                ]);

                return $id;
            }

            $sql = "
                INSERT INTO addon (
                    nama_addon,
                    harga,
                    id_bahan,
                    jumlah_pemakaian,
                    status
                ) VALUES (
                    :nama,
                    :harga,
                    :id_bahan,
                    :jumlah_pemakaian,
                    :status
                )
                RETURNING id_addon
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':nama' => $nama,
                ':harga' => $harga,
                ':id_bahan' => $idBahan,
                ':jumlah_pemakaian' => $jumlahPemakaian,
                ':status' => $status,
            ]);

            return (int) $stmt->fetchColumn();

        } catch (PDOException $e) {
            error_log('[AddonModel::simpanAddon] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Menghapus master add-on.
     */
    public function hapusAddon(int $id): bool
    {
        try {
            $sql = "DELETE FROM addon WHERE id_addon = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('[AddonModel::hapusAddon] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mengambil daftar add-on yang diaktifkan untuk menu tertentu, lengkap dengan stok bahan.
     */
    public function getAddonsByMenu(int $idMenu): array
    {
        $sql = "
            SELECT
                a.id_addon,
                a.nama_addon,
                a.harga,
                a.id_bahan,
                a.jumlah_pemakaian,
                a.status,
                b.nama_bahan,
                b.satuan,
                b.stok_bahan,
                CASE
                    WHEN a.id_bahan IS NULL OR a.jumlah_pemakaian <= 0 THEN TRUE
                    WHEN b.stok_bahan IS NOT NULL AND b.stok_bahan >= a.jumlah_pemakaian THEN TRUE
                    ELSE FALSE
                END AS stok_cukup
            FROM menu_addon ma
            JOIN addon a ON ma.id_addon = a.id_addon
            LEFT JOIN bahan_baku b ON a.id_bahan = b.id_bahan
            WHERE ma.id_menu = :id_menu
              AND LOWER(a.status) = 'aktif'
            ORDER BY a.nama_addon ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_menu' => $idMenu]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil daftar ID add-on yang terikat ke suatu menu.
     */
    public function getAddonIdsByMenu(int $idMenu): array
    {
        $sql = "SELECT id_addon FROM menu_addon WHERE id_menu = :id_menu";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_menu' => $idMenu]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
