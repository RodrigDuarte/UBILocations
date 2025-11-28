<?php

if (isset($_SESSION["username"])) {
    header("Location: dashboard.php");
}
else {
    header("Location: login.php");
}

?>

<html lang="en">
    <head>
        <title>UBI Locations</title>
    </head>
    <body>
        <h1>This is the main website</h1>
        <a href="login.php">Click here to login!</a>
    </body>
</html>
