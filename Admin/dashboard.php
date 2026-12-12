<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_admin();

/*
|--------------------------------------------------------------------------
| Statistik Dashboard
|--------------------------------------------------------------------------
*/

$total_users = 0;
$total_items = 0;
$total_claims = 0;
$total_categories = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM users");
if ($result) {
    $total_users = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM items");
if ($result) {
    $total_items = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM claims");
if ($result) {
    $total_claims = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM categories");
if ($result) {
    $total_categories = $result->fetch_assoc()["total"];
}


/*
|--------------------------------------------------------------------------
| Status Laporan
|--------------------------------------------------------------------------
*/

$menunggu_items = 0;
$disetujui_items = 0;
$ditolak_items = 0;
$selesai_items = 0;

$result = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM items
    GROUP BY status
");

if ($result) {

    while ($row = $result->fetch_assoc()) {

        if ($row["status"] === "menunggu") {
            $menunggu_items = $row["total"];
        }

        if ($row["status"] === "disetujui") {
            $disetujui_items = $row["total"];
        }

        if ($row["status"] === "ditolak") {
            $ditolak_items = $row["total"];
        }

        if ($row["status"] === "selesai") {
            $selesai_items = $row["total"];
        }
    }
}


/*
|--------------------------------------------------------------------------
| Status Klaim
|--------------------------------------------------------------------------
*/

$menunggu_claims = 0;
$disetujui_claims = 0;
$ditolak_claims = 0;

$result = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM claims
    GROUP BY status
");

if ($result) {

    while ($row = $result->fetch_assoc()) {

        if ($row["status"] === "menunggu") {
            $menunggu_claims = $row["total"];
        }

        if ($row["status"] === "disetujui") {
            $disetujui_claims = $row["total"];
        }

        if ($row["status"] === "ditolak") {
            $ditolak_claims = $row["total"];
        }
    }
}


/*
|--------------------------------------------------------------------------
| Laporan Terbaru
|--------------------------------------------------------------------------
*/

$recent_items = $conn->query("
    SELECT
        items.id,
        items.nama_barang,
        items.tipe,
        items.status,
        items.tanggal,
        users.nama AS nama_user,
        categories.nama_kategori
    FROM items
    LEFT JOIN users
        ON items.user_id = users.id
    LEFT JOIN categories
        ON items.kategori_id = categories.id
    ORDER BY items.created_at DESC
    LIMIT 5
");

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Lost & Found</title>

    <link rel="stylesheet"
          href="../Asset/css/style.css">

</head>

<body>

<!-- NAVBAR -->

<header class="navbar">

    <div class="brand">
        Lost<span>&</span>Found
    </div>

    <nav>

        <a href="dashboard.php">
            Dashboard
        </a>

        <a href="items.php">
            Laporan
        </a>

        <a href="claims.php">
            Klaim
        </a>

        <a href="users.php">
            Users
        </a>

        <a href="kategori.php">
            Kategori
        </a>

        <a href="../logout.php">
            Logout
        </a>

    </nav>

</header>


<!-- CONTENT -->

<main class="container">

    <div class="page-header">

        <h1>
            Dashboard Admin
        </h1>

        <p>
            Kelola seluruh data sistem Lost & Found.
        </p>

    </div>


    <!-- STATISTIK -->

    <div class="dashboard-grid">

        <div class="dashboard-card">

            <h3>
                Total Users
            </h3>

            <div class="number">
                <?= $total_users ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Total Laporan
            </h3>

            <div class="number">
                <?= $total_items ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Total Klaim
            </h3>

            <div class="number">
                <?= $total_claims ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Total Kategori
            </h3>

            <div class="number">
                <?= $total_categories ?>
            </div>

        </div>

    </div>


    <!-- STATUS LAPORAN -->

    <div class="page-header">

        <h2>
            Status Laporan
        </h2>

    </div>


    <div class="dashboard-grid">

        <div class="dashboard-card">

            <h3>
                Menunggu
            </h3>

            <div class="number">
                <?= $menunggu_items ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Disetujui
            </h3>

            <div class="number">
                <?= $disetujui_items ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Ditolak
            </h3>

            <div class="number">
                <?= $ditolak_items ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Selesai
            </h3>

            <div class="number">
                <?= $selesai_items ?>
            </div>

        </div>

    </div>


    <!-- STATUS KLAIM -->

    <div class="page-header">

        <h2>
            Status Klaim
        </h2>

    </div>


    <div class="dashboard-grid">

        <div class="dashboard-card">

            <h3>
                Klaim Menunggu
            </h3>

            <div class="number">
                <?= $menunggu_claims ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Klaim Disetujui
            </h3>

            <div class="number">
                <?= $disetujui_claims ?>
            </div>

        </div>


        <div class="dashboard-card">

            <h3>
                Klaim Ditolak
            </h3>

            <div class="number">
                <?= $ditolak_claims ?>
            </div>

        </div>

    </div>


    <!-- LAPORAN TERBARU -->

    <div class="page-header">

        <h2>
            Laporan Terbaru
        </h2>

        <p>
            Lima laporan terakhir yang masuk ke sistem.
        </p>

    </div>


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No</th>

                    <th>Barang</th>

                    <th>Tipe</th>

                    <th>Kategori</th>

                    <th>User</th>

                    <th>Tanggal</th>

                    <th>Status</th>

                </tr>

            </thead>


            <tbody>

            <?php if ($recent_items && $recent_items->num_rows > 0): ?>

                <?php $no = 1; ?>

                <?php while ($item = $recent_items->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?= $no++ ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item["nama_barang"]) ?>
                        </td>

                        <td>

                            <?php if ($item["tipe"] === "hilang"): ?>

                                <span class="badge">
                                    Hilang
                                </span>

                            <?php else: ?>

                                <span class="badge">
                                    Ditemukan
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $item["nama_kategori"] ?? "-"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $item["nama_user"] ?? "-"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item["tanggal"]) ?>
                        </td>

                        <td>

                            <span class="badge status-<?= htmlspecialchars($item["status"]) ?>">

                                <?= ucfirst(
                                    htmlspecialchars($item["status"])
                                ) ?>

                            </span>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td colspan="7"
                        style="text-align:center;">

                        Belum ada laporan.

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>


<footer>

    <p>
        &copy; <?= date("Y") ?> Lost & Found
    </p>

</footer>

</body>

</html>