<?php

session_start();


// ========================================
// CEK LOGIN
// ========================================

function require_login()
{

    if (!isset($_SESSION['user'])) {

        header("Location: ../login.php");

        exit;

    }

}


// ========================================
// CEK ADMIN
// ========================================

function require_admin()
{

    require_login();

    if ($_SESSION['user']['role'] !== 'admin') {

        header("Location: ../user/dashboard.php");

        exit;

    }

}

?>