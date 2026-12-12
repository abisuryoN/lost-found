<?php

session_start();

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
        Lost & Found
    </title>

    <link
        rel="stylesheet"
        href="Asset/css/style.css"
    >

</head>

<body>


<header class="navbar">

    <div class="brand">

        Lost<span>&</span>Found

    </div>


    <nav>

        <a href="index.php">
            Beranda
        </a>

        <a href="login.php">
            Login
        </a>

        <a
            href="register.php"
            class="btn small"
        >
            Daftar
        </a>

    </nav>

</header>



<section class="hero">

    <div class="hero-content">

        <p class="eyebrow">
            LOST & FOUND PLATFORM
        </p>


        <h1>

            Temukan kembali
            barangmu dengan
            lebih mudah.

        </h1>


        <p>

            Laporkan barang hilang,
            umumkan barang yang ditemukan,
            dan bantu pemiliknya
            mendapatkan kembali barangnya.

        </p>


        <a
            href="register.php"
            class="btn"
        >
            Mulai Sekarang
        </a>

    </div>

</section>



<section class="features">

    <div class="feature-card">

        <span>01</span>

        <h3>
            Laporkan
        </h3>

        <p>

            Buat laporan barang
            hilang atau ditemukan.

        </p>

    </div>


    <div class="feature-card">

        <span>02</span>

        <h3>
            Cari
        </h3>

        <p>

            Cari barang berdasarkan
            nama, lokasi, dan kategori.

        </p>

    </div>


    <div class="feature-card">

        <span>03</span>

        <h3>
            Klaim
        </h3>

        <p>

            Ajukan klaim apabila
            menemukan barang milikmu.

        </p>

    </div>

</section>


</body>

</html>