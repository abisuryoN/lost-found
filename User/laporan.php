<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_login();

$user_id = $_SESSION["user"]["id"];

$stmt = $conn->prepare(
    "SELECT
        items.*,
        categories.nama_kategori
     FROM items
     LEFT JOIN categories
        ON items.kategori_id = categories.id
     WHERE items.user_id = ?
     ORDER BY items.created_at DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Laporan Saya</title>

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

        <a href="tambah-laporan.php">
            + Laporan
        </a>

        <a href="cari.php">
            Cari
        </a>

        <a href="../logout.php">
            Logout
        </a>

    </nav>

</header>

<main class="container">

    <div class="page-header">

        <h1>Laporan Saya</h1>

        <a
            href="tambah-laporan.php"
            class="btn"
        >
            + Tambah Laporan
        </a>

    </div>

    <?php if (isset($_GET["success"])): ?>

        <div class="alert success">
            Laporan berhasil dibuat dan sedang menunggu verifikasi admin.
        </div>

    <?php endif; ?>

    <?php if ($result->num_rows === 0): ?>

        <div class="empty-state">

            <h3>Belum ada laporan</h3>

            <p>
                Anda belum membuat laporan barang.
            </p>

            <a
                href="tambah-laporan.php"
                class="btn"
            >
                Buat Laporan
            </a>

        </div>

    <?php else: ?>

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

                        <span class="badge">
                            <?= htmlspecialchars(
                                ucfirst($item["tipe"])
                            ) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars(
                                $item["nama_barang"]
                            ) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars(
                                $item["lokasi"]
                            ) ?>
                        </p>

                        <p>
                            <?= date(
                                "d-m-Y",
                                strtotime($item["tanggal"])
                            ) ?>
                        </p>

                        <span class="badge status-<?= htmlspecialchars($item["status"]) ?>">
                            <?= htmlspecialchars(
                                ucfirst($item["status"])
                            ) ?>
                        </span>

                        <br><br>

                        <a
                            href="detail.php?id=<?= $item["id"] ?>"
                            class="btn small"
                        >
                            Lihat Detail
                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>