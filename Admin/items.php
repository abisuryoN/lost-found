<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_admin();

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| Proses Update Status
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";
    $id = intval($_POST["id"] ?? 0);

    /*
    |--------------------------------------------------------------------------
    | Update Status
    |--------------------------------------------------------------------------
    */

    if ($action === "status") {

        $status = $_POST["status"] ?? "";

        $allowed_status = [
            "menunggu",
            "disetujui",
            "ditolak",
            "selesai"
        ];

        if ($id <= 0) {

            $error = "ID laporan tidak valid.";

        } elseif (!in_array($status, $allowed_status)) {

            $error = "Status tidak valid.";

        } else {

            $stmt = $conn->prepare("
                UPDATE items
                SET status = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "si",
                $status,
                $id
            );

            if ($stmt->execute()) {

                $message = "Status laporan berhasil diperbarui.";

            } else {

                $error = "Status laporan gagal diperbarui.";
            }

            $stmt->close();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Hapus Laporan
    |--------------------------------------------------------------------------
    */

    if ($action === "hapus") {

        if ($id <= 0) {

            $error = "ID laporan tidak valid.";

        } else {

            /*
            | Ambil nama foto terlebih dahulu
            */

            $stmt = $conn->prepare("
                SELECT foto
                FROM items
                WHERE id = ?
            ");

            $stmt->bind_param(
                "i",
                $id
            );

            $stmt->execute();

            $result = $stmt->get_result();

            $item = $result->fetch_assoc();

            $stmt->close();


            if (!$item) {

                $error = "Laporan tidak ditemukan.";

            } else {

                /*
                | Hapus data laporan
                */

                $stmt = $conn->prepare("
                    DELETE FROM items
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "i",
                    $id
                );


                if ($stmt->execute()) {

                    /*
                    | Hapus file foto jika ada
                    */

                    if (
                        !empty($item["foto"])
                    ) {

                        $foto_path =
                            "../uploads/items/" .
                            $item["foto"];

                        if (
                            file_exists($foto_path)
                        ) {

                            unlink($foto_path);
                        }
                    }

                    $message =
                        "Laporan berhasil dihapus.";

                } else {

                    $error =
                        "Laporan gagal dihapus.";
                }

                $stmt->close();
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| Ambil Semua Laporan
|--------------------------------------------------------------------------
*/

$items = $conn->query("
    SELECT
        items.id,
        items.user_id,
        items.tipe,
        items.nama_barang,
        items.kategori_id,
        items.deskripsi,
        items.lokasi,
        items.tanggal,
        items.foto,
        items.status,
        items.created_at,

        users.nama AS nama_user,
        users.email AS email_user,

        categories.nama_kategori

    FROM items

    LEFT JOIN users
        ON items.user_id = users.id

    LEFT JOIN categories
        ON items.kategori_id = categories.id

    ORDER BY items.created_at DESC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Kelola Laporan - Lost & Found
    </title>

    <link rel="stylesheet"
          href="../Asset/css/style.css">

</head>


<body>


<!-- =========================================================
     NAVBAR
========================================================= -->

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


<!-- =========================================================
     CONTENT
========================================================= -->

<main class="container">


    <div class="page-header">

        <h1>
            Kelola Laporan Barang
        </h1>

        <p>
            Verifikasi dan kelola laporan barang hilang
            maupun barang ditemukan.
        </p>

    </div>


    <!-- =====================================================
         PESAN
    ====================================================== -->

    <?php if ($message !== ""): ?>

        <div class="alert success">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert error">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         TABEL LAPORAN
    ====================================================== -->

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No</th>

                    <th>Foto</th>

                    <th>Barang</th>

                    <th>Tipe</th>

                    <th>Kategori</th>

                    <th>Pelapor</th>

                    <th>Lokasi</th>

                    <th>Tanggal</th>

                    <th>Status</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>


            <?php if (
                $items &&
                $items->num_rows > 0
            ): ?>

                <?php $no = 1; ?>


                <?php while (
                    $item = $items->fetch_assoc()
                ): ?>


                    <tr>


                        <!-- NO -->

                        <td>
                            <?= $no++ ?>
                        </td>


                        <!-- FOTO -->

                        <td>

                            <?php if (
                                !empty($item["foto"])
                            ): ?>

                                <img
                                    src="../uploads/items/<?= htmlspecialchars($item["foto"]) ?>"
                                    alt="Foto barang"
                                    width="80"
                                    height="70"
                                    style="
                                        object-fit:cover;
                                        border-radius:10px;
                                    "
                                >

                            <?php else: ?>

                                <div
                                    style="
                                        width:80px;
                                        height:70px;
                                        background:#f1f5f9;
                                        border-radius:10px;
                                        display:flex;
                                        align-items:center;
                                        justify-content:center;
                                        color:#64748b;
                                        font-size:12px;
                                    "
                                >
                                    Tidak ada foto
                                </div>

                            <?php endif; ?>

                        </td>


                        <!-- BARANG -->

                        <td>

                            <strong>
                                <?= htmlspecialchars(
                                    $item["nama_barang"]
                                ) ?>
                            </strong>

                            <br>

                            <small>
                                <?= htmlspecialchars(
                                    mb_strimwidth(
                                        $item["deskripsi"],
                                        0,
                                        80,
                                        "..."
                                    )
                                ) ?>
                            </small>

                        </td>


                        <!-- TIPE -->

                        <td>

                            <?php if (
                                $item["tipe"] === "hilang"
                            ): ?>

                                <span class="badge">
                                    Hilang
                                </span>

                            <?php else: ?>

                                <span class="badge">
                                    Ditemukan
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- KATEGORI -->

                        <td>

                            <?= htmlspecialchars(
                                $item["nama_kategori"]
                                ?? "-"
                            ) ?>

                        </td>


                        <!-- USER -->

                        <td>

                            <strong>
                                <?= htmlspecialchars(
                                    $item["nama_user"]
                                    ?? "-"
                                ) ?>
                            </strong>

                            <br>

                            <small>
                                <?= htmlspecialchars(
                                    $item["email_user"]
                                    ?? "-"
                                ) ?>
                            </small>

                        </td>


                        <!-- LOKASI -->

                        <td>

                            <?= htmlspecialchars(
                                $item["lokasi"]
                            ) ?>

                        </td>


                        <!-- TANGGAL -->

                        <td>

                            <?= htmlspecialchars(
                                $item["tanggal"]
                            ) ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <span
                                class="badge status-<?= htmlspecialchars(
                                    $item["status"]
                                ) ?>"
                            >

                                <?= ucfirst(
                                    htmlspecialchars(
                                        $item["status"]
                                    )
                                ) ?>

                            </span>

                        </td>


                        <!-- AKSI -->

                        <td>


                            <!-- FORM STATUS -->

                            <form
                                method="POST"
                                style="
                                    margin-bottom:8px;
                                "
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="status"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $item["id"] ?>"
                                >


                                <select
                                    name="status"
                                    style="
                                        min-width:130px;
                                        margin-bottom:6px;
                                    "
                                >

                                    <option
                                        value="menunggu"
                                        <?= $item["status"] === "menunggu"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Menunggu
                                    </option>


                                    <option
                                        value="disetujui"
                                        <?= $item["status"] === "disetujui"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Disetujui
                                    </option>


                                    <option
                                        value="ditolak"
                                        <?= $item["status"] === "ditolak"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Ditolak
                                    </option>


                                    <option
                                        value="selesai"
                                        <?= $item["status"] === "selesai"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Selesai
                                    </option>

                                </select>


                                <button
                                    type="submit"
                                    class="btn small"
                                >
                                    Simpan
                                </button>

                            </form>


                            <!-- HAPUS -->

                            <form
                                method="POST"
                                onsubmit="
                                    return confirm(
                                        'Yakin ingin menghapus laporan ini?'
                                    );
                                "
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="hapus"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $item["id"] ?>"
                                >


                                <button
                                    type="submit"
                                    class="btn danger small"
                                >
                                    Hapus
                                </button>

                            </form>


                        </td>


                    </tr>


                <?php endwhile; ?>


            <?php else: ?>


                <tr>

                    <td
                        colspan="10"
                        style="
                            text-align:center;
                            padding:40px;
                        "
                    >

                        Belum ada laporan barang.

                    </td>

                </tr>


            <?php endif; ?>


            </tbody>

        </table>

    </div>


</main>


<!-- =========================================================
     FOOTER
========================================================= -->

<footer>

    <p>
        &copy; <?= date("Y") ?> Lost & Found
    </p>

</footer>


</body>

</html>