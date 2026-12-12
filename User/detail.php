<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_login();

$id = isset($_GET["id"])
    ? (int)$_GET["id"]
    : 0;

if ($id <= 0) {
    die("ID laporan tidak valid.");
}

$stmt = $conn->prepare(
    "SELECT
        items.*,
        categories.nama_kategori,
        users.nama AS nama_pelapor
     FROM items
     LEFT JOIN categories
        ON items.kategori_id = categories.id
     INNER JOIN users
        ON items.user_id = users.id
     WHERE items.id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

$item = $result->fetch_assoc();

if (!$item) {
    die("Laporan tidak ditemukan.");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($item["nama_barang"]) ?>
    </title>

    <link rel="stylesheet"
          href="../Asset/css/style.css">

</head>

<body>

<header class="navbar">

    <div class="brand">
        Lost<span>&</span>Found
    </div>

    <nav>

        <a href="dashboard.php">
            Dashboard
        </a>

        <a href="laporan.php">
            Laporan Saya
        </a>

        <a href="cari.php">
            Cari Barang
        </a>

        <a href="../logout.php">
            Logout
        </a>

    </nav>

</header>

<main class="container">

    <div class="detail-card">

        <?php if (!empty($item["foto"])): ?>

            <div class="detail-image">

                <img
                    src="../uploads/items/<?= htmlspecialchars($item["foto"]) ?>"
                    alt="<?= htmlspecialchars($item["nama_barang"]) ?>"
                >

            </div>

        <?php endif; ?>

        <div class="detail-content">

            <span class="badge">
                <?= htmlspecialchars(
                    ucfirst($item["tipe"])
                ) ?>
            </span>

            <h1>
                <?= htmlspecialchars(
                    $item["nama_barang"]
                ) ?>
            </h1>

            <p>
                <strong>Kategori:</strong>
                <?= htmlspecialchars(
                    $item["nama_kategori"] ?? "-"
                ) ?>
            </p>

            <p>
                <strong>Lokasi:</strong>
                <?= htmlspecialchars(
                    $item["lokasi"]
                ) ?>
            </p>

            <p>
                <strong>Tanggal:</strong>
                <?= date(
                    "d-m-Y",
                    strtotime($item["tanggal"])
                ) ?>
            </p>

            <p>
                <strong>Pelapor:</strong>
                <?= htmlspecialchars(
                    $item["nama_pelapor"]
                ) ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?= htmlspecialchars(
                    ucfirst($item["status"])
                ) ?>
            </p>

            <hr>

            <h3>Deskripsi</h3>

            <p>
                <?= nl2br(
                    htmlspecialchars($item["deskripsi"])
                ) ?>
            </p>

            <?php

            $current_user_id =
                $_SESSION["user"]["id"];

            $can_claim =
                $item["user_id"] != $current_user_id &&
                $item["status"] === "disetujui";

            ?>

            <?php if ($can_claim): ?>

                <a
                    href="claim.php?id=<?= $item["id"] ?>"
                    class="btn"
                >
                    Klaim Barang
                </a>

            <?php endif; ?>

            <a
                href="cari.php"
                class="btn secondary"
            >
                Kembali

            </a>

        </div>

    </div>

</main>

</body>
</html>