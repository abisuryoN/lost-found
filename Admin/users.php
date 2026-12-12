<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_admin();

$message = "";
$error = "";


/*
|--------------------------------------------------------------------------
| Tambah User
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | Tambah User
    |--------------------------------------------------------------------------
    */

    if ($action === "tambah") {

        $nama = trim($_POST["nama"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "user";


        if (
            $nama === "" ||
            $email === "" ||
            $password === ""
        ) {

            $error = "Semua data wajib diisi.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Format email tidak valid.";

        } elseif (!in_array($role, ["user", "admin"])) {

            $error = "Role tidak valid.";

        } else {

            $check = $conn->prepare("
                SELECT id
                FROM users
                WHERE email = ?
            ");

            $check->bind_param("s", $email);

            $check->execute();

            $result = $check->get_result();


            if ($result->num_rows > 0) {

                $error = "Email sudah digunakan.";

            } else {

                $hashed_password =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                $stmt = $conn->prepare("
                    INSERT INTO users
                    (
                        nama,
                        email,
                        password,
                        role
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "ssss",
                    $nama,
                    $email,
                    $hashed_password,
                    $role
                );


                if ($stmt->execute()) {

                    $message =
                        "User berhasil ditambahkan.";

                } else {

                    $error =
                        "User gagal ditambahkan.";

                }

                $stmt->close();
            }

            $check->close();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Hapus User
    |--------------------------------------------------------------------------
    */

    if ($action === "hapus") {

        $id = intval($_POST["id"] ?? 0);

        $current_user_id =
            $_SESSION["user"]["id"] ?? 0;


        if ($id <= 0) {

            $error = "ID user tidak valid.";

        } elseif ($id == $current_user_id) {

            $error =
                "Anda tidak dapat menghapus akun admin yang sedang digunakan.";

        } else {

            $stmt = $conn->prepare("
                DELETE FROM users
                WHERE id = ?
            ");

            $stmt->bind_param("i", $id);


            if ($stmt->execute()) {

                $message =
                    "User berhasil dihapus.";

            } else {

                $error =
                    "User gagal dihapus.";

            }

            $stmt->close();
        }
    }
}


/*
|--------------------------------------------------------------------------
| Ambil Data Users
|--------------------------------------------------------------------------
*/

$users = $conn->query("
    SELECT
        id,
        nama,
        email,
        role,
        created_at
    FROM users
    ORDER BY id DESC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Kelola Users - Lost & Found</title>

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
            Kelola Users
        </h1>

        <p>
            Tambahkan dan kelola pengguna sistem.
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


    <!-- FORM TAMBAH USER -->

    <div class="form-card">

        <h2>
            Tambah User
        </h2>


        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="tambah">


            <label>
                Nama
            </label>

            <input type="text"
                   name="nama"
                   placeholder="Masukkan nama"
                   required>


            <label>
                Email
            </label>

            <input type="email"
                   name="email"
                   placeholder="Masukkan email"
                   required>


            <label>
                Password
            </label>

            <input type="password"
                   name="password"
                   placeholder="Masukkan password"
                   required>


            <label>
                Role
            </label>

            <select name="role"
                    required>

                <option value="user">
                    User
                </option>

                <option value="admin">
                    Admin
                </option>

            </select>


            <br><br>

            <button type="submit"
                    class="btn">

                Tambah User

            </button>

        </form>

    </div>


    <br>


    <!-- DATA USERS -->

    <div class="page-header">

        <h2>
            Daftar Users
        </h2>

    </div>


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No</th>

                    <th>Nama</th>

                    <th>Email</th>

                    <th>Role</th>

                    <th>Dibuat</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

            <?php if ($users && $users->num_rows > 0): ?>

                <?php $no = 1; ?>

                <?php while ($user = $users->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?= $no++ ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($user["nama"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($user["email"]) ?>
                        </td>

                        <td>

                            <?php if ($user["role"] === "admin"): ?>

                                <span class="badge">
                                    Admin
                                </span>

                            <?php else: ?>

                                <span class="badge">
                                    User
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?= htmlspecialchars($user["created_at"]) ?>
                        </td>

                        <td>

                            <?php if (
                                $user["id"] !=
                                ($_SESSION["user"]["id"] ?? 0)
                            ): ?>

                                <form method="POST"
                                      style="display:inline;"
                                      onsubmit="return confirm('Yakin ingin menghapus user ini?');">

                                    <input type="hidden"
                                           name="action"
                                           value="hapus">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= $user["id"] ?>">

                                    <button type="submit"
                                            class="btn danger small">

                                        Hapus

                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="muted">
                                    Akun aktif
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td colspan="6"
                        style="text-align:center;">

                        Belum ada user.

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