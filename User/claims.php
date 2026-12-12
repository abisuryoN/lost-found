<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_admin();

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| PROSES AKSI ADMIN
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = isset($_POST["action"])
        ? $_POST["action"]
        : "";

    $claim_id = isset($_POST["claim_id"])
        ? (int) $_POST["claim_id"]
        : 0;


    /*
    |--------------------------------------------------------------------------
    | SETUJUI CLAIM
    |--------------------------------------------------------------------------
    */

    if ($action === "setujui") {

        if ($claim_id <= 0) {

            $error = "ID claim tidak valid.";

        } else {

            /*
            | Ambil item_id dan status claim
            */

            $stmt = $conn->prepare("
                SELECT item_id, status
                FROM claims
                WHERE id = ?
                LIMIT 1
            ");

            if (!$stmt) {

                $error =
                    "Database error: " .
                    $conn->error;

            } else {

                $stmt->bind_param(
                    "i",
                    $claim_id
                );

                $stmt->execute();

                $stmt->bind_result(
                    $item_id,
                    $claim_status
                );

                if (!$stmt->fetch()) {

                    $error =
                        "Data claim tidak ditemukan.";

                    $stmt->close();

                } else {

                    $stmt->close();


                    /*
                    |----------------------------------------------------------
                    | Jangan proses ulang claim yang sudah disetujui
                    |----------------------------------------------------------
                    */

                    if ($claim_status === "disetujui") {

                        $error =
                            "Claim ini sudah disetujui.";

                    } else {

                        $conn->begin_transaction();

                        try {

                            /*
                            |--------------------------------------------------
                            | Set claim menjadi disetujui
                            |--------------------------------------------------
                            */

                            $stmt = $conn->prepare("
                                UPDATE claims
                                SET status = 'disetujui'
                                WHERE id = ?
                            ");

                            if (!$stmt) {
                                throw new Exception(
                                    $conn->error
                                );
                            }

                            $stmt->bind_param(
                                "i",
                                $claim_id
                            );

                            if (!$stmt->execute()) {
                                throw new Exception(
                                    $stmt->error
                                );
                            }

                            $stmt->close();


                            /*
                            |--------------------------------------------------
                            | Barang menjadi selesai
                            |--------------------------------------------------
                            */

                            $stmt = $conn->prepare("
                                UPDATE items
                                SET status = 'selesai'
                                WHERE id = ?
                            ");

                            if (!$stmt) {
                                throw new Exception(
                                    $conn->error
                                );
                            }

                            $stmt->bind_param(
                                "i",
                                $item_id
                            );

                            if (!$stmt->execute()) {
                                throw new Exception(
                                    $stmt->error
                                );
                            }

                            $stmt->close();


                            /*
                            |--------------------------------------------------
                            | Claim lain untuk barang yang sama ditolak
                            |--------------------------------------------------
                            */

                            $stmt = $conn->prepare("
                                UPDATE claims
                                SET status = 'ditolak'
                                WHERE item_id = ?
                                AND id != ?
                                AND status = 'menunggu'
                            ");

                            if (!$stmt) {
                                throw new Exception(
                                    $conn->error
                                );
                            }

                            $stmt->bind_param(
                                "ii",
                                $item_id,
                                $claim_id
                            );

                            if (!$stmt->execute()) {
                                throw new Exception(
                                    $stmt->error
                                );
                            }

                            $stmt->close();


                            /*
                            |--------------------------------------------------
                            | Simpan transaksi
                            |--------------------------------------------------
                            */

                            $conn->commit();

                            $message =
                                "Claim berhasil disetujui. Data claim tetap tersimpan di halaman admin dan barang ditandai selesai.";

                        } catch (Exception $e) {

                            $conn->rollback();

                            $error =
                                "Gagal menyetujui claim: " .
                                $e->getMessage();
                        }
                    }
                }
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | TOLAK CLAIM
    |--------------------------------------------------------------------------
    */

    if ($action === "tolak") {

        if ($claim_id <= 0) {

            $error = "ID claim tidak valid.";

        } else {

            $stmt = $conn->prepare("
                UPDATE claims
                SET status = 'ditolak'
                WHERE id = ?
            ");

            if (!$stmt) {

                $error =
                    "Database error: " .
                    $conn->error;

            } else {

                $stmt->bind_param(
                    "i",
                    $claim_id
                );

                if ($stmt->execute()) {

                    $message =
                        "Claim berhasil ditolak.";

                } else {

                    $error =
                        "Claim gagal ditolak: " .
                        $stmt->error;
                }

                $stmt->close();
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | KEMBALIKAN KE MENUNGGU
    |--------------------------------------------------------------------------
    */

    if ($action === "menunggu") {

        if ($claim_id <= 0) {

            $error = "ID claim tidak valid.";

        } else {

            /*
            | Cek barang terlebih dahulu
            */

            $stmt = $conn->prepare("
                SELECT items.status
                FROM claims
                INNER JOIN items
                    ON claims.item_id = items.id
                WHERE claims.id = ?
                LIMIT 1
            ");

            if (!$stmt) {

                $error =
                    "Database error: " .
                    $conn->error;

            } else {

                $stmt->bind_param(
                    "i",
                    $claim_id
                );

                $stmt->execute();

                $stmt->bind_result(
                    $item_status
                );

                if (!$stmt->fetch()) {

                    $error =
                        "Claim tidak ditemukan.";

                    $stmt->close();

                } else {

                    $stmt->close();

                    if ($item_status === "selesai") {

                        $error =
                            "Claim tidak dapat dikembalikan ke Menunggu karena barang sudah selesai.";

                    } else {

                        $stmt = $conn->prepare("
                            UPDATE claims
                            SET status = 'menunggu'
                            WHERE id = ?
                        ");

                        if (!$stmt) {

                            $error =
                                "Database error: " .
                                $conn->error;

                        } else {

                            $stmt->bind_param(
                                "i",
                                $claim_id
                            );

                            if ($stmt->execute()) {

                                $message =
                                    "Claim dikembalikan menjadi Menunggu.";

                            } else {

                                $error =
                                    "Gagal mengubah status claim: " .
                                    $stmt->error;
                            }

                            $stmt->close();
                        }
                    }
                }
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | HAPUS CLAIM
    |--------------------------------------------------------------------------
    */

    if ($action === "hapus") {

        if ($claim_id <= 0) {

            $error =
                "ID claim tidak valid.";

        } else {

            /*
            | Ambil nama bukti
            */

            $stmt = $conn->prepare("
                SELECT bukti
                FROM claims
                WHERE id = ?
                LIMIT 1
            ");

            if (!$stmt) {

                $error =
                    "Database error: " .
                    $conn->error;

            } else {

                $stmt->bind_param(
                    "i",
                    $claim_id
                );

                $stmt->execute();

                $stmt->bind_result(
                    $bukti
                );

                $found = $stmt->fetch();

                $stmt->close();


                if (!$found) {

                    $error =
                        "Claim tidak ditemukan.";

                } else {

                    /*
                    | Hapus data database
                    */

                    $stmt = $conn->prepare("
                        DELETE FROM claims
                        WHERE id = ?
                    ");

                    if (!$stmt) {

                        $error =
                            "Database error: " .
                            $conn->error;

                    } else {

                        $stmt->bind_param(
                            "i",
                            $claim_id
                        );

                        if ($stmt->execute()) {

                            /*
                            | Hapus file bukti
                            */

                            if (!empty($bukti)) {

                                $file_path =
                                    "../uploads/claims/" .
                                    $bukti;

                                if (
                                    file_exists($file_path)
                                ) {
                                    unlink($file_path);
                                }
                            }

                            $message =
                                "Claim berhasil dihapus.";

                        } else {

                            $error =
                                "Claim gagal dihapus: " .
                                $stmt->error;
                        }

                        $stmt->close();
                    }
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| AMBIL SEMUA CLAIM
|--------------------------------------------------------------------------
|
| PENTING:
| Tidak ada WHERE status.
| Jadi claim menunggu, disetujui, dan ditolak
| semuanya tetap tampil.
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        claims.id,
        claims.item_id,
        claims.user_id,
        claims.alasan,
        claims.bukti,
        claims.status,
        claims.tanggal,

        users.nama AS nama_user,
        users.email AS email_user,

        items.nama_barang,
        items.tipe AS tipe_item,
        items.lokasi,
        items.tanggal AS tanggal_item,
        items.foto AS foto_item,
        items.status AS status_item,

        categories.nama_kategori

    FROM claims

    LEFT JOIN users
        ON claims.user_id = users.id

    LEFT JOIN items
        ON claims.item_id = items.id

    LEFT JOIN categories
        ON items.kategori_id = categories.id

    ORDER BY claims.tanggal DESC
";

$claims = $conn->query($sql);

if (!$claims) {

    die(
        "Gagal mengambil data claim: " .
        $conn->error
    );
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

    <title>Kelola Claim - Lost & Found</title>

    <link
        rel="stylesheet"
        href="../Asset/css/style.css"
    >

    <style>

        .claim-info {
            max-width: 250px;
            white-space: normal;
            line-height: 1.5;
        }

        .claim-item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
        }

        .claim-no-image {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            background: #f1f5f9;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 11px;
            color: #64748b;
            text-align: center;
        }

        .claim-actions {
            min-width: 150px;
        }

        .claim-actions form {
            margin-bottom: 6px;
        }

        .claim-actions .btn {
            width: 100%;
        }

        .status-disetujui {
            background: #dcfce7;
            color: #166534;
        }

        .status-menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .status-ditolak {
            background: #fee2e2;
            color: #991b1b;
        }

    </style>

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

        <a href="items.php">
            Laporan
        </a>

        <a href="claims.php">
            Claim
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


<main class="container">


    <div class="page-header">

        <h1>
            Kelola Claim
        </h1>

        <p>
            Periksa dan kelola semua pengajuan claim pengguna.
        </p>

    </div>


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


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No</th>

                    <th>Barang</th>

                    <th>Pemohon</th>

                    <th>Alasan</th>

                    <th>Bukti</th>

                    <th>Lokasi</th>

                    <th>Tanggal</th>

                    <th>Status Claim</th>

                    <th>Status Barang</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>


            <?php if ($claims->num_rows > 0): ?>

                <?php $no = 1; ?>


                <?php while ($claim = $claims->fetch_assoc()): ?>

                    <tr>


                        <!-- NO -->

                        <td>
                            <?= $no++ ?>
                        </td>


                        <!-- BARANG -->

                        <td>

                            <?php if (!empty($claim["foto_item"])): ?>

                                <img
                                    src="../uploads/items/<?= htmlspecialchars($claim["foto_item"]) ?>"
                                    alt="Foto Barang"
                                    class="claim-item-image"
                                >

                            <?php else: ?>

                                <div class="claim-no-image">
                                    Tidak ada foto
                                </div>

                            <?php endif; ?>

                            <br>

                            <strong>
                                <?= htmlspecialchars(
                                    $claim["nama_barang"] ?? "-"
                                ) ?>
                            </strong>

                            <br>

                            <span class="badge">

                                <?= $claim["tipe_item"] === "hilang"
                                    ? "Hilang"
                                    : "Ditemukan"
                                ?>

                            </span>

                            <br>

                            <small>
                                <?= htmlspecialchars(
                                    $claim["nama_kategori"] ?? "-"
                                ) ?>
                            </small>

                        </td>


                        <!-- PEMOHON -->

                        <td>

                            <strong>
                                <?= htmlspecialchars(
                                    $claim["nama_user"] ?? "-"
                                ) ?>
                            </strong>

                            <br>

                            <small>
                                <?= htmlspecialchars(
                                    $claim["email_user"] ?? "-"
                                ) ?>
                            </small>

                        </td>


                        <!-- ALASAN -->

                        <td>

                            <div class="claim-info">

                                <?= nl2br(
                                    htmlspecialchars(
                                        $claim["alasan"] ?? "-"
                                    )
                                ) ?>

                            </div>

                        </td>


                        <!-- BUKTI -->

                        <td>

                            <?php if (!empty($claim["bukti"])): ?>

                                <a
                                    href="../uploads/claims/<?= htmlspecialchars($claim["bukti"]) ?>"
                                    target="_blank"
                                    class="btn small"
                                >
                                    Lihat Bukti
                                </a>

                            <?php else: ?>

                                <span class="muted">
                                    Tidak ada bukti
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- LOKASI -->

                        <td>

                            <?= htmlspecialchars(
                                $claim["lokasi"] ?? "-"
                            ) ?>

                        </td>


                        <!-- TANGGAL -->

                        <td>

                            <?= htmlspecialchars(
                                $claim["tanggal"]
                            ) ?>

                        </td>


                        <!-- STATUS CLAIM -->

                        <td>

                            <?php

                            $status_class =
                                "status-" .
                                $claim["status"];

                            ?>

                            <span
                                class="badge <?= htmlspecialchars($status_class) ?>"
                            >

                                <?php

                                if (
                                    $claim["status"] ===
                                    "menunggu"
                                ) {

                                    echo "Menunggu";

                                } elseif (
                                    $claim["status"] ===
                                    "disetujui"
                                ) {

                                    echo "Disetujui";

                                } else {

                                    echo "Ditolak";
                                }

                                ?>

                            </span>

                        </td>


                        <!-- STATUS BARANG -->

                        <td>

                            <?php

                            $status_barang =
                                $claim["status_item"] ??
                                "-";

                            ?>

                            <?php if (
                                $status_barang ===
                                "selesai"
                            ): ?>

                                <span class="badge status-disetujui">
                                    Selesai
                                </span>

                            <?php elseif (
                                $status_barang ===
                                "disetujui"
                            ): ?>

                                <span class="badge status-menunggu">
                                    Disetujui
                                </span>

                            <?php else: ?>

                                <span class="badge">
                                    <?= htmlspecialchars(
                                        ucfirst(
                                            $status_barang
                                        )
                                    ) ?>
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- AKSI -->

                        <td class="claim-actions">


                            <?php if (
                                $claim["status"] ===
                                "menunggu"
                            ): ?>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menyetujui claim ini?');"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="setujui"
                                    >

                                    <input
                                        type="hidden"
                                        name="claim_id"
                                        value="<?= (int) $claim["id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn small"
                                    >
                                        Setujui
                                    </button>

                                </form>


                                <form
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menolak claim ini?');"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="tolak"
                                    >

                                    <input
                                        type="hidden"
                                        name="claim_id"
                                        value="<?= (int) $claim["id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn danger small"
                                    >
                                        Tolak
                                    </button>

                                </form>

                            <?php elseif (
                                $claim["status"] ===
                                "disetujui"
                            ): ?>

                                <span class="muted">
                                    Claim selesai
                                </span>

                            <?php else: ?>

                                <form
                                    method="POST"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="menunggu"
                                    >

                                    <input
                                        type="hidden"
                                        name="claim_id"
                                        value="<?= (int) $claim["id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn small"
                                    >
                                        Kembalikan
                                    </button>

                                </form>

                            <?php endif; ?>


                            <form
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus claim ini secara permanen?');"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="hapus"
                                >

                                <input
                                    type="hidden"
                                    name="claim_id"
                                    value="<?= (int) $claim["id"] ?>"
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
                        style="text-align:center;padding:40px;"
                    >
                        Belum ada claim barang.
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