<?php
// cSpell:ignore backoffice

session_start();

include "connections.php";
include "functions.php";

if (first_time()) { // If it is the first time the server is being run
    header("Location: register.php");
    exit();
}

if (isset($_SESSION["username"])) { // If the user is already logged in
    header("Location: dashboard.php");
    exit();
}

if (isset($_POST["login_btn"])) { // If the login button was pressed

    $username = $_POST["username"];
    $password = $_POST["password"];

    $connection = connect();

    $sql = "SELECT * 
            FROM admins 
            WHERE username = ? AND approved = 1";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {

        $row = mysqli_fetch_assoc($result);

        if (password_verify($password, $row["password"])) {

            $_SESSION["username"] = $row["username"];

            mysqli_close($connection);

            header("location: dashboard.php");
            exit();
        }
    }

    $response = array(
        "status" => "error",
        "message" => "Username ou password incorretos."
    );

    mysqli_close($connection);
}


?>
<html lang="en">

<head>
    <title>Localização@UBI - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">

    <link rel="stylesheet" href="styles/login.css" type="text/css" />
</head>

<body>
    <div class="login_wrapper">
        <form method="post" action="login.php">
            <div class="container">
                <h1>Bem-vindo à Localização@UBI</h1>
                <p>Por favor, faça login para entrar no backoffice.</p>
                <hr>
            </div>

            <div class="container">
                <label for="username"><b>Username</b></label>
                <input type="text" placeholder="Username" name="username" required>

                <label for="password"><b>Password</b></label>
                <input type="password" placeholder="Password" name="password" required>

                <input type="submit" value="Login" name="login_btn">
            </div>
        </form>

        <div class="container">
            Não tem conta? <a href="register.php">Registe-se</a>
        </div>

        <?php include("include/error.php") ?>
    </div>
</body>

<script src="scripts/response.js"></script>

</html>