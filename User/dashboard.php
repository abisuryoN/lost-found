<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_login();

$user_id = (int) $_SESSION["user"]["id"];
$nama_user = $_SESSION["user"]["nama"];

// ======================================================
// STATISTIK LAPORAN USER
// ======================================================

$total_laporan = 0;
$total_hilang = 0;
$total_ditemukan = 0;
$total_menunggu = 0;
$total_disetujui = 0;
$total_selesai = 0;

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(tipe = 'hilang') AS hilang,
        SUM(tipe = 'ditemukan') AS ditemukan,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'disetujui') AS disetujui,
        SUM(status = 'selesai') AS selesai
    FROM items
    WHERE user_id = ?
");

if ($stmt) {

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $stmt->bind_result(
        $total_laporan,
        $total_hilang,
        $total_ditemukan,
        $total_menunggu,
        $total_disetujui,
        $total_selesai
    );

    $stmt->fetch();
    $stmt->close();
}

$total_laporan = (int) $total_laporan;
$total_hilang = (int) $total_hilang;
$total_ditemukan = (int) $total_ditemukan;
$total_menunggu = (int) $total_menunggu;
$total_disetujui = (int) $total_disetujui;
$total_selesai = (int) $total_selesai;


// ======================================================
// STATISTIK CLAIM USER
// ======================================================

$total_claim = 0;
$claim_menunggu = 0;
$claim_disetujui = 0;
$claim_ditolak = 0;

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'disetujui') AS disetujui,
        SUM(status = 'ditolak') AS ditolak
    FROM claims
    WHERE user_id = ?
");

if ($stmt) {

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $stmt->bind_result(
        $total_claim,
        $claim_menunggu,
        $claim_disetujui,
        $claim_ditolak
    );

    $stmt->fetch();
    $stmt->close();
}

$total_claim = (int) $total_claim;
$claim_menunggu = (int) $claim_menunggu;
$claim_disetujui = (int) $claim_disetujui;
$claim_ditolak = (int) $claim_ditolak;


// ======================================================
// RIWAYAT LAPORAN TERBARU
// ======================================================

$laporan_terbaru = [];

$stmt = $conn->prepare("
    SELECT
        items.id,
        items.tipe,
        items.nama_barang,
        items.lokasi,
        items.tanggal,
        items.foto,
        items.status,
        categories.nama_kategori
    FROM items
    LEFT JOIN categories
        ON items.kategori_id = categories.id
    WHERE items.user_id = ?
    ORDER BY items.created_at DESC
    LIMIT 5
");

if ($stmt) {

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $stmt->bind_result(
        $item_id,
        $tipe,
        $nama_barang,
        $lokasi,
        $tanggal,
        $foto,
        $status,
        $nama_kategori
    );

    while ($stmt->fetch()) {

        $laporan_terbaru[] = [
            "id" => $item_id,
            "tipe" => $tipe,
            "nama_barang" => $nama_barang,
            "lokasi" => $lokasi,
            "tanggal" => $tanggal,
            "foto" => $foto,
            "status" => $status,
            "nama_kategori" => $nama_kategori
        ];
    }

    $stmt->close();
}


// ======================================================
// RIWAYAT CLAIM
// ======================================================
// PENTING:
// Tidak ada filter status.
// Jadi claim MENUNGGU, DISETUJUI dan DITOLAK
// semuanya tetap tampil.
// ======================================================

$riwayat_claim = [];

$stmt = $conn->prepare("
    SELECT
        claims.id,
        claims.item_id,
        claims.alasan,
        claims.bukti,
        claims.status,
        claims.tanggal,

        items.nama_barang,
        items.foto,
        items.tipe,
        items.status AS status_barang

    FROM claims

    LEFT JOIN items
        ON claims.item_id = items.id

    WHERE claims.user_id = ?

    ORDER BY claims.tanggal DESC
");

if ($stmt) {

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $stmt->bind_result(
        $claim_id,
        $claim_item_id,
        $claim_alasan,
        $claim_bukti,
        $claim_status,
        $claim_tanggal,
        $claim_nama_barang,
        $claim_foto,
        $claim_tipe,
        $claim_status_barang
    );

    while ($stmt->fetch()) {

        $riwayat_claim[] = [
            "id" => $claim_id,
            "item_id" => $claim_item_id,
            "alasan" => $claim_alasan,
            "bukti" => $claim_bukti,
            "status" => $claim_status,
            "tanggal" => $claim_tanggal,
            "nama_barang" => $claim_nama_barang,
            "foto" => $claim_foto,
            "tipe" => $claim_tipe,
            "status_barang" => $claim_status_barang
        ];
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Dashboard User - Lost & Found</title>

    <link
        rel="stylesheet"
        href="../Asset/css/style.css"
    >

</head>

<body>

<!-- =====================================================
     NAVBAR
===================================================== -->

<nav class="navbar">

    <div class="nav-container">

        <a
            href="dashboard.php"
            class="brand"
        >
            Lost<span>&</span>Found
        </a>

        <div class="nav-menu">

            <a
                href="dashboard.php"
                class="active"
            >
                Dashboard
            </a>

            <a href="tambah-laporan.php">
                Tambah Laporan
            </a>

            <a href="cari.php">
                Cari Barang
            </a>

            <a href="laporan.php">
                Laporan Saya
            </a>

            <a href="profil.php">
                Profil
            </a>

            <a
                href="../logout.php"
                class="btn btn-danger"
            >
                Logout
            </a>

        </div>

    </div>

</nav>


<!-- =====================================================
     MAIN
===================================================== -->

<main class="container">

    <!-- HEADER -->

    <div class="page-header">

        <h1>
            Dashboard
        </h1>

        <p>
            Selamat datang,
            <strong>
                <?= htmlspecialchars($nama_user) ?>
            </strong>
        </p>

    </div>


    <!-- =================================================
         STATISTIK LAPORAN
    ================================================== -->

    <div class="dashboard-grid">

        <div class="dashboard-card">

            <h3>
                Total Laporan
            </h3>

            <div class="dashboard-number">
                <?= $total_laporan ?>
            </div>

            <p>
                Semua laporan Anda
            </p>

        </div>


        <div class="dashboard-card">

            <h3>
                Barang Hilang
            </h3>

            <div class="dashboard-number">
                <?= $total_hilang ?>
            </div>

            <p>
                Laporan barang hilang
            </p>

        </div>


        <div class="dashboard-card">

            <h3>
                Barang Ditemukan
            </h3>

            <div class="dashboard-number">
                <?= $total_ditemukan ?>
            </div>

            <p>
                Laporan barang ditemukan
            </p>

        </div>


        <div class="dashboard-card">

            <h3>
                Menunggu
            </h3>

            <div class="dashboard-number">
                <?= $total_menunggu ?>
            </div>

            <p>
                Menunggu persetujuan admin
            </p>

        </div>


        <div class="dashboard-card">

            <h3>
                Disetujui
            </h3>

            <div class="dashboard-number">
                <?= $total_disetujui ?>
            </div>

            <p>
                Laporan telah disetujui
            </p>

        </div>


        <div class="dashboard-card">

            <h3>
                Selesai
            </h3>

            <div class="dashboard-number">
                <?= $total_selesai ?>
            </div>

            <p>
                Laporan telah selesai
            </p>

        </div>

    </div>


    <!-- =================================================
         STATISTIK CLAIM
    ================================================== -->

    <section class="form-card">

        <div class="page-header">

            <h2>
                Statistik Claim
            </h2>

            <p>
                Status pengajuan claim barang Anda.
            </p>

        </div>


        <div class="dashboard-grid">

            <div class="dashboard-card">

                <h3>
                    Total Claim
                </h3>

                <div class="dashboard-number">
                    <?= $total_claim ?>
                </div>

                <p>
                    Semua pengajuan claim
                </p>

            </div>


            <div class="dashboard-card">

                <h3>
                    Claim Menunggu
                </h3>

                <div class="dashboard-number">
                    <?= $claim_menunggu ?>
                </div>

                <p>
                    Sedang diperiksa admin
                </p>

            </div>


            <div class="dashboard-card">

                <h3>
                    Claim Disetujui
                </h3>

                <div class="dashboard-number">
                    <?= $claim_disetujui ?>
                </div>

                <p>
                    Claim berhasil disetujui
                </p>

            </div>


            <div class="dashboard-card">

                <h3>
                    Claim Ditolak
                </h3>

                <div class="dashboard-number">
                    <?= $claim_ditolak ?>
                </div>

                <p>
                    Claim ditolak admin
                </p>

            </div>

        </div>

    </section>


    <!-- =================================================
         LAPORAN TERBARU
    ================================================== -->

    <section class="form-card">

        <div class="page-header">

            <h2>
                Laporan Terbaru
            </h2>

            <p>
                Lima laporan terakhir yang Anda buat.
            </p>

        </div>


        <?php if (count($laporan_terbaru) > 0): ?>

            <div class="item-grid">

                <?php foreach ($laporan_terbaru as $item): ?>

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

                                <?=
                                    $item["tipe"] === "hilang"
                                    ? "Barang Hilang"
                                    : "Barang Ditemukan"
                                ?>

                            </span>


                            <h3>
                                <?= htmlspecialchars($item["nama_barang"]) ?>
                            </h3>


                            <?php if (!empty($item["nama_kategori"])): ?>

                                <p>
                                    <strong>Kategori:</strong>
                                    <?= htmlspecialchars($item["nama_kategori"]) ?>
                                </p>

                            <?php endif; ?>


                            <p>
                                <strong>Lokasi:</strong>
                                <?= htmlspecialchars($item["lokasi"]) ?>
                            </p>


                            <p>
                                <strong>Tanggal:</strong>
                                <?= htmlspecialchars($item["tanggal"]) ?>
                            </p>


                            <p>

                                <strong>Status:</strong>

                                <?php if ($item["status"] === "menunggu"): ?>

                                    <span class="badge status-menunggu">
                                        Menunggu
                                    </span>

                                <?php elseif ($item["status"] === "disetujui"): ?>

                                    <span class="badge status-disetujui">
                                        Disetujui
                                    </span>

                                <?php elseif ($item["status"] === "ditolak"): ?>

                                    <span class="badge status-ditolak">
                                        Ditolak
                                    </span>

                                <?php elseif ($item["status"] === "selesai"): ?>

                                    <span class="badge status-disetujui">
                                        Selesai
                                    </span>

                                <?php endif; ?>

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

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>
                    Belum Ada Laporan
                </h3>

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

        <?php endif; ?>

    </section>


    <!-- =================================================
         RIWAYAT CLAIM
    ================================================== -->

    <section class="form-card">

        <div class="page-header">

            <h2>
                Riwayat Claim Saya
            </h2>

            <p>
                Semua pengajuan claim tetap tersimpan di sini,
                termasuk claim yang sudah disetujui atau ditolak.
            </p>

        </div>


        <?php if (count($riwayat_claim) > 0): ?>

            <div class="item-grid">

                <?php foreach ($riwayat_claim as $claim): ?>

                    <div class="item-card">

                        <!-- FOTO BARANG -->

                        <?php if (!empty($claim["foto"])): ?>

                            <img
                                src="../uploads/items/<?= htmlspecialchars($claim["foto"]) ?>"
                                alt="<?= htmlspecialchars($claim["nama_barang"]) ?>"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                Tidak ada foto
                            </div>

                        <?php endif; ?>


                        <div class="item-card-content">

                            <!-- TIPE BARANG -->

                            <span class="badge">

                                <?=
                                    $claim["tipe"] === "hilang"
                                    ? "Barang Hilang"
                                    : "Barang Ditemukan"
                                ?>

                            </span>


                            <!-- NAMA BARANG -->

                            <h3>
                                <?= htmlspecialchars($claim["nama_barang"]) ?>
                            </h3>


                            <!-- STATUS CLAIM -->

                            <p>

                                <strong>
                                    Status Claim:
                                </strong>


                                <?php if ($claim["status"] === "menunggu"): ?>

                                    <span class="badge status-menunggu">
                                        Menunggu
                                    </span>

                                <?php elseif ($claim["status"] === "disetujui"): ?>

                                    <span class="badge status-disetujui">
                                        Disetujui
                                    </span>

                                <?php elseif ($claim["status"] === "ditolak"): ?>

                                    <span class="badge status-ditolak">
                                        Ditolak
                                    </span>

                                <?php endif; ?>

                            </p>


                            <!-- STATUS BARANG -->

                            <p>

                                <strong>
                                    Status Barang:
                                </strong>


                                <?php if ($claim["status_barang"] === "selesai"): ?>

                                    <span class="badge status-disetujui">
                                        Barang Sudah Kembali
                                    </span>

                                <?php elseif ($claim["status_barang"] === "disetujui"): ?>

                                    <span class="badge status-disetujui">
                                        Barang Aktif
                                    </span>

                                <?php elseif ($claim["status_barang"] === "menunggu"): ?>

                                    <span class="badge status-menunggu">
                                        Menunggu
                                    </span>

                                <?php elseif ($claim["status_barang"] === "ditolak"): ?>

                                    <span class="badge status-ditolak">
                                        Ditolak
                                    </span>

                                <?php endif; ?>

                            </p>


                            <!-- TANGGAL CLAIM -->

                            <p>

                                <strong>
                                    Tanggal Claim:
                                </strong>

                                <?= htmlspecialchars($claim["tanggal"]) ?>

                            </p>


                            <!-- ALASAN -->

                            <p>

                                <strong>
                                    Alasan:
                                </strong>

                                <?= htmlspecialchars($claim["alasan"]) ?>

                            </p>


                            <!-- STATUS KHUSUS -->

                            <?php if ($claim["status"] === "disetujui"): ?>

                                <div class="alert alert-success">

                                    <strong>
                                        Claim Disetujui
                                    </strong>

                                    <br>

                                    Barang Anda telah disetujui
                                    untuk diklaim.

                                    <?php if ($claim["status_barang"] === "selesai"): ?>

                                        <br><br>

                                        <strong>
                                            Barang Sudah Kembali
                                        </strong>

                                    <?php endif; ?>

                                </div>

                            <?php elseif ($claim["status"] === "ditolak"): ?>

                                <div class="alert alert-danger">

                                    <strong>
                                        Claim Ditolak
                                    </strong>

                                    <br>

                                    Pengajuan claim Anda ditolak
                                    oleh admin.

                                </div>

                            <?php else: ?>

                                <div class="alert alert-warning">

                                    <strong>
                                        Claim Sedang Diproses
                                    </strong>

                                    <br>

                                    Tunggu pemeriksaan dari admin.

                                </div>

                            <?php endif; ?>


                            <br>


                            <!-- DETAIL -->

                            <a
                                href="detail.php?id=<?= (int) $claim["item_id"] ?>"
                                class="btn full"
                            >
                                Lihat Barang
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>
                    Belum Ada Claim
                </h3>

                <p>
                    Anda belum pernah mengajukan claim barang.
                </p>

                <a
                    href="cari.php"
                    class="btn"
                >
                    Cari Barang
                </a>

            </div>

        <?php endif; ?>

    </section>


    <!-- =================================================
         MENU CEPAT
    ================================================== -->

    <section class="form-card">

        <div class="page-header">

            <h2>
                Menu Cepat
            </h2>

            <p>
                Akses fitur utama Lost & Found.
            </p>

        </div>


        <div class="dashboard-grid">

            <a
                href="tambah-laporan.php"
                class="dashboard-card"
                style="text-decoration:none;"
            >

                <h3>
                    Tambah Laporan
                </h3>

                <p>
                    Laporkan barang hilang
                    atau ditemukan.
                </p>

            </a>


            <a
                href="cari.php"
                class="dashboard-card"
                style="text-decoration:none;"
            >

                <h3>
                    Cari Barang
                </h3>

                <p>
                    Cari barang yang hilang
                    atau ditemukan.
                </p>

            </a>


            <a
                href="laporan.php"
                class="dashboard-card"
                style="text-decoration:none;"
            >

                <h3>
                    Laporan Saya
                </h3>

                <p>
                    Lihat seluruh laporan
                    yang Anda buat.
                </p>

            </a>


            <a
                href="profil.php"
                class="dashboard-card"
                style="text-decoration:none;"
            >

                <h3>
                    Profil Saya
                </h3>

                <p>
                    Kelola foto profil
                    dan password.
                </p>

            </a>

        </div>

    </section>

</main>


<!-- =====================================================
     FOOTER
===================================================== -->

<footer class="footer">

    <p>
        &copy; <?= date("Y") ?> Lost & Found.
        Semua hak dilindungi.
    </p>

</footer>


</body>

</html>