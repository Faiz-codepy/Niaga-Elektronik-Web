<?php

session_start();

require_once __DIR__ . "/config/helpers.php";

foreach (["Supplier", "Sales", "Produk", "PenawaranProduk", "Pembelian", "DetailPembelian"] as $c) {
    require_once __DIR__ . "/class/$c.php";
}

$models = [
    "supplier" => new Supplier(),
    "sales" => new Sales(),
    "produk" => new Produk(),
    "penawaran" => new PenawaranProduk(),
    "pembelian" => new Pembelian(),
    "detail" => new DetailPembelian(),
];

$page = $_GET["page"] ?? "dashboard";
$allowed = ["dashboard", "supplier", "sales", "produk", "penawaran", "pembelian", "detail"];

if (!in_array($page, $allowed, true)) {
    $page = "dashboard";
}

$action = $_GET["action"] ?? "list";
$keyword = trim($_GET["q"] ?? "");
$error = "";
$edit = null;

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $act = $_POST["action"] ?? "";

        if ($act === "supplier_save") {
            $d = [
                "id_supplier" => (int) $_POST["id_supplier"],
                "nama_supplier" => trim($_POST["nama_supplier"]),
            ];

            if ($d["id_supplier"] < 1 || $d["nama_supplier"] === "") {
                throw new InvalidArgumentException("ID dan nama supplier wajib diisi.");
            }

            empty($_POST["old_id"])
                ? $models["supplier"]->tambah($d)
                : $models["supplier"]->ubah((int) $_POST["old_id"], $d);

            flash("Data supplier berhasil disimpan.");
            redirect("?page=supplier");
        }

        if ($act === "sales_save") {
            $d = [
                "id_sales" => (int) $_POST["id_sales"],
                "nama_sales" => trim($_POST["nama_sales"]),
                "no_hp" => trim($_POST["no_hp"]),
                "id_supplier" => (int) $_POST["id_supplier"],
            ];

            if ($d["id_sales"] < 1 || $d["nama_sales"] === "" || $d["no_hp"] === "" || $d["id_supplier"] < 1) {
                throw new InvalidArgumentException("Semua data sales wajib diisi.");
            }

            empty($_POST["old_id"])
                ? $models["sales"]->tambah($d)
                : $models["sales"]->ubah((int) $_POST["old_id"], $d);

            flash("Data sales berhasil disimpan.");
            redirect("?page=sales");
        }

        if ($act === "produk_save") {
            $d = [
                "id_produk" => trim($_POST["id_produk"]),
                "nama_produk" => trim($_POST["nama_produk"]),
                "merek" => trim($_POST["merek"]),
                "spesifikasi" => trim($_POST["spesifikasi"]),
                "stok" => (int) $_POST["stok"],
            ];

            if ($d["id_produk"] === "" || $d["nama_produk"] === "" || $d["stok"] < 0) {
                throw new InvalidArgumentException("ID, nama produk, dan stok valid wajib diisi.");
            }

            empty($_POST["old_id"])
                ? $models["produk"]->tambah($d)
                : $models["produk"]->ubah($_POST["old_id"], $d);

            flash("Data produk berhasil disimpan.");
            redirect("?page=produk");
        }

        if ($act === "offer_save") {
            $d = [
                "id_supplier" => (int) $_POST["id_supplier"],
                "id_produk" => trim($_POST["id_produk"]),
                "harga" => (int) $_POST["harga"],
            ];

            if ($d["id_supplier"] < 1 || $d["id_produk"] === "" || $d["harga"] < 0) {
                throw new InvalidArgumentException("Supplier, produk, dan harga wajib valid.");
            }

            if (isset($_POST["old_offer"])) {
                $models["penawaran"]->ubah($d["id_supplier"], $d["id_produk"], $d["harga"]);
            } else {
                $models["penawaran"]->tambah($d);
            }

            flash("Penawaran produk berhasil disimpan.");
            redirect("?page=penawaran");
        }

        if ($act === "purchase_save") {
            $d = [
                "id_pembelian" => (int) $_POST["id_pembelian"],
                "id_supplier" => (int) $_POST["id_supplier"],
                "no_nota" => trim($_POST["no_nota"]),
                "tgl_pesan" => $_POST["tgl_pesan"],
            ];

            if ($d["id_pembelian"] < 1 || $d["id_supplier"] < 1 || $d["tgl_pesan"] === "") {
                throw new InvalidArgumentException("ID pembelian, supplier, dan tanggal pesan wajib diisi.");
            }

            $models["pembelian"]->tambah($d);
            flash("Pembelian berhasil dibuat. Tambahkan produk pada detail pembelian.");
            redirect("?page=detail&id=" . $d["id_pembelian"]);
        }

        if ($act === "detail_save") {
            $d = [
                "id_produk" => trim($_POST["id_produk"]),
                "jumlah" => (int) $_POST["jumlah"],
                "harga_beli" => (int) $_POST["harga_beli"],
            ];

            if ($d["jumlah"] < 1 || $d["harga_beli"] < 0 || $d["id_produk"] === "") {
                throw new InvalidArgumentException("Produk, jumlah, dan harga beli harus valid.");
            }

            $models["detail"]->tambah((int) $_POST["id_pembelian"], $d);
            flash("Detail pembelian ditambahkan.");
            redirect("?page=detail&id=" . (int) $_POST["id_pembelian"]);
        }

        if ($act === "status_save") {
            $models["pembelian"]->ubahStatus(
                (int) $_POST["id_pembelian"],
                $_POST["status"],
                $_POST["tgl_terima"] ?: null
            );

            flash("Status pembelian berhasil diperbarui.");
            redirect("?page=pembelian");
        }
    }

    if ($action === "delete" && isset($_GET["id"])) {
        $id = $_GET["id"];

        if ($page === "supplier") {
            $models["supplier"]->hapus((int) $id);
        } elseif ($page === "sales") {
            $models["sales"]->hapus((int) $id);
        } elseif ($page === "produk") {
            $models["produk"]->hapus((string) $id);
        } elseif ($page === "pembelian") {
            $models["pembelian"]->hapus((int) $id);
        } elseif ($page === "penawaran") {
            $models["penawaran"]->hapus((int) $_GET["supplier"], (string) $_GET["produk"]);
        } elseif ($page === "detail") {
            $models["detail"]->hapus((int) $_GET["id"], (string) $_GET["produk"]);
        }

        flash("Data berhasil dihapus.");
        redirect("?page=" . ($page === "detail" ? "detail&id=" . $id : $page));
    }
} catch (Throwable $ex) {
    $error = $ex->getMessage();
}

$suppliers = $models["supplier"]->semua();
$products = $models["produk"]->semua();
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

function selected($a, $b): string
{
    return (string) $a === (string) $b ? "selected" : "";
}

function inputField($label, $name, $value = "", $type = "text", $required = true, $readonly = false): void
{
    echo '<label>' . e($label) . '</label>'
        . '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" '
        . ($required ? "required" : "") . ' '
        . ($readonly ? "readonly" : "") . '>';
}

function searchBar(string $pageName, string $keyword, string $placeholder): void
{
    echo '<form method="get" class="search-bar">'
        . '<input type="hidden" name="page" value="' . e($pageName) . '">'
        . '<input type="text" name="q" placeholder="' . e($placeholder) . '" value="' . e($keyword) . '">'
        . '<button class="btn">Cari</button>';

    if ($keyword !== "") {
        echo '<a class="btn light" href="?page=' . e($pageName) . '">Reset</a>';
    }

    echo '</form>';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Niaga Elektronik</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="app">
        <aside class="sidebar">
            <div class="brand">NE<span>Niaga Elektronik</span></div>
            <nav>
                <a class="<?= $page === "dashboard" ? "active" : "" ?>" href="?">⌂ Dashboard</a>
                <a class="<?= $page === "supplier" ? "active" : "" ?>" href="?page=supplier">▣ Supplier</a>
                <a class="<?= $page === "sales" ? "active" : "" ?>" href="?page=sales">♙ Sales</a>
                <a class="<?= $page === "produk" ? "active" : "" ?>" href="?page=produk">▦ Produk</a>
                <a class="<?= $page === "penawaran" ? "active" : "" ?>" href="?page=penawaran">◇ Penawaran Produk</a>
                <a class="<?= in_array($page, ["pembelian", "detail"]) ? "active" : "" ?>" href="?page=pembelian">▤ Pembelian</a>
            </nav>
            <div class="side-note">Sistem pengelolaan supplier, produk, dan pembelian.</div>
        </aside>

        <main class="main">
            <header>
                <div>
                    <small>SISTEM INFORMASI</small>
                    <h1><?= e(ucwords(str_replace("_", " ", $page === "dashboard" ? "Dashboard" : $page))) ?></h1>
                </div>
                <span class="user">Admin Toko</span>
            </header>

            <?php if ($flash): ?>
                <div class="alert success"><?= e($flash["pesan"]) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($page === "dashboard"): ?>
                <?php
                $counts = [
                    "Supplier" => count($suppliers),
                    "Sales" => count($models["sales"]->semua()),
                    "Produk" => count($products),
                    "Pembelian" => count($models["pembelian"]->semua()),
                ];
                ?>
                <section class="welcome">
                    <div>
                        <span class="eyebrow">TOKO NIAGA ELEKTRONIK</span>
                        <h2>Selamat datang di sistem pengelolaan data.</h2>
                        <p>Kelola data supplier, sales, produk, penawaran harga, dan pembelian dalam satu aplikasi.</p>
                    </div>
                    <div class="welcome-mark">NE</div>
                </section>

                <div class="stats">
                    <?php foreach ($counts as $label => $num): ?>
                        <article class="stat">
                            <span><?= e($label) ?></span>
                            <strong><?= e($num) ?></strong>
                            <small>Data tersimpan</small>
                        </article>
                    <?php endforeach; ?>
                </div>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Alur pengelolaan</h2>
                            <p>Mulai dari pencatatan supplier hingga penerimaan barang.</p>
                        </div>
                    </div>
                    <div class="steps">
                        <span>Supplier</span>
                        <b>→</b>
                        <span>Penawaran</span>
                        <b>→</b>
                        <span>Pembelian</span>
                        <b>→</b>
                        <span>Detail & Stok</span>
                    </div>
                </section>

            <?php elseif ($page === "supplier"): ?>
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Data Supplier</h2>
                            <p>Daftar perusahaan pemasok yang bekerja sama dengan toko.</p>
                        </div>
                        <a class="btn" href="?page=supplier&action=add">+ Tambah Supplier</a>
                    </div>

                    <?php if ($action === "add" || $action === "edit"): ?>
                        <?php $r = $action === "edit" ? $models["supplier"]->cari((int) ($_GET["id"] ?? 0)) : null; ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="action" value="supplier_save">
                            <input type="hidden" name="old_id" value="<?= e($r["id_supplier"] ?? "") ?>">
                            <?php
                            inputField("ID Supplier", "id_supplier", $r["id_supplier"] ?? "", "number", true, $action === "edit");
                            inputField("Nama Supplier", "nama_supplier", $r["nama_supplier"] ?? "");
                            ?>
                            <button class="btn">Simpan</button>
                            <a class="btn light" href="?page=supplier">Batal</a>
                        </form>
                    <?php else: ?>
                        <?php
                        searchBar("supplier", $keyword, "Cari ID atau nama supplier...");
                        $listSupplier = $keyword !== "" ? $models["supplier"]->cariKata($keyword) : $suppliers;
                        ?>
                        <div class="table-wrap">
                            <table>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Supplier</th>
                                    <th>Produk Ditawarkan</th>
                                    <th>Aksi</th>
                                </tr>
                                <?php if (!$listSupplier): ?>
                                    <tr>
                                        <td colspan="4">Data supplier tidak ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($listSupplier as $r): ?>
                                    <tr>
                                        <td><?= e($r["id_supplier"]) ?></td>
                                        <td><?= e($r["nama_supplier"]) ?></td>
                                        <td><?= e($r["jumlah_produk"]) ?></td>
                                        <td>
                                            <a href="?page=supplier&action=edit&id=<?= $r["id_supplier"] ?>">Ubah</a> ·
                                            <a class="delete" href="?page=supplier&action=delete&id=<?= $r["id_supplier"] ?>" onclick="return confirm('Hapus supplier ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === "sales"): ?>
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Data Sales</h2>
                            <p>Kontak sales yang mewakili masing-masing supplier.</p>
                        </div>
                        <a class="btn" href="?page=sales&action=add">+ Tambah Sales</a>
                    </div>

                    <?php if ($action === "add" || $action === "edit"): ?>
                        <?php $r = $action === "edit" ? $models["sales"]->cari((int) ($_GET["id"] ?? 0)) : null; ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="action" value="sales_save">
                            <input type="hidden" name="old_id" value="<?= e($r["id_sales"] ?? "") ?>">
                            <?php
                            inputField("ID Sales", "id_sales", $r["id_sales"] ?? "", "number", true, $action === "edit");
                            inputField("Nama Sales", "nama_sales", $r["nama_sales"] ?? "");
                            inputField("Nomor HP", "no_hp", $r["no_hp"] ?? "", "tel");
                            ?>
                            <label>Supplier</label>
                            <select name="id_supplier" required>
                                <option value="">Pilih supplier</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s["id_supplier"] ?>" <?= selected($r["id_supplier"] ?? "", $s["id_supplier"]) ?>>
                                        <?= e($s["nama_supplier"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn">Simpan</button>
                            <a class="btn light" href="?page=sales">Batal</a>
                        </form>
                    <?php else: ?>
                        <?php
                        searchBar("sales", $keyword, "Cari nama sales, no. HP, atau supplier...");
                        $listSales = $keyword !== "" ? $models["sales"]->cariKata($keyword) : $models["sales"]->semua();
                        ?>
                        <div class="table-wrap">
                            <table>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Sales</th>
                                    <th>No. HP</th>
                                    <th>Supplier</th>
                                    <th>Aksi</th>
                                </tr>
                                <?php if (!$listSales): ?>
                                    <tr>
                                        <td colspan="5">Data sales tidak ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($listSales as $r): ?>
                                    <tr>
                                        <td><?= e($r["id_sales"]) ?></td>
                                        <td><?= e($r["nama_sales"]) ?></td>
                                        <td><?= e($r["no_hp"]) ?></td>
                                        <td><?= e($r["nama_supplier"]) ?></td>
                                        <td>
                                            <a href="?page=sales&action=edit&id=<?= $r["id_sales"] ?>">Ubah</a> ·
                                            <a class="delete" href="?page=sales&action=delete&id=<?= $r["id_sales"] ?>" onclick="return confirm('Hapus sales ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === "produk"): ?>
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Data Produk</h2>
                            <p>Identitas dan stok produk elektronik.</p>
                        </div>
                        <a class="btn" href="?page=produk&action=add">+ Tambah Produk</a>
                    </div>

                    <?php if ($action === "add" || $action === "edit"): ?>
                        <?php $r = $action === "edit" ? $models["produk"]->cari($_GET["id"] ?? "") : null; ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="action" value="produk_save">
                            <input type="hidden" name="old_id" value="<?= e($r["id_produk"] ?? "") ?>">
                            <?php
                            inputField("ID Produk", "id_produk", $r["id_produk"] ?? "", "text", true, $action === "edit");
                            inputField("Nama Produk", "nama_produk", $r["nama_produk"] ?? "");
                            inputField("Merek", "merek", $r["merek"] ?? "", "text", false);
                            inputField("Spesifikasi", "spesifikasi", $r["spesifikasi"] ?? "", "text", false);
                            inputField("Stok", "stok", $r["stok"] ?? 0, "number");
                            ?>
                            <button class="btn">Simpan</button>
                            <a class="btn light" href="?page=produk">Batal</a>
                        </form>
                    <?php else: ?>
                        <?php
                        searchBar("produk", $keyword, "Cari ID, nama produk, merek, atau spesifikasi...");
                        $listProduk = $keyword !== "" ? $models["produk"]->cariKata($keyword) : $products;
                        ?>
                        <div class="table-wrap">
                            <table>
                                <tr>
                                    <th>ID Produk</th>
                                    <th>Nama Produk</th>
                                    <th>Merek</th>
                                    <th>Spesifikasi</th>
                                    <th>Stok</th>
                                    <th>Aksi</th>
                                </tr>
                                <?php if (!$listProduk): ?>
                                    <tr>
                                        <td colspan="6">Data produk tidak ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($listProduk as $r): ?>
                                    <tr>
                                        <td><?= e($r["id_produk"]) ?></td>
                                        <td><?= e($r["nama_produk"]) ?></td>
                                        <td><?= e($r["merek"]) ?></td>
                                        <td><?= e($r["spesifikasi"]) ?></td>
                                        <td><?= e($r["stok"]) ?></td>
                                        <td>
                                            <a href="?page=produk&action=edit&id=<?= urlencode($r["id_produk"]) ?>">Ubah</a> ·
                                            <a class="delete" href="?page=produk&action=delete&id=<?= urlencode($r["id_produk"]) ?>" onclick="return confirm('Hapus produk ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === "penawaran"): ?>
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Penawaran Produk</h2>
                            <p>Harga produk berdasarkan supplier (kunci gabungan supplier dan produk).</p>
                        </div>
                        <a class="btn" href="?page=penawaran&action=add">+ Tambah Penawaran</a>
                    </div>

                    <?php if ($action === "add" || $action === "edit"): ?>
                        <?php
                        $editing = $action === "edit";
                        $oldS = (int) ($_GET["supplier"] ?? 0);
                        $oldP = $_GET["produk"] ?? "";
                        $row = null;

                        foreach ($models["penawaran"]->semua() as $x) {
                            if ($x["id_supplier"] === $oldS && $x["id_produk"] === $oldP) {
                                $row = $x;
                            }
                        }
                        ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="action" value="offer_save">
                            <?php if ($editing): ?>
                                <input type="hidden" name="old_offer" value="1">
                            <?php endif; ?>

                            <label>Supplier</label>
                            <select name="id_supplier" required <?= $editing ? "disabled" : "" ?>>
                                <option value="">Pilih supplier</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s["id_supplier"] ?>" <?= selected($row["id_supplier"] ?? "", $s["id_supplier"]) ?>>
                                        <?= e($s["nama_supplier"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id_supplier" value="<?= $oldS ?>">
                            <?php endif; ?>

                            <label>Produk</label>
                            <select name="id_produk" required <?= $editing ? "disabled" : "" ?>>
                                <option value="">Pilih produk</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= e($p["id_produk"]) ?>" <?= selected($row["id_produk"] ?? "", $p["id_produk"]) ?>>
                                        <?= e($p["id_produk"] . " - " . $p["nama_produk"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($editing): ?>
                                <input type="hidden" name="id_produk" value="<?= e($oldP) ?>">
                            <?php endif; ?>

                            <?php inputField("Harga Penawaran (Rp)", "harga", $row["harga"] ?? "", "number"); ?>
                            <button class="btn">Simpan</button>
                            <a class="btn light" href="?page=penawaran">Batal</a>
                        </form>
                    <?php else: ?>
                        <?php
                        searchBar("penawaran", $keyword, "Cari supplier, kode, atau nama produk...");
                        $listPenawaran = $keyword !== "" ? $models["penawaran"]->cariKata($keyword) : $models["penawaran"]->semua();
                        ?>
                        <div class="table-wrap">
                            <table>
                                <tr>
                                    <th>Supplier</th>
                                    <th>Produk</th>
                                    <th>Spesifikasi</th>
                                    <th>Harga</th>
                                    <th>Aksi</th>
                                </tr>
                                <?php if (!$listPenawaran): ?>
                                    <tr>
                                        <td colspan="5">Data penawaran produk tidak ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($listPenawaran as $r): ?>
                                    <tr>
                                        <td><?= e($r["nama_supplier"]) ?></td>
                                        <td><?= e($r["id_produk"] . " - " . $r["nama_produk"]) ?></td>
                                        <td><?= e($r["spesifikasi"]) ?></td>
                                        <td><?= rupiah($r["harga"]) ?></td>
                                        <td>
                                            <a href="?page=penawaran&action=edit&supplier=<?= $r["id_supplier"] ?>&produk=<?= urlencode($r["id_produk"]) ?>">Ubah</a> ·
                                            <a class="delete" href="?page=penawaran&action=delete&supplier=<?= $r["id_supplier"] ?>&produk=<?= urlencode($r["id_produk"]) ?>" onclick="return confirm('Hapus penawaran?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === "pembelian"): ?>
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Data Pembelian</h2>
                            <p>Catat pesanan kepada supplier dan pantau status penerimaan.</p>
                        </div>
                        <a class="btn" href="?page=pembelian&action=add">+ Buat Pembelian</a>
                    </div>

                    <?php if ($action === "add"): ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="action" value="purchase_save">
                            <?php inputField("ID Pembelian", "id_pembelian", "", "number"); ?>
                            <label>Supplier</label>
                            <select name="id_supplier" required>
                                <option value="">Pilih supplier</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s["id_supplier"] ?>"><?= e($s["nama_supplier"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php
                            inputField("Nomor Nota", "no_nota", "", "text", false);
                            inputField("Tanggal Pesan", "tgl_pesan", date("Y-m-d"), "date");
                            ?>
                            <button class="btn">Buat Pembelian</button>
                            <a class="btn light" href="?page=pembelian">Batal</a>
                        </form>
                    <?php else: ?>
                        <?php
                        searchBar("pembelian", $keyword, "Cari ID, no. nota, supplier, atau status...");
                        $listPembelian = $keyword !== "" ? $models["pembelian"]->cariKata($keyword) : $models["pembelian"]->semua();
                        ?>
                        <div class="table-wrap">
                            <table>
                                <tr>
                                    <th>ID</th>
                                    <th>No. Nota</th>
                                    <th>Supplier</th>
                                    <th>Tanggal Pesan</th>
                                    <th>Tanggal Terima</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                    <th>Aksi</th>
                                </tr>
                                <?php if (!$listPembelian): ?>
                                    <tr>
                                        <td colspan="8">Data pembelian tidak ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($listPembelian as $r): ?>
                                    <tr>
                                        <td><?= e($r["id_pembelian"]) ?></td>
                                        <td><?= e($r["no_nota"]) ?></td>
                                        <td><?= e($r["nama_supplier"]) ?></td>
                                        <td><?= e($r["tgl_pesan"]) ?></td>
                                        <td><?= e($r["tgl_terima"] ?? "-") ?></td>
                                        <td><span class="status"><?= e($r["status"]) ?></span></td>
                                        <td><?= rupiah($r["total"]) ?></td>
                                        <td>
                                            <a href="?page=detail&id=<?= $r["id_pembelian"] ?>">Detail</a> ·
                                            <a class="delete" href="?page=pembelian&action=delete&id=<?= $r["id_pembelian"] ?>" onclick="return confirm('Hapus pembelian ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === "detail"): ?>
                <?php
                $id = (int) ($_GET["id"] ?? 0);
                $purchase = $models["pembelian"]->cari($id);
                ?>
                <?php if (!$purchase): ?>
                    <div class="panel">Data pembelian tidak ditemukan. <a href="?page=pembelian">Kembali</a></div>
                <?php else: ?>
                    <?php $details = $models["detail"]->semua($id); ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Detail Pembelian #<?= e($id) ?></h2>
                                <p><?= e($purchase["nama_supplier"]) ?> · Nota <?= e($purchase["no_nota"]) ?></p>
                            </div>
                            <a class="btn light" href="?page=pembelian">← Kembali</a>
                        </div>

                        <div class="purchase-meta">
                            <span>Status: <b><?= e($purchase["status"]) ?></b></span>
                            <span>Total: <b><?= rupiah($models["detail"]->total($id)) ?></b></span>
                        </div>

                        <?php if ($purchase["status"] === "dipesan"): ?>
                            <form method="post" class="form-grid">
                                <input type="hidden" name="action" value="detail_save">
                                <input type="hidden" name="id_pembelian" value="<?= $id ?>">
                                <label>Produk</label>
                                <select name="id_produk" required>
                                    <option value="">Pilih produk</option>
                                    <?php foreach ($models["penawaran"]->opsiProdukSupplier((int) $purchase["id_supplier"]) as $p): ?>
                                        <option value="<?= e($p["id_produk"]) ?>">
                                            <?= e($p["id_produk"] . " - " . $p["nama_produk"] . " (Harga penawaran " . rupiah($p["harga"]) . ")") ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php
                                inputField("Jumlah", "jumlah", "1", "number");
                                inputField("Harga Beli Satuan (Rp)", "harga_beli", "", "number");
                                ?>
                                <button class="btn">Tambah ke Pembelian</button>
                            </form>
                        <?php endif; ?>

                        <div class="table-wrap">
                            <table>
                                <tr>
                                    <th>Produk</th>
                                    <th>Jumlah</th>
                                    <th>Harga Beli</th>
                                    <th>Subtotal</th>
                                    <?php if ($purchase["status"] === "dipesan"): ?>
                                        <th>Aksi</th>
                                    <?php endif; ?>
                                </tr>
                                <?php foreach ($details as $d): ?>
                                    <tr>
                                        <td><?= e($d["id_produk"] . " - " . $d["nama_produk"] . " " . $d["spesifikasi"]) ?></td>
                                        <td><?= e($d["jumlah"]) ?></td>
                                        <td><?= rupiah($d["harga_beli"]) ?></td>
                                        <td><?= rupiah($d["subtotal"]) ?></td>
                                        <?php if ($purchase["status"] === "dipesan"): ?>
                                            <td>
                                                <a class="delete" href="?page=detail&action=delete&id=<?= $id ?>&produk=<?= urlencode($d["id_produk"]) ?>" onclick="return confirm('Hapus item ini?')">Hapus</a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>

                        <?php if ($purchase["status"] !== "diterima" && $purchase["status"] !== "batal"): ?>
                            <form method="post" class="status-form">
                                <input type="hidden" name="action" value="status_save">
                                <input type="hidden" name="id_pembelian" value="<?= $id ?>">
                                <label>Ubah status</label>
                                <select name="status">
                                    <?php foreach (["dipesan", "lunas", "diterima", "batal"] as $st): ?>
                                        <option value="<?= $st ?>" <?= selected($purchase["status"], $st) ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label>Tanggal diterima</label>
                                <input type="date" name="tgl_terima" value="<?= date("Y-m-d") ?>">
                                <button class="btn">Perbarui Status</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <footer>Niaga Elektronik · Kelompok 2 - Pemrograman Lanjut </footer>
        </main>
    </div>
</body>

</html>