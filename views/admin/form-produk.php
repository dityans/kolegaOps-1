
<?php
// views/admin/form-produk.php
// Form Tambah & Edit Produk, Resep, Opsi Varian, dan Add-On Menu - KolegaOps

$daftarKustomisasiForm = $dataKustomisasiAktif ?? [];
$dataOpsiVarianAktif   = $dataOpsiVarianAktif ?? [];
$daftarMasterAddon     = $daftarMasterAddon ?? [];
$dataMenuAddonIds      = $dataMenuAddonIds ?? [];
$daftarBahan           = $daftarBahan ?? [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit Produk' : 'Tambah Produk' ?> - KolegaOps Warkop Kolega</title>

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

    <main class="flex-1 p-8 overflow-y-auto min-h-screen">

        <!-- HEADER -->
        <header class="flex items-center justify-between pb-5 border-b border-slate-200 mb-8 bg-white px-8 py-6 rounded-2xl shadow-sm">
            <div>
                <h2 class="text-3xl font-extrabold text-slate-900">
                    <?= $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' ?>
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Produk / <?= $isEdit ? 'Perbarui data menu, resep, dan kustomisasi' : 'Tambahkan produk baru ke katalog' ?>
                </p>
            </div>

            <a href="index.php?controller=menu&action=index"
               class="text-slate-600 hover:text-brand-navy font-semibold text-sm flex items-center space-x-1 transition">
                <span>←</span>
                <span>Kembali ke Daftar</span>
            </a>
        </header>

        <!-- PESAN ERROR -->
        <?php if (!empty($pesanError)): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-semibold text-sm">
                <?= htmlspecialchars($pesanError) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            <!-- FORM UTAMA -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-8">

                <h3 class="font-bold text-slate-900 text-lg border-b border-slate-100 pb-4 mb-6">
                    <?= $isEdit ? 'Informasi Produk & Pengaturan' : 'Informasi Produk Baru' ?>
                </h3>

                <form action="index.php?controller=menu&action=<?= $isEdit ? 'edit&id=' . (int) ($dataProduk['id_menu'] ?? $dataProduk['id'] ?? 0) : 'tambah' ?>"
                      method="POST"
                      class="space-y-6">

                    <?php if (function_exists('csrf_token')): ?>
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <?php endif; ?>

                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id"
                               value="<?= (int) ($dataProduk['id_menu'] ?? $dataProduk['id'] ?? 0) ?>">
                    <?php endif; ?>

                    <!-- PENANDA FORM KUSTOMISASI -->
                    <input type="hidden" name="kustomisasi_dikirim" value="1">

                    <!-- NAMA PRODUK -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Nama Produk <span class="text-red-500">*</span>
                        </label>

                        <input type="text"
                               name="nama"
                               id="inputNama"
                               value="<?= htmlspecialchars((string) ($dataProduk['nama_menu'] ?? $dataProduk['nama'] ?? '')) ?>"
                               placeholder="Contoh: Kopi Susu Tradisional"
                               oninput="updatePreview()"
                               class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-base font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm"
                               required>
                    </div>

                    <!-- KATEGORI DAN SATUAN -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Kategori <span class="text-red-500">*</span>
                            </label>

                            <select name="kategori"
                                    id="inputKategori"
                                    onchange="updatePreview()"
                                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-base font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm text-slate-700">

                                <option value="Kopi" <?= (($dataProduk['kategori'] ?? '') === 'Kopi') ? 'selected' : '' ?>>Kopi</option>
                                <option value="Minuman" <?= (($dataProduk['kategori'] ?? 'Minuman') === 'Minuman') ? 'selected' : '' ?>>Minuman</option>
                                <option value="Makanan" <?= (($dataProduk['kategori'] ?? '') === 'Makanan') ? 'selected' : '' ?>>Makanan</option>
                                <option value="Camilan" <?= (($dataProduk['kategori'] ?? '') === 'Camilan') ? 'selected' : '' ?>>Camilan</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Satuan Jual
                            </label>

                            <select name="satuan"
                                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-base font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm text-slate-700">
                                <option value="Gelas">Gelas</option>
                                <option value="Cangkir">Cangkir</option>
                                <option value="Porsi">Porsi</option>
                                <option value="Botol">Botol</option>
                                <option value="Mangkok">Mangkok</option>
                                <option value="Pcs">Pcs</option>
                            </select>
                        </div>

                    </div>

                    <!-- HPP DAN HARGA JUAL -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                HPP per Unit (Rp) <span class="text-red-500">*</span>
                            </label>

                            <input type="number"
                                   name="hpp"
                                   id="inputHpp"
                                   value="<?= ($dataProduk['hpp'] ?? '') !== '' ? (float) $dataProduk['hpp'] : '' ?>"
                                   placeholder="Contoh: 3500"
                                   min="0"
                                   step="100"
                                   oninput="updatePreview()"
                                   class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-base font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm"
                                   required>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Harga Jual (Rp) <span class="text-red-500">*</span>
                            </label>

                            <input type="number"
                                   name="harga"
                                   id="inputHarga"
                                   value="<?= ($dataProduk['harga'] ?? '') !== '' ? (float) $dataProduk['harga'] : '' ?>"
                                   placeholder="Contoh: 8000"
                                   min="<?= max(0, (float) ($hppAwal ?? 0)) ?>"
                                   step="100"
                                   oninput="updatePreview()"
                                   class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-base font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm"
                                   required>

                            <p id="pesanValidasiHarga"
                               class="mt-1.5 text-xs font-semibold text-red-600 hidden"
                               role="alert">
                                Harga jual tidak boleh lebih rendah dari HPP.
                            </p>
                        </div>

                    </div>

                    <!-- ====================================== -->
                    <!-- KOMPOSISI RESEP DAN BAHAN BAKU -->
                    <!-- ====================================== -->

                    <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200 space-y-4">

                        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                            <div>
                                <h4 class="font-bold text-slate-900 text-base">
                                    Komposisi Resep & Bahan Baku
                                </h4>
                                <p class="text-xs text-slate-500 mt-1">
                                    Tentukan bahan baku yang terpotong otomatis saat menu terjual.
                                </p>
                            </div>

                            <button type="button"
                                    onclick="tambahBarisResep()"
                                    class="bg-brand-navy hover:bg-brand-lightNavy text-white px-4 py-2 rounded-xl text-xs font-bold transition">
                                + Tambah Bahan
                            </button>
                        </div>

                        <div id="containerResep" class="space-y-3">

                            <?php if (!empty($dataResepAktif)): ?>

                                <?php foreach ($dataResepAktif as $res): ?>

                                    <div class="resep-row grid grid-cols-1 md:grid-cols-12 gap-3 items-center bg-white p-4 rounded-xl border border-slate-200 shadow-sm">

                                        <div class="md:col-span-7">
                                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                                Pilih Bahan Baku
                                            </label>

                                            <select name="resep_bahan[]"
                                                    class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-sm font-medium">

                                                <option value="">-- Pilih Bahan --</option>

                                                <?php foreach ($daftarBahan as $b): ?>
                                                    <option value="<?= (int) $b['id_bahan'] ?>"
                                                        <?= ((int) $b['id_bahan'] === (int) $res['id_bahan']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($b['nama_bahan']) ?>
                                                        (<?= htmlspecialchars($b['satuan']) ?>)
                                                    </option>
                                                <?php endforeach; ?>

                                            </select>
                                        </div>

                                        <div class="md:col-span-4">
                                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                                Takaran / Porsi
                                            </label>

                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   name="resep_takaran[]"
                                                   value="<?= htmlspecialchars((string) $res['jumlah_pemakaian']) ?>"
                                                   placeholder="Contoh: 20"
                                                   class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-sm font-medium">
                                        </div>

                                        <div class="md:col-span-1 flex items-end justify-center pt-5">
                                            <button type="button"
                                                    onclick="hapusBarisResep(this)"
                                                    class="text-red-500 hover:text-red-700 p-2 font-bold">
                                                ×
                                            </button>
                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <div class="resep-row grid grid-cols-1 md:grid-cols-12 gap-3 items-center bg-white p-4 rounded-xl border border-slate-200 shadow-sm">

                                    <div class="md:col-span-7">
                                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                            Pilih Bahan Baku
                                        </label>

                                        <select name="resep_bahan[]"
                                                class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-sm font-medium">

                                            <option value="">-- Pilih Bahan --</option>

                                            <?php foreach ($daftarBahan as $b): ?>
                                                <option value="<?= (int) $b['id_bahan'] ?>">
                                                    <?= htmlspecialchars($b['nama_bahan']) ?>
                                                    (<?= htmlspecialchars($b['satuan']) ?>)
                                                </option>
                                            <?php endforeach; ?>

                                        </select>
                                    </div>

                                    <div class="md:col-span-4">
                                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                            Takaran / Porsi
                                        </label>

                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="resep_takaran[]"
                                               placeholder="Contoh: 20"
                                               class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-sm font-medium">
                                    </div>

                                    <div class="md:col-span-1 flex items-end justify-center pt-5">
                                        <button type="button"
                                                onclick="hapusBarisResep(this)"
                                                class="text-red-500 hover:text-red-700 p-2 font-bold">
                                            ×
                                        </button>
                                    </div>

                                </div>

                            <?php endif; ?>

                        </div>
                    </div>

                    <!-- ====================================== -->
                    <!-- 1. PENGATURAN DROPDOWN OPSI VARIAN -->
                    <!-- ====================================== -->

                    <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200 space-y-5">

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <h4 class="font-bold text-slate-900 text-base flex items-center gap-2">
                                    <span>Pengaturan Dropdown Opsi Varian</span>
                                </h4>
                                <p class="text-xs text-slate-500 mt-1">
                                    Setiap grup opsi menjadi dropdown di kasir (1 pilihan per grup). Tiap opsi dapat mengikat satu atau lebih bahan baku resep dengan faktor pengali takaran.
                                </p>
                            </div>

                            <button type="button"
                                    onclick="tambahGrupOpsi()"
                                    class="bg-brand-navy hover:bg-brand-lightNavy text-white px-4 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap cursor-pointer">
                                + Tambah Grup Opsi
                            </button>
                        </div>

                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-xs text-blue-900 leading-relaxed">
                            <p><strong>Panduan Faktor Pengali Bahan Baku:</strong></p>
                            <ul class="list-disc ml-4 mt-1 space-y-0.5">
                                <li><code>1.00</code> = 100% takaran resep (contoh: <em>Normal Sugar</em>).</li>
                                <li><code>0.50</code> = 50% takaran resep (contoh: <em>Less Sugar</em>).</li>
                                <li><code>0.00</code> = 0% / tidak memotong stok bahan ini (contoh: <em>No Sugar</em>).</li>
                                <li><code>1.50</code> = 150% takaran resep (contoh: <em>Extra Shot / Extra Sweet</em>).</li>
                            </ul>
                        </div>

                        <div id="containerGrupOpsi" class="space-y-6"></div>

                        <div id="pesanOpsiKosong"
                             class="text-center border-2 border-dashed border-slate-300 rounded-xl p-8">
                            <p class="font-semibold text-slate-600 text-sm">
                                Belum ada grup opsi varian
                            </p>
                            <p class="text-xs text-slate-400 mt-1">
                                Klik tombol <strong>+ Tambah Grup Opsi</strong> di atas untuk membuat grup dropdown (contoh: 'Level Gula', 'Level Es').
                            </p>
                        </div>

                    </div>

                    <!-- ====================================== -->
                    <!-- 2. PEMETAAN MASTER ADD-ON MENU -->
                    <!-- ====================================== -->

                    <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200 space-y-5">

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 pb-4">
                            <div>
                                <h4 class="font-bold text-slate-900 text-base flex items-center gap-2">
                                    <span>Pemetaan Master Add-On / Topping</span>
                                </h4>
                                <p class="text-xs text-slate-500 mt-1">
                                    Pilih add-on yang tersedia untuk menu ini. Kasir dapat memilih lebih dari satu add-on saat pesanan dibuat.
                                </p>
                            </div>

                           <a href="index.php?controller=addon&action=index" target="_blank"
                        class="bg-brand-navy hover:bg-brand-lightNavy text-white px-4 py-2.5 rounded-xl text-xs font-bold transition whitespace-nowrap flex items-center gap-1.5 shadow-sm">
                            <span>Kelola Master Add-On</span>
                        </a>
                        </div>

                        <?php if (empty($daftarMasterAddon)): ?>
                            <div class="text-center border-2 border-dashed border-slate-300 rounded-xl p-6 bg-white">
                                <p class="font-semibold text-slate-600 text-sm">
                                    Belum ada Master Add-On aktif
                                </p>
                                <p class="text-xs text-slate-400 mt-1">
                                    Silakan tambahkan add-on/topping di menu 
                                    <a href="index.php?controller=addon&action=index" target="_blank" class="text-blue-600 font-bold underline">Master Add-On</a> terlebih dahulu.
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <?php foreach ($daftarMasterAddon as $a): 
                                    $idAddon = (int) $a['id_addon'];
                                    $isTerpilih = in_array($idAddon, $dataMenuAddonIds, true);
                                    $hasBahan = !empty($a['id_bahan']);
                                ?>
                                    <label class="flex items-start p-3 bg-white border border-slate-200 rounded-xl hover:border-brand-navy cursor-pointer transition shadow-sm space-x-3">
                                        <input type="checkbox"
                                               name="menu_addon[]"
                                               value="<?= $idAddon ?>"
                                               <?= $isTerpilih ? 'checked' : '' ?>
                                               class="h-4 w-4 mt-0.5 rounded border-slate-300 text-brand-navy focus:ring-brand-navy">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-bold text-slate-800 text-xs truncate">
                                                <?= htmlspecialchars($a['nama_addon']) ?>
                                            </p>
                                            <p class="text-xs font-extrabold text-brand-navy mt-0.5">
                                                +Rp <?= number_format((float) $a['harga'], 0, ',', '.') ?>
                                            </p>
                                            <?php if ($hasBahan): ?>
                                                <p class="text-[10px] text-slate-400 mt-1 truncate">
                                                    <?= htmlspecialchars($a['nama_bahan']) ?> (<?= (float) $a['jumlah_pemakaian'] ?> <?= htmlspecialchars($a['satuan']) ?>)
                                                </p>
                                            <?php else: ?>
                                                <p class="text-[10px] text-slate-400 mt-1">
                                                    Tanpa bahan baku
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                    </div>

                    <!-- STATUS PRODUK -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Status Produk <span class="text-red-500">*</span>
                        </label>

                        <select name="status"
                                id="inputStatus"
                                onchange="updatePreview()"
                                class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3.5 text-base font-medium focus:outline-none focus:border-brand-skyBlue shadow-sm text-slate-700">

                            <option value="Aktif" <?= (($dataProduk['status'] ?? 'Aktif') === 'Aktif') ? 'selected' : '' ?>>
                                Aktif (Tersedia)
                            </option>

                            <option value="Non-Aktif" <?= (($dataProduk['status'] ?? '') === 'Non-Aktif') ? 'selected' : '' ?>>
                                Non-Aktif (Habis/Disembunyikan)
                            </option>

                        </select>
                    </div>

                    <!-- TOMBOL SIMPAN -->
                    <div class="flex items-center space-x-4 pt-4 border-t border-slate-100">

                        <button type="submit"
                                class="bg-brand-navy hover:bg-brand-lightNavy text-white px-7 py-3.5 rounded-xl font-bold text-base shadow transition">
                            <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Produk' ?>
                        </button>

                        <a href="index.php?controller=menu&action=index"
                           class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-6 py-3.5 rounded-xl font-bold text-base transition text-center">
                            Batal
                        </a>

                    </div>

                </form>
            </div>

            <!-- ====================================== -->
            <!-- PRATINJAU PRODUK -->
            <!-- ====================================== -->

            <div class="lg:col-span-4 space-y-6">

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

                    <h3 class="font-bold text-slate-900 text-lg border-b border-slate-100 pb-3 mb-4">
                        Pratinjau Produk
                    </h3>

                    <div class="space-y-4">

                        <h4 id="prevNama"
                            class="text-xl font-extrabold text-brand-navy">
                            <?= htmlspecialchars((string) ($dataProduk['nama_menu'] ?? 'Nama Produk')) ?>
                        </h4>

                        <p id="prevInfoKat"
                           class="text-sm text-slate-500 font-medium">
                            <?= htmlspecialchars((string) ($dataProduk['kategori'] ?? 'Minuman')) ?> • Aktif
                        </p>

                        <div class="pt-3 border-t border-slate-100 space-y-1">

                            <p id="prevHarga" class="text-base font-bold text-slate-800">
                                Harga jual Rp 0
                            </p>

                            <p id="prevHpp" class="text-sm text-slate-600">
                                HPP Rp 0
                            </p>

                        </div>

                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

                    <h3 class="font-bold text-slate-900 text-base mb-2">
                        Informasi Kustomisasi
                    </h3>

                    <p class="text-xs text-slate-500 leading-relaxed">
                        Pilihan kustomisasi yang dibuat di sini nantinya akan ditampilkan pada kasir ketika produk dipilih.
                        Harga tambahan akan dihitung bersama harga dasar produk saat transaksi.
                    </p>

                </div>

            </div>

        </div>
    </main>

    <!-- ====================================== -->
    <!-- JAVASCRIPT -->
    <!-- ====================================== -->

    <script>
        // Data opsi varian & bahan baku dari backend
        const dataOpsiVarianAwal = <?= json_encode(
            $dataOpsiVarianAktif,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;

        const daftarBahanMaster = <?= json_encode(
            $daftarBahan,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;

        // Mengamankan teks sebelum dimasukkan ke HTML.
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function(char) {
                const entities = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };

                return entities[char];
            });
        }

        function nilaiBoolean(value) {
            return value === true ||
                   value === 1 ||
                   value === '1' ||
                   value === 't' ||
                   value === 'true';
        }

        // ======================================
        // SEARCHABLE DROPDOWN BAHAN BAKU
        // ======================================

        let activeSearchablePanel = null;

        function tutupSemuaSearchableDropdown(kecualiPanel = null) {
            document.querySelectorAll('.searchable-panel').forEach(panel => {
                if (panel !== kecualiPanel) {
                    panel.classList.add('hidden');
                }
            });
            if (!kecualiPanel) {
                activeSearchablePanel = null;
            }
        }

        function initSearchableSelect(selectEl, config = {}) {
            if (!selectEl || selectEl.dataset.searchableInit === '1') {
                return;
            }

            const size = config.size === 'sm' ? 'sm' : 'md';
            const placeholder = config.placeholder || '-- Pilih Bahan --';
            const searchPlaceholder = config.searchPlaceholder || 'Cari nama bahan atau satuan...';

            selectEl.dataset.searchableInit = '1';

            // Bungkus select dalam container relative agar tetap ikut submit & validasi
            let host = selectEl.parentElement;
            if (!host.classList.contains('searchable-select-host')) {
                const wrapperHost = document.createElement('div');
                wrapperHost.className = 'searchable-select-host relative w-full';
                host.insertBefore(wrapperHost, selectEl);
                wrapperHost.appendChild(selectEl);
                host = wrapperHost;
            }

            selectEl.tabIndex = -1;
            selectEl.classList.add('opacity-0', 'pointer-events-none', 'absolute', 'inset-0', 'w-full', 'h-full', '-z-10');

            const ui = document.createElement('div');
            ui.className = 'searchable-bahan-ui relative w-full';

            const triggerClasses = size === 'sm'
                ? 'searchable-trigger w-full bg-slate-50 border border-slate-200 rounded px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-navy flex items-center justify-between gap-2 text-left cursor-pointer'
                : 'searchable-trigger w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-800 focus:outline-none focus:border-brand-skyBlue flex items-center justify-between gap-2 text-left cursor-pointer';

            ui.innerHTML = `
                <button type="button" class="${triggerClasses}">
                    <span class="searchable-label truncate"></span>
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div class="searchable-panel hidden absolute left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
                    <div class="p-2 border-b border-slate-100 bg-slate-50">
                        <input type="text"
                               class="searchable-input w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:outline-none focus:border-brand-skyBlue"
                               placeholder="${escapeHtml(searchPlaceholder)}"
                               autocomplete="off">
                    </div>
                    <ul class="searchable-list max-h-52 overflow-y-auto divide-y divide-slate-50 py-1"></ul>
                    <div class="searchable-empty hidden px-3 py-4 text-center text-xs text-slate-400 font-medium">
                        Bahan baku tidak ditemukan
                    </div>
                </div>
            `;

            host.appendChild(ui);

            const triggerBtn = ui.querySelector('.searchable-trigger');
            const labelSpan = ui.querySelector('.searchable-label');
            const panel = ui.querySelector('.searchable-panel');
            const searchInput = ui.querySelector('.searchable-input');
            const listEl = ui.querySelector('.searchable-list');
            const emptyEl = ui.querySelector('.searchable-empty');

            function perbaruiLabelTerpilih() {
                const selectedOpt = selectEl.options[selectEl.selectedIndex];
                if (selectedOpt && selectedOpt.value !== '') {
                    labelSpan.textContent = selectedOpt.textContent.trim();
                    labelSpan.classList.remove('text-slate-400');
                    triggerBtn.classList.remove('border-red-500');
                } else {
                    labelSpan.textContent = placeholder;
                    labelSpan.classList.add('text-slate-400');
                }
            }

            function renderDaftarOpsi(keyword = '') {
                const q = keyword.trim().toLowerCase();
                listEl.innerHTML = '';
                let jumlahCocok = 0;

                Array.from(selectEl.options).forEach(opt => {
                    const val = opt.value;
                    const text = opt.textContent.trim();

                    if (val === '') {
                        if (q === '' && !selectEl.required) {
                            const li = document.createElement('li');
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'w-full text-left px-3 py-2 text-xs text-slate-400 hover:bg-slate-50 transition cursor-pointer';
                            btn.textContent = text;
                            btn.addEventListener('click', function() {
                                selectEl.value = '';
                                perbaruiLabelTerpilih();
                                panel.classList.add('hidden');
                                activeSearchablePanel = null;
                                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                                triggerBtn.focus();
                            });
                            li.appendChild(btn);
                            listEl.appendChild(li);
                        }
                        return;
                    }

                    if (q !== '' && !text.toLowerCase().includes(q)) {
                        return;
                    }

                    jumlahCocok++;
                    const isSelected = selectEl.value === val;
                    const li = document.createElement('li');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `w-full text-left px-3 py-2 text-xs transition cursor-pointer flex items-center justify-between ${
                        isSelected
                            ? 'bg-blue-50 text-brand-navy font-bold'
                            : 'text-slate-700 hover:bg-slate-50 font-medium'
                    }`;

                    const spanText = document.createElement('span');
                    spanText.className = 'truncate';
                    spanText.textContent = text;
                    btn.appendChild(spanText);

                    if (isSelected) {
                        const check = document.createElement('span');
                        check.className = 'text-brand-navy font-bold ml-2 shrink-0';
                        check.textContent = '✓';
                        btn.appendChild(check);
                    }

                    btn.addEventListener('click', function() {
                        selectEl.value = val;
                        perbaruiLabelTerpilih();
                        panel.classList.add('hidden');
                        activeSearchablePanel = null;
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                        triggerBtn.focus();
                    });

                    li.appendChild(btn);
                    listEl.appendChild(li);
                });

                emptyEl.classList.toggle('hidden', jumlahCocok > 0);
            }

            triggerBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                const akanDibuka = panel.classList.contains('hidden');
                tutupSemuaSearchableDropdown(akanDibuka ? panel : null);

                if (akanDibuka) {
                    searchInput.value = '';
                    renderDaftarOpsi('');
                    panel.classList.remove('hidden');
                    activeSearchablePanel = panel;
                    setTimeout(() => searchInput.focus(), 0);
                }
            });

            searchInput.addEventListener('input', function() {
                renderDaftarOpsi(this.value);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    panel.classList.add('hidden');
                    activeSearchablePanel = null;
                    triggerBtn.focus();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const firstOption = listEl.querySelector('button');
                    if (firstOption) {
                        firstOption.click();
                    }
                }
            });

            panel.addEventListener('click', function(e) {
                e.stopPropagation();
            });

            selectEl.addEventListener('invalid', function() {
                triggerBtn.classList.add('border-red-500');
            });

            selectEl.addEventListener('change', perbaruiLabelTerpilih);

            perbaruiLabelTerpilih();
        }

        // ======================================
        // RESEP
        // ======================================

        function tambahBarisResep() {
            const container = document.getElementById('containerResep');
            const barisPertama = container.querySelector('.resep-row');

            if (!barisPertama) return;

            const rowBaru = barisPertama.cloneNode(true);

            // Bersihkan UI searchable dropdown hasil clone sebelum inisialisasi ulang
            rowBaru.querySelectorAll('.searchable-bahan-ui').forEach(el => el.remove());

            const selectBaru = rowBaru.querySelector('select[name="resep_bahan[]"]');
            if (selectBaru) {
                selectBaru.value = '';
                delete selectBaru.dataset.searchableInit;
                selectBaru.classList.remove('opacity-0', 'pointer-events-none', 'absolute', 'inset-0', 'w-full', 'h-full', '-z-10');
                selectBaru.removeAttribute('tabindex');
            }

            const inputTakaran = rowBaru.querySelector('input[name="resep_takaran[]"]');
            if (inputTakaran) {
                inputTakaran.value = '';
            }

            container.appendChild(rowBaru);

            if (selectBaru) {
                initSearchableSelect(selectBaru, {
                    placeholder: '-- Pilih Bahan --',
                    size: 'md'
                });
            }
        }

        function hapusBarisResep(button) {
            const container = document.getElementById('containerResep');

            if (container.querySelectorAll('.resep-row').length > 1) {
                button.closest('.resep-row').remove();
            } else {
                alert('Minimal harus ada satu baris resep.');
            }
        }

        // ======================================
        // PENGATURAN DROPDOWN OPSI VARIAN
        // ======================================

        function tambahGrupOpsi(data = {}) {
            const container = document.getElementById('containerGrupOpsi');
            const gIndex = container.querySelectorAll('.grup-opsi-card').length;

            const namaGrup = escapeHtml(data.grup_opsi || '');

            const card = document.createElement('div');
            card.className = 'grup-opsi-card bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4';

            card.innerHTML = `
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex-1 mr-4">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nama Grup Opsi Dropdown <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               class="input-nama-grup w-full sm:w-80 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-sm font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy"
                               placeholder="Contoh: Level Gula, Level Es, Ukuran Cup"
                               value="${namaGrup}"
                               required>
                    </div>

                    <button type="button"
                            onclick="hapusGrupOpsi(this)"
                            class="text-red-500 hover:text-red-700 text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-red-50 transition cursor-pointer">
                        ✕ Hapus Grup
                    </button>
                </div>

                <!-- DAFTAR PILIHAN OPSI DI DALAM GRUP -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-slate-800 text-xs uppercase tracking-wider">
                            Pilihan Dropdown &amp; Bahan Terikat
                        </h6>
                        <button type="button"
                                onclick="tambahBarisOpsi(this)"
                                class="bg-blue-50 hover:bg-blue-100 text-brand-navy px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                            + Tambah Opsi
                        </button>
                    </div>

                    <div class="container-opsi-list space-y-3"></div>
                </div>
            `;

            container.appendChild(card);

            const daftarOpsi = Array.isArray(data.opsi) ? data.opsi : [];
            const btnTambahOpsi = card.querySelector('button[onclick="tambahBarisOpsi(this)"]');

            if (daftarOpsi.length > 0) {
                daftarOpsi.forEach(opsi => {
                    tambahBarisOpsi(btnTambahOpsi, opsi);
                });
            } else {
                tambahBarisOpsi(btnTambahOpsi, { nama_opsi: '', tambahan_harga: 0, is_default: true });
            }

            perbaruiNamaInputOpsi();
            perbaruiTampilanOpsiKosong();
        }

        function hapusGrupOpsi(button) {
            if (confirm('Hapus grup opsi ini beserta seluruh pilihan dan ikatan bahannya?')) {
                button.closest('.grup-opsi-card').remove();
                perbaruiNamaInputOpsi();
                perbaruiTampilanOpsiKosong();
            }
        }

        function tambahBarisOpsi(button, data = {}) {
            const cardGrup = button.closest('.grup-opsi-card');
            const containerOpsi = cardGrup.querySelector('.container-opsi-list');

            const namaOpsi = escapeHtml(data.nama_opsi || '');
            const tambahanHarga = Number(data.tambahan_harga || 0);
            const isDefault = data.is_default === true || data.is_default === 'true' || data.is_default === 1 || data.is_default === '1';

            const itemOpsi = document.createElement('div');
            itemOpsi.className = 'opsi-item bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3';

            itemOpsi.innerHTML = `
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <!-- Default Radio -->
                    <div class="md:col-span-2 flex items-center space-x-2">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio"
                                   class="input-default-radio h-4 w-4 text-brand-navy focus:ring-brand-navy"
                                   ${isDefault ? 'checked' : ''}>
                            <span class="ml-2 text-xs font-bold text-slate-700">Default</span>
                        </label>
                    </div>

                    <!-- Nama Opsi -->
                    <div class="md:col-span-5">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">
                            Nama Opsi <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               class="input-nama-opsi w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"
                               placeholder="Contoh: Normal Sugar, Less Sugar"
                               value="${namaOpsi}"
                               required>
                    </div>

                    <!-- Tambahan Harga -->
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">
                            Tambahan Harga (Rp)
                        </label>
                        <input type="number"
                               min="0"
                               step="500"
                               class="input-harga-opsi w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"
                               placeholder="0"
                               value="${tambahanHarga}">
                    </div>

                    <!-- Hapus Opsi -->
                    <div class="md:col-span-1 flex justify-end">
                        <button type="button"
                                onclick="hapusBarisOpsi(this)"
                                title="Hapus Opsi"
                                class="text-red-500 hover:text-red-700 p-1 font-bold text-base cursor-pointer">
                            ✕
                        </button>
                    </div>
                </div>

                <!-- RELASI BAHAN BAKU TERIKAT -->
                <div class="bg-white border border-slate-100 rounded-lg p-3 space-y-2 mt-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1">
                            <span>Bahan Baku Terikat Resep:</span>
                        </span>
                        <button type="button"
                                onclick="tambahBarisBahanOpsi(this)"
                                class="text-[11px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-2.5 py-1 rounded transition cursor-pointer">
                            + Bahan Terkait
                        </button>
                    </div>

                    <div class="container-bahan-opsi space-y-2"></div>
                </div>
            `;

            containerOpsi.appendChild(itemOpsi);

            const daftarBahan = Array.isArray(data.bahan) ? data.bahan : [];
            const btnTambahBahan = itemOpsi.querySelector('button[onclick="tambahBarisBahanOpsi(this)"]');

            daftarBahan.forEach(b => {
                tambahBarisBahanOpsi(btnTambahBahan, b);
            });

            perbaruiNamaInputOpsi();
        }

        function hapusBarisOpsi(button) {
            const cardOpsi = button.closest('.opsi-item');
            const container = cardOpsi.parentElement;

            if (container.querySelectorAll('.opsi-item').length > 1) {
                cardOpsi.remove();
                perbaruiNamaInputOpsi();
            } else {
                alert('Setiap grup opsi minimal harus memiliki satu pilihan.');
            }
        }

        function tambahBarisBahanOpsi(button, data = {}) {
            const container = button.closest('.bg-white').querySelector('.container-bahan-opsi');

            const idBahanTerpilih = Number(data.id_bahan || 0);
            const faktorPengali = data.faktor_pengali !== undefined && data.faktor_pengali !== null ? Number(data.faktor_pengali) : 1.00;

            const row = document.createElement('div');
            row.className = 'baris-bahan-opsi flex items-center gap-2 text-xs';

            let optionsHtml = '<option value="">-- Pilih Bahan Baku --</option>';
            daftarBahanMaster.forEach(b => {
                const isSelected = Number(b.id_bahan) === idBahanTerpilih ? 'selected' : '';
                optionsHtml += `<option value="${b.id_bahan}" ${isSelected}>${escapeHtml(b.nama_bahan)} (${escapeHtml(b.satuan)})</option>`;
            });

            row.innerHTML = `
                <div class="flex-1">
                    <select class="input-bahan-id w-full bg-slate-50 border border-slate-200 rounded px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-navy" required>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="w-36 flex items-center gap-1.5">
                    <span class="text-slate-400 font-semibold text-[11px]">x</span>
                    <input type="number"
                           step="0.05"
                           min="0"
                           class="input-faktor-pengali w-full bg-slate-50 border border-slate-200 rounded px-2.5 py-1.5 text-xs font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-brand-navy"
                           placeholder="1.00"
                           value="${faktorPengali}"
                           required
                           title="Faktor pengali: 1.00 = 100%, 0.50 = 50%, 0.00 = 0%">
                </div>
                <button type="button"
                        onclick="hapusBarisBahanOpsi(this)"
                        class="text-red-500 hover:text-red-700 px-1 font-bold text-sm cursor-pointer"
                        title="Hapus Bahan Terkait">
                    ✕
                </button>
            `;

            container.appendChild(row);
            perbaruiNamaInputOpsi();

            const selectBahanBaru = row.querySelector('.input-bahan-id');
            if (selectBahanBaru) {
                initSearchableSelect(selectBahanBaru, {
                    placeholder: '-- Pilih Bahan Baku --',
                    size: 'sm'
                });
            }
        }

        function hapusBarisBahanOpsi(button) {
            button.closest('.baris-bahan-opsi').remove();
            perbaruiNamaInputOpsi();
        }

        function perbaruiNamaInputOpsi() {
            const grupCards = document.querySelectorAll('.grup-opsi-card');

            grupCards.forEach((cardGrup, gIndex) => {
                const inputNamaGrup = cardGrup.querySelector('.input-nama-grup');
                if (inputNamaGrup) {
                    inputNamaGrup.name = `grup_opsi[${gIndex}][nama_grup]`;
                }

                const opsiItems = cardGrup.querySelectorAll('.opsi-item');
                let hasCheckedDefault = false;

                opsiItems.forEach((itemOpsi, oIndex) => {
                    const radioDefault = itemOpsi.querySelector('.input-default-radio');
                    if (radioDefault) {
                        radioDefault.name = `grup_opsi[${gIndex}][default_opsi]`;
                        radioDefault.value = oIndex;
                        if (radioDefault.checked) {
                            hasCheckedDefault = true;
                        }
                    }

                    const inputNamaOpsi = itemOpsi.querySelector('.input-nama-opsi');
                    if (inputNamaOpsi) {
                        inputNamaOpsi.name = `grup_opsi[${gIndex}][opsi][${oIndex}][nama_opsi]`;
                    }

                    const inputHargaOpsi = itemOpsi.querySelector('.input-harga-opsi');
                    if (inputHargaOpsi) {
                        inputHargaOpsi.name = `grup_opsi[${gIndex}][opsi][${oIndex}][tambahan_harga]`;
                    }

                    // Bahan Terkait
                    const bahanRows = itemOpsi.querySelectorAll('.baris-bahan-opsi');
                    bahanRows.forEach((rowBahan, bIndex) => {
                        const selectBahan = rowBahan.querySelector('.input-bahan-id');
                        if (selectBahan) {
                            selectBahan.name = `grup_opsi[${gIndex}][opsi][${oIndex}][bahan][${bIndex}][id_bahan]`;
                        }

                        const inputFaktor = rowBahan.querySelector('.input-faktor-pengali');
                        if (inputFaktor) {
                            inputFaktor.name = `grup_opsi[${gIndex}][opsi][${oIndex}][bahan][${bIndex}][faktor_pengali]`;
                        }
                    });
                });

                // Jika belum ada radio yang checked di grup ini, check yang pertama
                if (!hasCheckedDefault && opsiItems.length > 0) {
                    const firstRadio = opsiItems[0].querySelector('.input-default-radio');
                    if (firstRadio) firstRadio.checked = true;
                }
            });
        }

        function perbaruiTampilanOpsiKosong() {
            const container = document.getElementById('containerGrupOpsi');
            const pesan = document.getElementById('pesanOpsiKosong');

            if (container && pesan) {
                pesan.style.display = container.querySelectorAll('.grup-opsi-card').length === 0 ? 'block' : 'none';
            }
        }

        // ======================================
        // VALIDASI HARGA JUAL >= HPP & LIVE PREVIEW
        // ======================================

        function sinkronkanValidasiHarga() {
            const inputHpp = document.getElementById('inputHpp');
            const inputHarga = document.getElementById('inputHarga');
            const pesanValidasi = document.getElementById('pesanValidasiHarga');

            if (!inputHpp || !inputHarga) return true;

            const hppRaw = parseFloat(inputHpp.value);
            const hppAcuan = (!isNaN(hppRaw) && hppRaw >= 0) ? hppRaw : 0;

            // Sinkronkan atribut min pada input Harga Jual agar mengikuti nilai HPP saat ini
            inputHarga.min = String(hppAcuan);

            const hargaStr = inputHarga.value.trim();
            if (hargaStr === '') {
                inputHarga.setCustomValidity('');
                if (pesanValidasi) {
                    pesanValidasi.classList.add('hidden');
                }
                inputHarga.classList.remove('border-red-500', 'focus:border-red-500', 'ring-1', 'ring-red-500');
                inputHarga.classList.add('border-slate-200', 'focus:border-brand-skyBlue');
                return true;
            }

            const harga = parseFloat(hargaStr);
            const isTidakValid = isNaN(harga) || harga < hppAcuan;

            if (isTidakValid) {
                const pesan = `Harga jual tidak boleh lebih rendah dari HPP (Rp ${hppAcuan.toLocaleString('id-ID')}).`;
                inputHarga.setCustomValidity(pesan);

                if (pesanValidasi) {
                    pesanValidasi.textContent = pesan;
                    pesanValidasi.classList.remove('hidden');
                }

                inputHarga.classList.remove('border-slate-200', 'focus:border-brand-skyBlue');
                inputHarga.classList.add('border-red-500', 'focus:border-red-500', 'ring-1', 'ring-red-500');
                return false;
            }

            inputHarga.setCustomValidity('');
            if (pesanValidasi) {
                pesanValidasi.classList.add('hidden');
            }
            inputHarga.classList.remove('border-red-500', 'focus:border-red-500', 'ring-1', 'ring-red-500');
            inputHarga.classList.add('border-slate-200', 'focus:border-brand-skyBlue');
            return true;
        }

        function updatePreview() {
            const nama = document.getElementById('inputNama').value.trim() || 'Nama Produk';
            const kategori = document.getElementById('inputKategori').value;
            const status = document.getElementById('inputStatus').value;
            const hpp = parseFloat(document.getElementById('inputHpp').value) || 0;
            const harga = parseFloat(document.getElementById('inputHarga').value) || 0;

            sinkronkanValidasiHarga();

            document.getElementById('prevNama').textContent = nama;

            document.getElementById('prevInfoKat').textContent =
                `${kategori} • ${status}`;

            document.getElementById('prevHarga').textContent =
                `Harga jual Rp ${harga.toLocaleString('id-ID')}`;

            document.getElementById('prevHpp').textContent =
                `HPP Rp ${hpp.toLocaleString('id-ID')}`;
        }

        // ======================================
        // INISIALISASI HALAMAN
        // ======================================

        document.addEventListener('DOMContentLoaded', function() {
            // Tutup searchable dropdown ketika klik di luar area dropdown
            document.addEventListener('click', function() {
                if (activeSearchablePanel) {
                    tutupSemuaSearchableDropdown();
                }
            });

            // Inisialisasi searchable dropdown untuk baris resep yang sudah ada
            document.querySelectorAll('#containerResep select[name="resep_bahan[]"]').forEach(function(selectEl) {
                initSearchableSelect(selectEl, {
                    placeholder: '-- Pilih Bahan --',
                    size: 'md'
                });
            });

            // Tampilkan data opsi varian yang sudah tersimpan
            if (Array.isArray(dataOpsiVarianAwal) && dataOpsiVarianAwal.length > 0) {
                dataOpsiVarianAwal.forEach(function(grup) {
                    tambahGrupOpsi(grup);
                });
            }

            perbaruiNamaInputOpsi();
            perbaruiTampilanOpsiKosong();
            updatePreview();

            const inputHpp = document.getElementById('inputHpp');
            const inputHarga = document.getElementById('inputHarga');
            const containerResep = document.getElementById('containerResep');

            if (inputHpp) {
                inputHpp.addEventListener('change', sinkronkanValidasiHarga);
            }
            if (inputHarga) {
                inputHarga.addEventListener('change', sinkronkanValidasiHarga);
                inputHarga.addEventListener('invalid', function() {
                    sinkronkanValidasiHarga();
                });
            }
            if (containerResep) {
                containerResep.addEventListener('input', sinkronkanValidasiHarga);
                containerResep.addEventListener('change', sinkronkanValidasiHarga);
            }

            // Pastikan penamaan input ter-sinkronisasi dan validasi harga terpenuhi sebelum submit form
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    perbaruiNamaInputOpsi();
                    if (!sinkronkanValidasiHarga()) {
                        e.preventDefault();
                        if (inputHarga) {
                            inputHarga.focus();
                            inputHarga.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }
                });
            }
        });
    </script>

</body>
</html>
