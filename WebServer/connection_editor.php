<?php

session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

include "connections.php";
include "functions.php";


$connection = connect();

if (isset($_POST["connection_editor"]) && isset($_POST["id_start"]) && isset($_POST["id_end"])) {
    $id_start = $_POST["id_start"];
    $id_end = $_POST["id_end"];
}

if (isset($_POST["edit_connection"]) && isset($_POST["id_start"]) && isset($_POST["id_end"])) {
    $id_start = $_POST["id_start"];
    $id_end = $_POST["id_end"];

    $description = $_POST["description"];
    $distance = $_POST["distance"];

    $sql = "UPDATE connections
            SET description = ?, distance = ?
            WHERE id_start = ? AND id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ssss", $description, $distance, $id_start, $id_end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_affected_rows($connection)) {
        $response = array(
            "status" => "success",
            "message" => "Conexão editada com sucesso."
        );
    } else {
        $response = array(
            "status" => "error",
            "message" => "Erro ao editar conexão."
        );
    }
}

if (isset($_POST["add_image"]) && isset($_POST["id_start"]) && isset($_POST["id_end"])) {
    $id_start = $_POST["id_start"];
    $id_end = $_POST["id_end"];

    $response = upload_images($_FILES, "uploads_connections", array($id_start, $id_end));
}

if (isset($_POST["delete_image"]) && isset($_POST["id_start"]) && isset($_POST["id_end"])) {
    $id_start = $_POST["id_start"];
    $id_end = $_POST["id_end"];
    $id = $_POST["id"];

    $sql = "SELECT * FROM uploads_connections WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_assoc($result);

    if ($result != null) {
        $response = delete_images(array($result), "uploads_connections");

        $sql = "DELETE FROM uploads_connections WHERE id = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "s", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $response = array(
            "status" => "error",
            "message" => "Ficheiro não existe."
        );
    }
}

if (isset($id_start) && isset($id_end)) {
    $locations = locations_fetch();
    $imgs = uploads_fetch(array($id_start, $id_end), "uploads_connections");

    $sql = "SELECT l1.name AS 'name_start', l2.name AS 'name_end', C.description, C.distance
            FROM connections C
            JOIN locations l1 on l1.id = C.id_start
            JOIN locations l2 on l2.id = C.id_end
            WHERE l1.id = ? AND l2.id = ?";

    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $id_start, $id_end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $start_name = $result[0]["name_start"];
    $end_name = $result[0]["name_end"];
    $description = $result[0]["description"];
    $distance = $result[0]["distance"];

    disconnect($connection);
} else {

    disconnect($connection);
    print("Id não colocado. Voltando para o dashboard em 5 segundos.");
    header("refresh:5;url=dashboard.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Localização@UBI - Editor</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>

    <link rel="stylesheet" href="styles/connection_editor.css" type="text/css" />
    <link rel="stylesheet" href="styles/global.css" type="text/css" />
</head>

<body>

    <?php include("include/header.php") ?>

    <div class="content">
        <h2>
            <span>Conexão <?php echo $start_name ?> &#8594; <?php echo $end_name ?></span>
        </h2>
        <!-- Has to be like this for horizontal line to show -->
        <span>
            <hr>
        </span>

        <form class="connection" action="connection_editor.php" method="post">
            <input type="hidden" name="id_start" value="<?php echo $id_start ?>" />
            <input type="hidden" name="id_end" value="<?php echo $id_end ?>" />

            <label for="description">Descrição do percurso</label>
            <textarea name="description" rows="1" cols="1" required><?php echo $description ?></textarea>

            <label for="distance">Distância (em metros)</label>
            <input type="number" name="distance" min="0" max="9999" value="<?php echo $distance ?>" required>

            <span>
                <input type="submit" name="edit_connection" value="Confirmar">
            </span>
        </form>

        <div class="image">
            <h2><span>Imagens</span></h2>
            <!-- Has to be like this for horizontal line to show -->
            <span>
                <hr>
            </span>

            <div class="gallery">
                <?php foreach ($imgs as $img) { ?>
                    <div class="responsive">
                        <div class="gallery">
                            <form action="connection_editor.php" method="post">
                                <input type="hidden" name="id_start" value="<?php echo $id_start ?>" />
                                <input type="hidden" name="id_end" value="<?php echo $id_end ?>" />
                                <input type="hidden" name="id" value="<?php echo $img["id"] ?>">
                                <input type="submit" name="delete_image" value="X" onclick="return confirm('Tem a certeza que quer apagar esta imagem?');">
                            </form>
                            <a target="_blank" href="<?php echo $img["path"] ?>">
                                <img src="<?php echo $img["path"] ?>" width="600" height="400">
                            </a>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <form class="add_image" action="connection_editor.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_start" value="<?php echo $id_start ?>" />
                <input type="hidden" name="id_end" value="<?php echo $id_end ?>" />
                <span>
                    <input type="file" name="files[]" id="images" multiple accept="image/jpeg, image/png, image/jpg" required>
                </span>
                <input type="submit" name="add_image" value="Adicionar">
            </form>

        </div>
    </div>


    <?php include("include/error.php") ?>

</body>

<script src="scripts/accordion.js"></script>
<script src="scripts/text_area.js"></script>
<script src="scripts/response.js"></script>

</html>