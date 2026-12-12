<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_login();

$keyword = isset($_GET["keyword"])
    ? trim($_GET["keyword"])
    : "";

$tipe = isset($_GET["tipe"])
    ? trim($_GET["tipe"])
    : "";

$kategori_id = isset($_GET["kategori_id"])
    ? (int) $_GET["kategori_id"]
    : 0;

$categories = $conn->query("
    SELECT id, nama_kategori
    FROM categories
    ORDER BY nama_kategori ASC
");

$sql = "
    SELECT
        items.id,
        items.tipe,
        items.nama_barang,
        items.deskripsi,
        items.lokasi,
        items.tanggal,
        items.foto,
        categories.nama_kategori,
        users.nama AS nama_pelapor
    FROM items
    LEFT JOIN categories
        ON items.kategori_id = categories.id
    LEFT JOIN users
        ON items.user_id = users.id
    WHERE items.status = 'disetujui'
";

$params = [];
$types = "";

if ($keyword !== "") {

    $sql .= "
        AND (
            items.nama_barang LIKE ?
            OR items.deskripsi LIKE ?
            OR items.lokasi LIKE ?
        )
    ";

    $search_keyword = "%" . $keyword . "%";

    $params[] = $search_keyword;
    $params[] = $search_keyword;
    $params[] = $search_keyword;

    $types .= "sss";
}

if ($tipe === "hilang" || $tipe === "ditemukan") {

    $sql .= " AND items.tipe = ? ";

    $params[] = $tipe;
    $types .= "s";
}

if ($kategori_id > 0) {

    $sql .= " AND items.kategori_id = ? ";

    $params[] = $kategori_id;
    $types .= "i";
}

$sql .= " ORDER BY items.created_at DESC ";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Query pencarian gagal: " . $conn->error);
}

if (count($params) > 0) {

    $bind_params = [];
    $bind_params[] = $types;

    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }

    call_user_func_array(
        [$stmt, "bind_param"],
        $bind_params
    );
}

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cari Barang - Lost & Found</title>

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

        <h1>Cari Barang</h1>

        <p>
            Cari barang hilang atau barang yang ditemukan.
        </p>

    </div>

    <div class="search-box">

        <form method="GET" class="search-form">

            <input
                type="text"
                name="keyword"
                placeholder="Cari nama barang, deskripsi, atau lokasi"
                value="<?= htmlspecialchars($keyword) ?>"
            >

            <select name="tipe">

                <option value="">
                    Semua Jenis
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

            <select name="kategori_id">

                <option value="">
                    Semua Kategori
                </option>

                <?php if ($categories && $categories->num_rows > 0): ?>

                    <?php while ($category = $categories->fetch_assoc()): ?>

                        <option
                            value="<?= (int) $category["id"] ?>"
                            <?= $kategori_id === (int) $category["id"] ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($category["nama_kategori"]) ?>
                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>

            <button type="submit" class="btn">
                Cari
            </button>

        </form>

        <?php if ($keyword !== "" || $tipe !== "" || $kategori_id > 0): ?>

            <br>

            <a href="cari.php" class="btn secondary">
                Reset Pencarian
            </a>

        <?php endif; ?>

    </div>

    <div class="search-result-header">

        <h2>
            Hasil Pencarian
        </h2>

        <p>
            Ditemukan <?= $result->num_rows ?> barang yang sesuai.
        </p>

    </div>

    <?php if ($result->num_rows > 0): ?>

        <div class="item-grid">

            <?php while ($item = $result->fetch_assoc()): ?>

                <div class="item-card">

                    <?php if (!empty($item["foto"])): ?>

                        <img
                            src="../uploads/items/<?= htmlspecialchars($item["foto"]) ?>"
                            alt="<?= htmlspecialchars($item["nama_barang"]) ?>"
                        >

                    <?php else: ?>

                        <div class="no-image">
                            Tidak ada foto
                        </div>

                    <?php endif; ?>

                    <div class="item-card-content">

                        <?php if ($item["tipe"] === "hilang"): ?>

                            <span class="badge status-ditolak">
                                Barang Hilang
                            </span>

                        <?php else: ?>

                            <span class="badge status-disetujui">
                                Barang Ditemukan
                            </span>

                        <?php endif; ?>

                        <h3>
                            <?= htmlspecialchars($item["nama_barang"]) ?>
                        </h3>

                        <p>
                            <strong>Kategori:</strong>
                            <?= htmlspecialchars($item["nama_kategori"] ?? "-") ?>
                        </p>

                        <p>
                            <strong>Lokasi:</strong>
                            <?= htmlspecialchars($item["lokasi"]) ?>
                        </p>

                        <p>
                            <strong>Tanggal:</strong>
                            <?= htmlspecialchars($item["tanggal"]) ?>
                        </p>

                        <p>
                            <strong>Pelapor:</strong>
                            <?= htmlspecialchars($item["nama_pelapor"] ?? "-") ?>
                        </p>

                        <br>

                        <a
                            href="detail.php?id=<?= (int) $item["id"] ?>"
                            class="btn full"
                        >
                            Lihat Detail
                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h3>Barang tidak ditemukan</h3>

            <p>
                Coba gunakan kata kunci atau filter pencarian lainnya.
            </p>

            <a href="cari.php" class="btn">
                Tampilkan Semua Barang
            </a>

        </div>

    <?php endif; ?>

</main>

<footer>

    <p>
        &copy; <?= date("Y") ?> Lost & Found
    </p>

</footer>

</body>

</html>

<?php

$stmt->close();

?>