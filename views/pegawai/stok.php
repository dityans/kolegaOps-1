
<?php
// views/pegawai/stok.php
// Tampilan Estimasi Stok Menu untuk Kasir KolegaOps

$daftarMenu = $daftarMenu ?? [];

$jumlahMenu = $jumlahMenu ?? count($daftarMenu);
$jumlahTersedia = $jumlahTersedia ?? 0;
$jumlahMenipis = $jumlahMenipis ?? 0;
$jumlahHabis = $jumlahHabis ?? 0;

$pesanSukses = $pesanSukses ?? null;
$pesanError = $pesanError ?? null;

function eStokMenuKasir($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiahStokMenuKasir($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function formatJumlahStokMenuKasir($angka): string
{
    if ($angka === null) {
        return 'Tidak dibatasi';
    }

    return number_format((int) $angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stok Menu - KolegaOps Warkop Kolega</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            navy: '#122B70',
                            darkNavy: '#0A1B46',
                            lightNavy: '#1D3B8A',
                            skyBlue: '#38BDF8',
                            bgLight: '#F8FAFC'
                        }
                    }
                }
            }
        };
    </script>
</head>

<body class="bg-brand-bgLight text-slate-800 min-h-screen flex text-base">

<?php include BASE_PATH . '/views/layouts/sidebar.php'; ?>

<main class="flex-1 min-w-0 p-4 md:p-8 overflow-y-auto min-h-screen">

    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-6 border-b border-slate-200 mb-6 bg-white px-5 md:px-8 py-6 rounded-2xl shadow-sm">
        <div>
            <h2 class="text-2xl md:text-3xl font-extrabold text-slate-900">
                Stok Menu
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Perkiraan jumlah menu yang masih dapat dibuat
                &bull;
                <?= eStokMenuKasir($tanggal_hari_ini ?? date('d-m-Y')) ?>
            </p>
        </div>

        <div class="text-sm text-slate-500">
            <span class="font-semibold text-brand-navy">
                <?= (int) $jumlahMenu ?> menu aktif
            </span>
        </div>
    </header>

    <?php if (!empty($pesanSukses)): ?>
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-sm">
            <?= eStokMenuKasir($pesanSukses) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($pesanError)): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-semibold text-sm">
            <?= eStokMenuKasir($pesanError) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

        <div class="bg-brand-navy text-white p-5 rounded-2xl shadow-sm">
            <p class="text-xs font-bold text-blue-200 uppercase tracking-wider">
                TOTAL MENU
            </p>

            <h3 class="text-3xl font-extrabold mt-3">
                <?= (int) $jumlahMenu ?>
            </h3>

            <p class="text-xs text-blue-200 mt-1">
                Menu aktif dalam katalog
            </p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-sm">
            <p class="text-xs font-bold text-emerald-600 uppercase tracking-wider">
                TERSEDIA
            </p>

            <h3 class="text-3xl font-extrabold text-emerald-600 mt-3">
                <?= (int) $jumlahTersedia ?>
            </h3>

            <p class="text-xs text-slate-500 mt-1">
                Dapat dipesan pelanggan
            </p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm">
            <p class="text-xs font-bold text-amber-600 uppercase tracking-wider">
                STOK MENIPIS
            </p>

            <h3 class="text-3xl font-extrabold text-amber-600 mt-3">
                <?= (int) $jumlahMenipis ?>
            </h3>

            <p class="text-xs text-slate-500 mt-1">
                Tersisa maksimal 5 porsi
            </p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-red-200 shadow-sm">
            <p class="text-xs font-bold text-red-600 uppercase tracking-wider">
                HABIS
            </p>

            <h3 class="text-3xl font-extrabold text-red-600 mt-3">
                <?= (int) $jumlahHabis ?>
            </h3>

            <p class="text-xs text-slate-500 mt-1">
                Tidak dapat dipesan
            </p>
        </div>

    </div>

    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm mb-6">

        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">

            <div class="md:col-span-8">
                <label for="cariMenuStok"
                       class="block text-xs font-bold text-slate-500 mb-2">
                    Cari Menu
                </label>

                <input
                    type="text"
                    id="cariMenuStok"
                    placeholder="Masukkan nama menu atau kategori..."
                    oninput="filterMenuStok()"
                    class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-brand-skyBlue"
                >
            </div>

            <div class="md:col-span-4">
                <label for="filterStatusMenu"
                       class="block text-xs font-bold text-slate-500 mb-2">
                    Filter Ketersediaan
                </label>

                <select
                    id="filterStatusMenu"
                    onchange="filterMenuStok()"
                    class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-brand-skyBlue"
                >
                    <option value="">Semua Status</option>
                    <option value="Tersedia">Tersedia</option>
                    <option value="Stok Menipis">Stok Menipis</option>
                    <option value="Habis">Habis</option>
                </select>
            </div>

        </div>

    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="px-5 md:px-6 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-900">
                Daftar Estimasi Stok Menu
            </h3>
        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm" id="tabelStokMenu">

                <thead class="bg-brand-darkNavy text-white">
                    <tr>
                        <th class="p-4 pl-6">NO</th>
                        <th class="p-4">NAMA MENU</th>
                        <th class="p-4">KATEGORI</th>
                        <th class="p-4">ESTIMASI STOK</th>
                        <th class="p-4">HARGA JUAL</th>
                        <th class="p-4">STATUS</th>
                    </tr>
                </thead>

                <tbody class="font-medium text-slate-800">

                <?php if (empty($daftarMenu)): ?>

                    <tr>
                        <td colspan="6" class="p-10 text-center text-slate-400">
                            Belum ada menu aktif yang dapat ditampilkan.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($daftarMenu as $index => $menu): ?>

                        <?php
                            $status = $menu['status_ketersediaan'] ?? 'Habis';

                            $estimasi = array_key_exists('estimasi_stok', $menu)
                                ? $menu['estimasi_stok']
                                : 0;

                            $statusClass = 'bg-emerald-100 text-emerald-700';

                            if ($status === 'Stok Menipis') {
                                $statusClass = 'bg-amber-100 text-amber-700';
                            } elseif ($status === 'Habis') {
                                $statusClass = 'bg-red-100 text-red-700';
                            }
                        ?>

                        <tr
                            class="baris-menu-stok border-b border-slate-100 hover:bg-blue-50/60 <?= $index % 2 === 1 ? 'bg-slate-50/50' : 'bg-white' ?>"
                            data-status="<?= eStokMenuKasir($status) ?>"
                        >

                            <td class="p-4 pl-6 text-slate-400">
                                <?= $index + 1 ?>
                            </td>

                            <td class="p-4">
                                <p class="font-bold text-brand-navy">
                                    <?= eStokMenuKasir($menu['nama'] ?? '-') ?>
                                </p>
                            </td>

                            <td class="p-4 text-slate-600">
                                <?= eStokMenuKasir($menu['kategori'] ?? '-') ?>
                            </td>

                            <td class="p-4 text-sm font-medium <?= $status === 'Habis' ? 'text-red-600' : 'text-slate-700' ?>">
                                <?= eStokMenuKasir(formatJumlahStokMenuKasir($estimasi)) ?>

                                <?php if ($estimasi !== null): ?>
                                    <span class="text-sm text-slate-500">
                                        porsi
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="p-4 font-medium text-slate-700">
                                <?= eStokMenuKasir(rupiahStokMenuKasir($menu['harga'] ?? 0)) ?>
                            </td>

                            <td class="p-4">
                                <span class="inline-flex px-3 py-1.5 rounded-lg text-xs font-bold <?= $statusClass ?>">
                                    <?= eStokMenuKasir($status) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="px-5 md:px-6 py-4 bg-slate-50 border-t border-slate-100">
            <p class="text-xs text-slate-500" id="jumlahHasilMenu">
                Menampilkan <?= count($daftarMenu) ?> dari <?= count($daftarMenu) ?> menu
            </p>
        </div>

    </div>

</main>

<script>
    function filterMenuStok() {
        const pencarian = document
            .getElementById('cariMenuStok')
            .value
            .toLowerCase()
            .trim();

        const statusFilter = document
            .getElementById('filterStatusMenu')
            .value;

        const baris = document.querySelectorAll('.baris-menu-stok');

        let jumlahTampil = 0;

        baris.forEach(row => {
            const nama = row.cells[1].textContent.toLowerCase();
            const kategori = row.cells[2].textContent.toLowerCase();
            const status = row.getAttribute('data-status');

            const cocokPencarian =
                pencarian === '' ||
                nama.includes(pencarian) ||
                kategori.includes(pencarian);

            const cocokStatus =
                statusFilter === '' ||
                status === statusFilter;

            if (cocokPencarian && cocokStatus) {
                row.style.display = '';
                jumlahTampil++;
            } else {
                row.style.display = 'none';
            }
        });

        document.getElementById('jumlahHasilMenu').textContent =
            `Menampilkan ${jumlahTampil} dari ${baris.length} menu`;
    }
</script>

</body>
</html>
