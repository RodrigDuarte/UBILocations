<?php

session_start();

if (isset($_SESSION["username"])) {
    header("Location: dashboard.php");
    exit();
}

include "connections.php";
include "functions.php";
require_once "./libs/recaptcha-master/src/autoload.php";

// Register the administrator
if (
    isset($_POST['registerBtn']) &&
    isset($_POST['g-recaptcha-response'])
) {

    if ($_POST["password"] != $_POST["password2"]) {
        $response = array(
            "status" => "error",
            "message" => "As passwords não coincidem."
        );
    } else {
        $recaptcha = new \ReCaptcha\ReCaptcha($secret);
        $resp = $recaptcha->setExpectedHostname($_SERVER['SERVER_NAME'])
            ->verify(
                $_POST['g-recaptcha-response'],
                $_SERVER['REMOTE_ADDR']
            );

        if ($resp->isSuccess()) {
            $connection = connect();

            $id = generate_id($connection, "admins");

            $username = $_POST["username"];

            $sql = "SELECT *
                    FROM admins
                    WHERE username = ?";
            $stmt = mysqli_prepare($connection, $sql);
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $response = array(
                    "status" => "error",
                    "message" => "Username já existente. Por favor escolha outro."
                );
            } else {
                $approved = first_time() ? 1 : 0;
                $password = $_POST["password"];
                $password = password_hash(
                    $password,
                    PASSWORD_BCRYPT,
                    ["cost" => 12]
                );

                if ($password === false) {
                    $error = "ERROR: password_hash() failed!";
                }

                $sql = "INSERT INTO admins (id, username, password, approved) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($connection, $sql);
                mysqli_stmt_bind_param($stmt, "sssi", $id, $username, $password, $approved);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_affected_rows($connection)) {
                    header("Location: login.php");
                    exit();
                } else
                    $response = array(
                        "status" => "error",
                        "message" => "Erro ao registar. Por favor tente novamente."
                    );
            }

            mysqli_close($connection);
        } else {
            $response = array(
                "status" => "error",
                "message" => "Por favor verifique o captcha."
            );
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Localização@UBI - Registar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">

    <link rel="stylesheet" href="styles/register.css" type="text/css" />
    
    <script src="https://www.google.com/recaptcha/api.js" async defer>
    </script>
</head>

<body>
    <div class="register_wrapper">
        <form action="register.php" method="post">
            <div class="container">
                <h1>Registar</h1>
                <p>Por-favor preencha este formulário para criar uma conta.<br>

                    <?php if (first_time()) { ?>
                        Esta é a primeira vez que está a iniciar o servidor.<br>
                        Por isso, a sua conta será aprovada automaticamente.</p>
            <?php } else { ?>
                Ela será aprovada por um moderador assim que possível.</p>
            <?php } ?>
            <hr>
            </div>

            <div class="container">
                <label for="username"><b>Username</b></label>
                <input type="text" placeholder="Username" name="username" required>

                <label for="password"><b>Password</b></label>
                <input type="password"
                       placeholder="Password"
                       name="password"
                       pattern=".{8,}"
                       title="A password deve ter pelo menos 8 caracteres."
                       required>

                <label for="password2"><b>Repita a Password</b></label>
                <input type="password"
                       placeholder="Repita a Password"
                       name="password2" 
                       pattern=".{8,}"
                       title="A password deve ter pelo menos 8 caracteres."
                       required>

                <!-- cSpell:disable -->
                <div class="g-recaptcha" data-sitekey="your_recaptcha_site_key">
                </div>
                <!-- cSpell:enable -->

                <input type="submit" value="Registar" name="registerBtn">
                </input>
            </div>
        </form>

        <div class="container">
            Já tem uma conta? <a href="login.php">Login</a>
        </div>

        <?php include("include/error.php") ?>
    </div>
</body>

<script src="scripts/response.js"></script>

</html>