<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_admin();

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| UPDATE STATUS KLAIM
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = isset($_POST["action"]) ? $_POST["action"] : "";
    $claim_id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;

    /*
    |--------------------------------------------------------------------------
    | UBAH STATUS
    |--------------------------------------------------------------------------
    */

    if ($action === "status") {

        $status = isset($_POST["status"])
            ? $_POST["status"]
            : "";

        $allowed_status = [
            "menunggu",
            "disetujui",
            "ditolak"
        ];

        if ($claim_id <= 0) {

            $error = "ID klaim tidak valid.";

        } elseif (!in_array($status, $allowed_status, true)) {

            $error = "Status klaim tidak valid.";

        } else {

            /*
            | Ambil item_id dari claims
            */

            $stmt = $conn->prepare("
                SELECT item_id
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
                    $item_id
                );

                if (!$stmt->fetch()) {

                    $error =
                        "Data klaim tidak ditemukan.";

                    $stmt->close();

                } else {

                    $stmt->close();


                    /*
                    |--------------------------------------------------------------------------
                    | Jika klaim DISETUJUI
                    |--------------------------------------------------------------------------
                    */

                    if ($status === "disetujui") {

                        $conn->begin_transaction();

                        try {

                            /*
                            | 1. Set klaim menjadi disetujui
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
                            | 2. Barang menjadi selesai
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
                            | 3. Tolak klaim lain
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
                            | Semua berhasil
                            */

                            $conn->commit();

                            $message =
                                "Klaim berhasil disetujui. Barang ditandai selesai dan klaim lain ditolak.";

                        } catch (Exception $e) {

                            $conn->rollback();

                            $error =
                                "Gagal memproses klaim: " .
                                $e->getMessage();
                        }


                    /*
                    |--------------------------------------------------------------------------
                    | Jika klaim DITOLAK
                    |--------------------------------------------------------------------------
                    */

                    } elseif ($status === "ditolak") {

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
                                    "Klaim berhasil ditolak.";

                            } else {

                                $error =
                                    "Klaim gagal ditolak: " .
                                    $stmt->error;
                            }

                            $stmt->close();
                        }


                    /*
                    |--------------------------------------------------------------------------
                    | KEMBALI KE MENUNGGU
                    |--------------------------------------------------------------------------
                    */

                    } elseif ($status === "menunggu") {

                        /*
                        | Cek status barang
                        */

                        $stmt = $conn->prepare("
                            SELECT status
                            FROM items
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
                                $item_id
                            );

                            $stmt->execute();

                            $stmt->bind_result(
                                $item_status
                            );

                            $stmt->fetch();

                            $stmt->close();


                            if (
                                $item_status === "selesai"
                            ) {

                                $error =
                                    "Klaim tidak dapat dikembalikan ke Menunggu karena barang sudah selesai.";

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

                                    if (
                                        $stmt->execute()
                                    ) {

                                        $message =
                                            "Status klaim dikembalikan menjadi menunggu.";

                                    } else {

                                        $error =
                                            "Gagal mengubah status klaim: " .
                                            $stmt->error;
                                    }

                                    $stmt->close();
                                }
                            }
                        }
                    }
                }
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | HAPUS KLAIM
    |--------------------------------------------------------------------------
    */

    if ($action === "hapus") {

        if ($claim_id <= 0) {

            $error =
                "ID klaim tidak valid.";

        } else {

            /*
            | Ambil nama file bukti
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

                $found =
                    $stmt->fetch();

                $stmt->close();


                if (!$found) {

                    $error =
                        "Klaim tidak ditemukan.";

                } else {

                    /*
                    | Hapus data klaim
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
                            | Hapus file bukti jika ada
                            */

                            if (
                                !empty($bukti)
                            ) {

                                $file_path =
                                    "../uploads/claims/" .
                                    $bukti;

                                if (
                                    file_exists(
                                        $file_path
                                    )
                                ) {

                                    unlink(
                                        $file_path
                                    );
                                }
                            }

                            $message =
                                "Klaim berhasil dihapus.";

                        } else {

                            $error =
                                "Klaim gagal dihapus: " .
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
| AMBIL DATA KLAIM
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
        items.status AS status_item

    FROM claims

    LEFT JOIN users
        ON claims.user_id = users.id

    LEFT JOIN items
        ON claims.item_id = items.id

    ORDER BY claims.tanggal DESC
";

$claims = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Kelola Klaim - Lost & Found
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
            Kelola Klaim
        </h1>

        <p>
            Periksa dan verifikasi klaim barang
            dari pengguna.
        </p>

    </div>


    <!-- PESAN BERHASIL -->

    <?php if ($message !== ""): ?>

        <div class="alert success">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>


    <!-- PESAN ERROR -->

    <?php if ($error !== ""): ?>

        <div class="alert error">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         TABEL KLAIM
    ====================================================== -->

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

                    <th>Status</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

            <?php if (
                $claims &&
                $claims->num_rows > 0
            ): ?>

                <?php $no = 1; ?>

                <?php while (
                    $claim =
                    $claims->fetch_assoc()
                ): ?>

                    <tr>

                        <!-- NO -->

                        <td>
                            <?= $no++ ?>
                        </td>


                        <!-- BARANG -->

                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $claim["nama_barang"]
                                    ?? "-"
                                ) ?>

                            </strong>

                            <br>


                            <?php if (
                                $claim["tipe_item"]
                                === "hilang"
                            ): ?>

                                <span class="badge">
                                    Hilang
                                </span>

                            <?php else: ?>

                                <span class="badge">
                                    Ditemukan
                                </span>

                            <?php endif; ?>


                            <br>

                            <small>

                                Status barang:

                                <?= htmlspecialchars(
                                    ucfirst(
                                        $claim["status_item"]
                                        ?? "-"
                                    )
                                ) ?>

                            </small>

                        </td>


                        <!-- PEMOHON -->

                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $claim["nama_user"]
                                    ?? "-"
                                ) ?>

                            </strong>

                            <br>

                            <small>

                                <?= htmlspecialchars(
                                    $claim["email_user"]
                                    ?? "-"
                                ) ?>

                            </small>

                        </td>


                        <!-- ALASAN -->

                        <td>

                            <div
                                style="
                                    max-width:250px;
                                    white-space:normal;
                                "
                            >

                                <?= nl2br(
                                    htmlspecialchars(
                                        $claim["alasan"]
                                        ?? "-"
                                    )
                                ) ?>

                            </div>

                        </td>


                        <!-- BUKTI -->

                        <td>

                            <?php if (
                                !empty(
                                    $claim["bukti"]
                                )
                            ): ?>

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
                                $claim["lokasi"]
                                ?? "-"
                            ) ?>

                        </td>


                        <!-- TANGGAL -->

                        <td>

                            <?= htmlspecialchars(
                                $claim["tanggal"]
                            ) ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <span
                                class="badge status-<?= htmlspecialchars(
                                    $claim["status"]
                                ) ?>"
                            >

                                <?= htmlspecialchars(
                                    ucfirst(
                                        $claim["status"]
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
                                    value="<?= (int) $claim["id"] ?>"
                                >


                                <select
                                    name="status"
                                    style="
                                        min-width:140px;
                                        margin-bottom:6px;
                                    "
                                >

                                    <option
                                        value="menunggu"
                                        <?= $claim["status"] === "menunggu"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Menunggu
                                    </option>


                                    <option
                                        value="disetujui"
                                        <?= $claim["status"] === "disetujui"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Disetujui
                                    </option>


                                    <option
                                        value="ditolak"
                                        <?= $claim["status"] === "ditolak"
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Ditolak
                                    </option>

                                </select>


                                <button
                                    type="submit"
                                    class="btn small"
                                >

                                    Simpan

                                </button>

                            </form>


                            <!-- FORM HAPUS -->

                            <form
                                method="POST"
                                onsubmit="
                                    return confirm(
                                        'Yakin ingin menghapus klaim ini?'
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
                        colspan="9"
                        style="
                            text-align:center;
                            padding:40px;
                        "
                    >

                        Belum ada klaim barang.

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