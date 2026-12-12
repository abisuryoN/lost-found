<?php

require_once "Config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = "";
$success = "";


/*
|--------------------------------------------------------------------------
| Jika sudah login
|--------------------------------------------------------------------------
*/

if (isset($_SESSION["user"])) {

    if ($_SESSION["user"]["role"] === "admin") {

        header("Location: admin/dashboard.php");
        exit;

    } else {

        header("Location: user/dashboard.php");
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| Pesan setelah registrasi
|--------------------------------------------------------------------------
*/

if (isset($_GET["registered"])) {

    $success =
        "Registrasi berhasil. Silakan login.";
}


/*
|--------------------------------------------------------------------------
| Proses Login
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email =
        trim($_POST["email"] ?? "");

    $password =
        $_POST["password"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | Validasi
    |--------------------------------------------------------------------------
    */

    if ($email === "" || $password === "") {

        $error =
            "Email dan password wajib diisi.";

    } elseif (!filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    )) {

        $error =
            "Format email tidak valid.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | Cari user
        |--------------------------------------------------------------------------
        */

        $stmt = $conn->prepare("
            SELECT
                id,
                nama,
                email,
                password,
                role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "s",
            $email
        );

        $stmt->execute();

        $result =
            $stmt->get_result();


        /*
        |--------------------------------------------------------------------------
        | Cek akun
        |--------------------------------------------------------------------------
        */

        if ($result->num_rows === 1) {

            $user =
                $result->fetch_assoc();


            /*
            |--------------------------------------------------------------------------
            | Cek password
            |--------------------------------------------------------------------------
            */

            if (
                password_verify(
                    $password,
                    $user["password"]
                )
            ) {

                /*
                |--------------------------------------------------------------------------
                | Buat session baru
                |--------------------------------------------------------------------------
                */

                session_regenerate_id(true);


                /*
                |--------------------------------------------------------------------------
                | Simpan data user ke session
                |--------------------------------------------------------------------------
                */

                $_SESSION["user"] = [

                    "id" =>
                        $user["id"],

                    "nama" =>
                        $user["nama"],

                    "email" =>
                        $user["email"],

                    "role" =>
                        $user["role"]

                ];


                /*
                |--------------------------------------------------------------------------
                | Redirect berdasarkan role
                |--------------------------------------------------------------------------
                */

                if ($user["role"] === "admin") {

                    header(
                        "Location: admin/dashboard.php"
                    );

                    exit;

                } else {

                    header(
                        "Location: user/dashboard.php"
                    );

                    exit;
                }

            } else {

                $error =
                    "Email atau password salah.";
            }

        } else {

            $error =
                "Email atau password salah.";
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Login - Lost & Found
    </title>

    <link rel="stylesheet"
          href="Asset/css/style.css">

</head>


<body class="center">


<div class="auth-card">

    <h2>
        Login
    </h2>

    <p>
        Masuk ke sistem Lost & Found
    </p>


    <!-- ERROR -->

    <?php if ($error !== ""): ?>

        <div class="alert error">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <!-- SUCCESS -->

    <?php if ($success !== ""): ?>

        <div class="alert success">

            <?= htmlspecialchars($success) ?>

        </div>

    <?php endif; ?>


    <!-- FORM -->

    <form method="POST"
          autocomplete="off">


        <label for="email">
            Email
        </label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="Masukkan email"
            required
            autocomplete="email"
        >


        <label for="password">
            Password
        </label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Masukkan password"
            required
            autocomplete="current-password"
        >


        <br>


        <button
            type="submit"
            class="btn full">

            Login

        </button>


    </form>


    <p>

        Belum punya akun?

        <a href="register.php">
            Daftar sekarang
        </a>

    </p>

</div>


</body>

</html>