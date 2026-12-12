<?php

require_once "../Config/database.php";
require_once "../Config/authentic.php";

require_login();

$user_id = (int) $_SESSION["user"]["id"];

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| AMBIL DATA USER
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        id,
        nama,
        email,
        password,
        role,
        foto_profil,
        created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Query user gagal: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$stmt->bind_result(
    $id,
    $nama,
    $email,
    $password_hash,
    $role,
    $foto_profil,
    $created_at
);

if (!$stmt->fetch()) {
    $stmt->close();
    die("Data pengguna tidak ditemukan.");
}

$stmt->close();


/*
|--------------------------------------------------------------------------
| PROSES FORM
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = isset($_POST["action"])
        ? $_POST["action"]
        : "";


    /*
    |--------------------------------------------------------------------------
    | CHANGE PHOTO PROFILE
    |--------------------------------------------------------------------------
    */

    if ($action === "change_photo") {

        if (
            !isset($_FILES["foto_profil"]) ||
            $_FILES["foto_profil"]["error"] === UPLOAD_ERR_NO_FILE
        ) {

            $error = "Silakan pilih foto terlebih dahulu.";

        } elseif ($_FILES["foto_profil"]["error"] !== UPLOAD_ERR_OK) {

            $error = "Foto gagal diunggah.";

        } elseif ($_FILES["foto_profil"]["size"] > 2 * 1024 * 1024) {

            $error = "Ukuran foto maksimal 2 MB.";

        } else {

            $tmp_name = $_FILES["foto_profil"]["tmp_name"];

            /*
            |--------------------------------------------------------------
            | Periksa apakah file benar-benar gambar
            |--------------------------------------------------------------
            */

            $image_info = @getimagesize($tmp_name);

            if ($image_info === false) {

                $error = "File yang dipilih bukan gambar yang valid.";

            } else {

                $allowed_mime = [
                    "image/jpeg",
                    "image/png",
                    "image/webp"
                ];

                $mime_type = $image_info["mime"];

                if (!in_array($mime_type, $allowed_mime, true)) {

                    $error = "Format foto harus JPG, PNG, atau WEBP.";

                } else {

                    /*
                    |----------------------------------------------------------
                    | Buat folder profiles jika belum ada
                    |----------------------------------------------------------
                    */

                    $upload_dir = "../uploads/profiles/";

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }


                    /*
                    |----------------------------------------------------------
                    | Tentukan ekstensi
                    |----------------------------------------------------------
                    */

                    if ($mime_type === "image/jpeg") {

                        $extension = "jpg";

                    } elseif ($mime_type === "image/png") {

                        $extension = "png";

                    } else {

                        $extension = "webp";
                    }


                    /*
                    |----------------------------------------------------------
                    | Nama file baru
                    |----------------------------------------------------------
                    */

                    $new_photo_name =
                        "profile_" .
                        $user_id . "_" .
                        date("YmdHis") . "_" .
                        uniqid() .
                        "." .
                        $extension;


                    $target_file =
                        $upload_dir .
                        $new_photo_name;


                    /*
                    |----------------------------------------------------------
                    | Pindahkan file
                    |----------------------------------------------------------
                    */

                    if (move_uploaded_file($tmp_name, $target_file)) {

                        /*
                        |------------------------------------------------------
                        | Update database
                        |------------------------------------------------------
                        */

                        $stmt = $conn->prepare("
                            UPDATE users
                            SET foto_profil = ?
                            WHERE id = ?
                        ");

                        if (!$stmt) {

                            $error =
                                "Gagal menyiapkan update: " .
                                $conn->error;

                            if (file_exists($target_file)) {
                                unlink($target_file);
                            }

                        } else {

                            $stmt->bind_param(
                                "si",
                                $new_photo_name,
                                $user_id
                            );

                            if ($stmt->execute()) {

                                /*
                                |--------------------------------------------------
                                | Hapus foto lama
                                |--------------------------------------------------
                                */

                                if (!empty($foto_profil)) {

                                    $old_photo =
                                        $upload_dir .
                                        $foto_profil;

                                    if (
                                        file_exists($old_photo) &&
                                        is_file($old_photo)
                                    ) {
                                        unlink($old_photo);
                                    }
                                }


                                /*
                                |--------------------------------------------------
                                | Update variable
                                |--------------------------------------------------
                                */

                                $foto_profil =
                                    $new_photo_name;


                                /*
                                |--------------------------------------------------
                                | Update session
                                |--------------------------------------------------
                                */

                                $_SESSION["user"]["foto_profil"] =
                                    $new_photo_name;


                                $message =
                                    "Foto profil berhasil diperbarui.";

                            } else {

                                $error =
                                    "Foto profil gagal disimpan: " .
                                    $stmt->error;

                                if (file_exists($target_file)) {
                                    unlink($target_file);
                                }
                            }

                            $stmt->close();
                        }

                    } else {

                        $error =
                            "Foto gagal dipindahkan ke folder uploads.";
                    }
                }
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CHANGE PASSWORD
    |--------------------------------------------------------------------------
    */

    if ($action === "change_password") {

        $password_lama =
            isset($_POST["password_lama"])
                ? $_POST["password_lama"]
                : "";

        $password_baru =
            isset($_POST["password_baru"])
                ? $_POST["password_baru"]
                : "";

        $konfirmasi_password =
            isset($_POST["konfirmasi_password"])
                ? $_POST["konfirmasi_password"]
                : "";


        /*
        |--------------------------------------------------------------
        | Validasi
        |--------------------------------------------------------------
        */

        if ($password_lama === "") {

            $error = "Password lama wajib diisi.";

        } elseif ($password_baru === "") {

            $error = "Password baru wajib diisi.";

        } elseif (strlen($password_baru) < 6) {

            $error =
                "Password baru minimal 6 karakter.";

        } elseif ($konfirmasi_password === "") {

            $error =
                "Konfirmasi password wajib diisi.";

        } elseif ($password_baru !== $konfirmasi_password) {

            $error =
                "Konfirmasi password tidak cocok.";

        } elseif ($password_lama === $password_baru) {

            $error =
                "Password baru harus berbeda dari password lama.";

        } elseif (!password_verify($password_lama, $password_hash)) {

            $error =
                "Password lama yang Anda masukkan salah.";

        } else {

            /*
            |----------------------------------------------------------
            | Hash password baru
            |----------------------------------------------------------
            */

            $new_password_hash =
                password_hash(
                    $password_baru,
                    PASSWORD_DEFAULT
                );


            /*
            |----------------------------------------------------------
            | Update password
            |----------------------------------------------------------
            */

            $stmt = $conn->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
            ");

            if (!$stmt) {

                $error =
                    "Gagal menyiapkan perubahan password: " .
                    $conn->error;

            } else {

                $stmt->bind_param(
                    "si",
                    $new_password_hash,
                    $user_id
                );

                if ($stmt->execute()) {

                    $message =
                        "Password berhasil diubah.";

                } else {

                    $error =
                        "Password gagal diubah: " .
                        $stmt->error;
                }

                $stmt->close();
            }
        }
    }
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

    <title>Profil - Lost & Found</title>

    <link
        rel="stylesheet"
        href="../Asset/css/style.css"
    >

    <style>

        .profile-wrapper {
            max-width: 900px;
            margin: 0 auto;
        }

        .profile-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.06);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-photo-box {
            margin-bottom: 15px;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid #dbeafe;
        }

        .profile-photo-empty {
            width: 150px;
            height: 150px;
            margin: 0 auto;
            border-radius: 50%;
            background: #eff6ff;
            border: 5px solid #dbeafe;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 55px;
            font-weight: 800;
            color: #2563eb;
        }

        .profile-name {
            font-size: 25px;
            font-weight: 800;
            color: #0f172a;
        }

        .profile-email {
            color: #64748b;
            margin-top: 3px;
        }

        .profile-info {
            background: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .profile-info p {
            margin-bottom: 8px;
            color: #475569;
        }

        .profile-info p:last-child {
            margin-bottom: 0;
        }

        .profile-section-title {
            margin-bottom: 5px;
            color: #0f172a;
            font-size: 22px;
        }

        .profile-section-description {
            color: #64748b;
            margin-bottom: 20px;
        }

        .password-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .password-grid .full {
            grid-column: 1 / -1;
        }

        .profile-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .photo-form {
            border-top: 1px solid #e2e8f0;
            padding-top: 25px;
        }

        @media (max-width: 700px) {

            .profile-card {
                padding: 20px;
            }

            .password-grid {
                grid-template-columns: 1fr;
            }

            .password-grid .full {
                grid-column: auto;
            }

            .profile-actions .btn {
                width: 100%;
            }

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

        <a href="../logout.php">
            Logout
        </a>

    </nav>

</header>


<main class="container">

    <div class="page-header">

        <h1>Profil Saya</h1>

        <p>
            Kelola informasi akun, foto profil, dan password.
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


    <div class="profile-wrapper">


        <!-- =====================================================
             DATA PROFIL
        ====================================================== -->

        <div class="profile-card">

            <div class="profile-header">

                <div class="profile-photo-box">

                    <?php if (!empty($foto_profil)): ?>

                        <img
                            src="../uploads/profiles/<?= htmlspecialchars($foto_profil) ?>"
                            alt="Foto Profil"
                            class="profile-photo"
                        >

                    <?php else: ?>

                        <div class="profile-photo-empty">

                            <?= htmlspecialchars(
                                strtoupper(
                                    substr($nama, 0, 1)
                                )
                            ) ?>

                        </div>

                    <?php endif; ?>

                </div>


                <div class="profile-name">

                    <?= htmlspecialchars($nama) ?>

                </div>


                <div class="profile-email">

                    <?= htmlspecialchars($email) ?>

                </div>

            </div>


            <div class="profile-info">

                <p>

                    <strong>ID Pengguna:</strong>

                    <?= $id ?>

                </p>

                <p>

                    <strong>Nama:</strong>

                    <?= htmlspecialchars($nama) ?>

                </p>

                <p>

                    <strong>Email:</strong>

                    <?= htmlspecialchars($email) ?>

                </p>

                <p>

                    <strong>Role:</strong>

                    <?= htmlspecialchars(
                        ucfirst($role)
                    ) ?>

                </p>

                <p>

                    <strong>Bergabung:</strong>

                    <?= htmlspecialchars($created_at) ?>

                </p>

            </div>


            <!-- =================================================
                 CHANGE PHOTO
            ================================================== -->

            <div class="photo-form">

                <h2 class="profile-section-title">
                    Foto Profil
                </h2>

                <p class="profile-section-description">
                    Pilih foto profil baru dari galeri komputer Anda.
                </p>


                <form
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="change_photo"
                    >


                    <label for="foto_profil">
                        Pilih Foto
                    </label>


                    <input
                        type="file"
                        name="foto_profil"
                        id="foto_profil"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >


                    <small>
                        JPG, PNG, atau WEBP. Maksimal 2 MB.
                    </small>


                    <div class="profile-actions">

                        <button
                            type="submit"
                            class="btn"
                        >
                            Change Photo Profile
                        </button>

                    </div>

                </form>

            </div>

        </div>


        <!-- =====================================================
             CHANGE PASSWORD
        ====================================================== -->

        <div class="profile-card">

            <h2 class="profile-section-title">
                Change Password
            </h2>

            <p class="profile-section-description">
                Gunakan password lama untuk membuat password baru.
            </p>


            <form method="POST">

                <input
                    type="hidden"
                    name="action"
                    value="change_password"
                >


                <div class="password-grid">


                    <div class="full">

                        <label for="password_lama">
                            Password Lama
                        </label>

                        <input
                            type="password"
                            name="password_lama"
                            id="password_lama"
                            placeholder="Masukkan password lama"
                            required
                        >

                    </div>


                    <div>

                        <label for="password_baru">
                            Password Baru
                        </label>

                        <input
                            type="password"
                            name="password_baru"
                            id="password_baru"
                            placeholder="Minimal 6 karakter"
                            minlength="6"
                            required
                        >

                    </div>


                    <div>

                        <label for="konfirmasi_password">
                            Konfirmasi Password Baru
                        </label>

                        <input
                            type="password"
                            name="konfirmasi_password"
                            id="konfirmasi_password"
                            placeholder="Ulangi password baru"
                            minlength="6"
                            required
                        >

                    </div>

                </div>


                <div class="profile-actions">

                    <button
                        type="submit"
                        class="btn"
                    >
                        Change Password
                    </button>

                    <a
                        href="dashboard.php"
                        class="btn secondary"
                    >
                        Kembali
                    </a>

                </div>

            </form>

        </div>

    </div>

</main>


<footer>

    <p>
        &copy; <?= date("Y") ?> Lost & Found
    </p>

</footer>


</body>

</html>