<?php

require "Config/database.php";

session_start();

$error = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama =
        trim($_POST["nama"]);

    $email =
        trim($_POST["email"]);

    $password =
        $_POST["password"];


    if (
        empty($nama) ||
        empty($email) ||
        strlen($password) < 6
    ) {

        $error =
            "Lengkapi semua data. Password minimal 6 karakter.";

    } else {


        // Cek email

        $stmt =
            $conn->prepare(
                "SELECT id
                 FROM users
                 WHERE email = ?"
            );

        $stmt->bind_param(
            "s",
            $email
        );

        $stmt->execute();


        $result =
            $stmt->get_result();


        if ($result->num_rows > 0) {

            $error =
                "Email sudah terdaftar.";

        } else {


            // Enkripsi password

            $hash =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            $stmt =
                $conn->prepare(
                    "INSERT INTO users
                    (nama,email,password,role)
                    VALUES (?,?,?,'user')"
                );


            $stmt->bind_param(
                "sss",
                $nama,
                $email,
                $hash
            );


            $stmt->execute();


            header(
                "Location: login.php?registered=1"
            );

            exit;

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

<title>
    Daftar Akun
</title>

<link
    rel="stylesheet"
    href="Asset/css/style.css"
>

</head>


<body class="center">


<div class="auth-card">

    <h2>
        Buat Akun
    </h2>


    <p class="muted">

        Daftar untuk menggunakan
        aplikasi Lost & Found.

    </p>


    <?php if ($error): ?>

        <div class="alert error">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <form method="POST">


        <label>
            Nama
        </label>

        <input
            type="text"
            name="nama"
            required
        >


        <label>
            Email
        </label>

        <input
            type="email"
            name="email"
            required
        >


        <label>
            Password
        </label>

        <input
            type="password"
            name="password"
            minlength="6"
            required
        >


        <button
            type="submit"
            class="btn full"
        >

            Daftar

        </button>


    </form>


    <p>

        Sudah punya akun?

        <a href="login.php">
            Login
        </a>

    </p>


</div>


</body>

</html>