<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_login();

$user_id = $_SESSION["user"]["id"];
$nama_user = $_SESSION["user"]["nama"];

$error = "";

$tipe = "";
$nama_barang = "";
$kategori_id = "";
$deskripsi = "";
$lokasi = "";
$tanggal = "";

$categories = $conn->query("
    SELECT id, nama_kategori
    FROM categories
    ORDER BY nama_kategori ASC
");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tipe = isset($_POST["tipe"])
        ? trim($_POST["tipe"])
        : "";

    $nama_barang = isset($_POST["nama_barang"])
        ? trim($_POST["nama_barang"])
        : "";

    $kategori_id = isset($_POST["kategori_id"])
        ? (int) $_POST["kategori_id"]
        : 0;

    $deskripsi = isset($_POST["deskripsi"])
        ? trim($_POST["deskripsi"])
        : "";

    $lokasi = isset($_POST["lokasi"])
        ? trim($_POST["lokasi"])
        : "";

    $tanggal = isset($_POST["tanggal"])
        ? trim($_POST["tanggal"])
        : "";

    if ($tipe !== "hilang" && $tipe !== "ditemukan") {
        $error = "Silakan pilih jenis laporan.";
    } elseif ($nama_barang === "") {
        $error = "Nama barang wajib diisi.";
    } elseif ($kategori_id <= 0) {
        $error = "Silakan pilih kategori barang.";
    } elseif ($deskripsi === "") {
        $error = "Deskripsi barang wajib diisi.";
    } elseif ($lokasi === "") {
        $error = "Lokasi kejadian wajib diisi.";
    } elseif ($tanggal === "") {
        $error = "Tanggal kejadian wajib diisi.";
    } else {

        // Periksa apakah kategori tersedia
        $stmt = $conn->prepare("
            SELECT id
            FROM categories
            WHERE id = ?
            LIMIT 1
        ");

        if (!$stmt) {
            $error = "Gagal memeriksa kategori: " . $conn->error;
        } else {

            $stmt->bind_param("i", $kategori_id);
            $stmt->execute();
            $stmt->bind_result($category_check);

            if (!$stmt->fetch()) {
                $error = "Kategori barang tidak ditemukan.";
            }

            $stmt->close();
        }

        $foto_name = null;

        // Proses upload foto jika ada
        if ($error === "" && isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Foto gagal diunggah.";
            } elseif ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 2 MB.";
            } else {

                $tmp_name = $_FILES["foto"]["tmp_name"];

                $image_info = @getimagesize($tmp_name);

                if ($image_info === false) {
                    $error = "File yang diunggah bukan gambar yang valid.";
                } else {

                    $allowed_mime = [
                        "image/jpeg",
                        "image/png",
                        "image/webp"
                    ];

                    $mime_type = $image_info["mime"];

                    if (!in_array($mime_type, $allowed_mime, true)) {
                        $error = "Format foto harus JPG, PNG, atau WEBP.";
                    } else {

                        $upload_dir = "../uploads/items/";

                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }

                        if ($mime_type === "image/jpeg") {
                            $extension = "jpg";
                        } elseif ($mime_type === "image/png") {
                            $extension = "png";
                        } else {
                            $extension = "webp";
                        }

                        $foto_name = "item_" .
                            date("YmdHis") . "_" .
                            uniqid() . "." .
                            $extension;

                        $target_file = $upload_dir . $foto_name;

                        if (!move_uploaded_file($tmp_name, $target_file)) {
                            $error = "Foto gagal disimpan ke folder uploads.";
                            $foto_name = null;
                        }
                    }
                }
            }
        }

        // Simpan laporan ke database
        if ($error === "") {

            $stmt = $conn->prepare("
                INSERT INTO items
                (
                    user_id,
                    tipe,
                    nama_barang,
                    kategori_id,
                    deskripsi,
                    lokasi,
                    tanggal,
                    foto,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')
            ");

            if (!$stmt) {
                $error = "Gagal menyiapkan query: " . $conn->error;
            } else {

                $stmt->bind_param(
                    "ississss",
                    $user_id,
                    $tipe,
                    $nama_barang,
                    $kategori_id,
                    $deskripsi,
                    $lokasi,
                    $tanggal,
                    $foto_name
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    header("Location: dashboard.php?success=laporan");
                    exit;

                } else {

                    $error = "Laporan gagal disimpan: " . $stmt->error;

                    $stmt->close();

                    // Hapus foto jika database gagal menyimpan
                    if (!empty($foto_name)) {
                        $file_path = "../uploads/items/" . $foto_name;

                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Laporan - Lost & Found</title>

    <link rel="stylesheet" href="../Asset/css/style.css">
</head>

<body>

<header class="navbar">

    <div class="brand">
        Lost<span>&</span>Found
    </div>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="tambah-laporan.php">Tambah Laporan</a>
        <a href="cari.php">Cari Barang</a>
        <a href="laporan.php">Laporan Saya</a>
        <a href="profil.php">Profil</a>
        <a href="../logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <div class="page-header">

        <h1>Tambah Laporan Barang</h1>

        <p>
            Silakan isi data barang hilang atau barang yang ditemukan.
        </p>

    </div>

    <?php if ($error !== ""): ?>

        <div class="alert error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <div class="form-card">

        <h2>Formulir Laporan</h2>

        <form method="POST" enctype="multipart/form-data">

            <label for="tipe">
                Jenis Laporan
            </label>

            <select name="tipe" id="tipe" required>

                <option value="">
                    -- Pilih Jenis Laporan --
                </option>

                <option
                    value="hilang"
                    <?= $tipe === "hilang" ? "selected" : "" ?>
                >
                    Barang Hilang
                </option>

                <option
                    value="ditemukan"
                    <?= $tipe === "ditemukan" ? "selected" : "" ?>
                >
                    Barang Ditemukan
                </option>

            </select>

            <label for="nama_barang">
                Nama Barang
            </label>

            <input
                type="text"
                name="nama_barang"
                id="nama_barang"
                placeholder="Contoh: Dompet kulit hitam"
                value="<?= htmlspecialchars($nama_barang) ?>"
                required
            >

            <label for="kategori_id">
                Kategori Barang
            </label>

            <select name="kategori_id" id="kategori_id" required>

                <option value="">
                    -- Pilih Kategori --
                </option>

                <?php if ($categories && $categories->num_rows > 0): ?>

                    <?php while ($category = $categories->fetch_assoc()): ?>

                        <option
                            value="<?= (int) $category["id"] ?>"
                            <?= (int) $kategori_id === (int) $category["id"] ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($category["nama_kategori"]) ?>
                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>

            <label for="deskripsi">
                Deskripsi Barang
            </label>

            <textarea
                name="deskripsi"
                id="deskripsi"
                placeholder="Jelaskan ciri-ciri barang, warna, merek, isi, atau tanda khusus lainnya"
                required
            ><?= htmlspecialchars($deskripsi) ?></textarea>

            <label for="lokasi">
                Lokasi Kejadian
            </label>

            <input
                type="text"
                name="lokasi"
                id="lokasi"
                placeholder="Contoh: Gedung Kampus A lantai 2"
                value="<?= htmlspecialchars($lokasi) ?>"
                required
            >

            <label for="tanggal">
                Tanggal Kejadian
            </label>

            <input
                type="date"
                name="tanggal"
                id="tanggal"
                value="<?= htmlspecialchars($tanggal) ?>"
                required
            >

            <label for="foto">
                Foto Barang
            </label>

            <input
                type="file"
                name="foto"
                id="foto"
                accept="image/jpeg,image/png,image/webp"
            >

            <small>
                Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.
            </small>

            <div class="form-actions">

                <a href="dashboard.php" class="btn secondary">
                    Batal
                </a>

                <button type="submit" class="btn">
                    Simpan Laporan
                </button>

            </div>

        </form>

    </div>

</main>

<footer>
    <p>
        &copy; <?= date("Y") ?> Lost & Found
    </p>
</footer>

</body>
</html>