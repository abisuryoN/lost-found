<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_admin();

$message = "";
$error = "";


/*
|--------------------------------------------------------------------------
| Proses Tambah / Hapus Kategori
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | Tambah Kategori
    |--------------------------------------------------------------------------
    */

    if ($action === "tambah") {

        $nama_kategori =
            trim($_POST["nama_kategori"] ?? "");


        if ($nama_kategori === "") {

            $error =
                "Nama kategori wajib diisi.";

        } else {

            /*
            | Cek apakah kategori sudah ada
            */

            $check = $conn->prepare("
                SELECT id
                FROM categories
                WHERE nama_kategori = ?
            ");

            $check->bind_param(
                "s",
                $nama_kategori
            );

            $check->execute();

            $result =
                $check->get_result();


            if ($result->num_rows > 0) {

                $error =
                    "Kategori tersebut sudah ada.";

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO categories
                    (nama_kategori)
                    VALUES (?)
                ");

                $stmt->bind_param(
                    "s",
                    $nama_kategori
                );


                if ($stmt->execute()) {

                    $message =
                        "Kategori berhasil ditambahkan.";

                } else {

                    $error =
                        "Kategori gagal ditambahkan.";

                }

                $stmt->close();
            }

            $check->close();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Hapus Kategori
    |--------------------------------------------------------------------------
    */

    if ($action === "hapus") {

        $id =
            intval($_POST["id"] ?? 0);


        if ($id <= 0) {

            $error =
                "ID kategori tidak valid.";

        } else {

            $stmt = $conn->prepare("
                DELETE FROM categories
                WHERE id = ?
            ");

            $stmt->bind_param(
                "i",
                $id
            );


            if ($stmt->execute()) {

                $message =
                    "Kategori berhasil dihapus.";

            } else {

                $error =
                    "Kategori gagal dihapus.";

            }

            $stmt->close();
        }
    }
}


/*
|--------------------------------------------------------------------------
| Ambil Data Kategori
|--------------------------------------------------------------------------
*/

$categories = $conn->query("
    SELECT
        categories.id,
        categories.nama_kategori,
        COUNT(items.id) AS jumlah_barang
    FROM categories
    LEFT JOIN items
        ON categories.id = items.kategori_id
    GROUP BY
        categories.id,
        categories.nama_kategori
    ORDER BY categories.id DESC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Kelola Kategori - Lost & Found</title>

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


<main class="container">


    <div class="page-header">

        <h1>
            Kelola Kategori
        </h1>

        <p>
            Tambahkan atau hapus kategori barang.
        </p>

    </div>


    <!-- PESAN -->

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


    <!-- FORM TAMBAH -->

    <div class="form-card">

        <h2>
            Tambah Kategori
        </h2>


        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="tambah">


            <label>
                Nama Kategori
            </label>

            <input type="text"
                   name="nama_kategori"
                   placeholder="Contoh: Handphone"
                   required>


            <br><br>

            <button type="submit"
                    class="btn">

                Tambah Kategori

            </button>

        </form>

    </div>


    <br>


    <!-- DAFTAR KATEGORI -->

    <div class="page-header">

        <h2>
            Daftar Kategori
        </h2>

    </div>


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No</th>

                    <th>Nama Kategori</th>

                    <th>Jumlah Barang</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

            <?php if (
                $categories &&
                $categories->num_rows > 0
            ): ?>

                <?php $no = 1; ?>

                <?php while (
                    $category =
                    $categories->fetch_assoc()
                ): ?>

                    <tr>

                        <td>
                            <?= $no++ ?>
                        </td>

                        <td>

                            <?= htmlspecialchars(
                                $category["nama_kategori"]
                            ) ?>

                        </td>

                        <td>

                            <?= $category["jumlah_barang"] ?>

                            barang

                        </td>

                        <td>

                            <form method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">

                                <input type="hidden"
                                       name="action"
                                       value="hapus">

                                <input type="hidden"
                                       name="id"
                                       value="<?= $category["id"] ?>">

                                <button type="submit"
                                        class="btn danger small">

                                    Hapus

                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td colspan="4"
                        style="text-align:center;">

                        Belum ada kategori.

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