<?php

session_start();

if (!isset($_SESSION["username"])) {

    header("Location: login.php");
    exit();
}

include "connections.php";
include "functions.php";

$connection = connect();

if (isset($_POST["approve_admin"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id"]);

    $sql = "UPDATE admins SET approved = 1 WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

if (isset($_POST["deny_admin"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id"]);

    $sql = "DELETE FROM admins WHERE id = ? AND approved = 0";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

if (isset($_POST["kick_admin"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id"]);

    $sql = "DELETE FROM admins WHERE id = ? AND approved = 1";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

$sql = "SELECT * FROM admins WHERE approved = 1";
$stmt = mysqli_prepare($connection, $sql);
mysqli_stmt_execute($stmt);
$ADMINS = mysqli_stmt_get_result($stmt);
$ADMINS = mysqli_fetch_all($ADMINS, MYSQLI_ASSOC);

$sql = "SELECT * FROM admins WHERE approved = 0";
$stmt = mysqli_prepare($connection, $sql);
mysqli_stmt_execute($stmt);
$APPROVALS = mysqli_stmt_get_result($stmt);
$APPROVALS = mysqli_fetch_all($APPROVALS, MYSQLI_ASSOC);

disconnect($connection);

header("Cache-Control: no cache");

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <title>Localização@UBI - Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>

    <link rel="stylesheet" href="styles/administration.css" type="text/css" />
    <link rel="stylesheet" href="styles/global.css" type="text/css" />
</head>

<body>

    <?php include("include/header.php") ?>


    <div class="content">
        <div>
            <h2>Pedidos de Administração</h2>
            <p>Uma lista com todos os pedidos pendentes.</p>
            <hr>

            <div class="search">
                <input type="text" placeholder="Pesquisar...">
            </div>

            <div class="admin_list">
                <?php foreach ($APPROVALS as $approval) { ?>
                    <div class="admin_list_item">
                        <span>
                            <p><?= $approval["username"] ?></p>

                            <form action="administration.php" method="post">
                                <input type="hidden" name="id" value="<?= $approval["id"] ?>">
                                <input class="accept" type="submit" name="approve_admin" value="Aceitar" onclick="return confirm('Tem a certeza que quer aceitar este utilizador?');">
                                <input class="deny" type="submit" name="deny_admin" value="Recusar" onclick="return confirm('Tem a certeza que quer recusar este utilizador?');">
                            </form>
                        </span>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div>
            <h2>Administradores</h2>
            <p>Uma lista com todos os administradores.</p>
            <hr>

            <div class="search">
                <input type="text" placeholder="Pesquisar...">
            </div>

            <div class="admin_list">
                <?php foreach ($ADMINS as $admin) {
                    if ($admin["username"] == $_SESSION["username"]) {
                        continue;
                    }
                ?>
                    <div class="admin_list_item">
                        <span>
                            <p><?= $admin["username"] ?></p>

                            <form action="administration.php" method="post">
                                <input type="hidden" name="id" value="<?= $admin["id"] ?>">
                                <input class="deny" type="submit" name="kick_admin" value="Expulsar" onclick="return confirm('Tem a certeza que quer expulsar este utilizador?');">
                            </form>
                        </span>
                    </div>
                <?php } ?>
            </div>
        </div>

    <?php include("include/error.php") ?>

</body>

<script src="scripts/accordion.js"></script>
<script src="scripts/response.js"></script>
<script src="scripts/search_admin.js"></script>

</html>