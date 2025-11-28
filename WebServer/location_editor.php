<?php

session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

include "connections.php";
include "functions.php";


$connection = connect();

if (isset($_POST["location_editor"]) && isset($_POST["id"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id"]);
}

if (isset($_POST["edit_location"])) {
    $change_name = true;
    $change_description = true;

    $id = mysqli_real_escape_string($connection, $_POST["id"]);
    $name = mysqli_real_escape_string($connection, $_POST["name"]);
    $description = mysqli_real_escape_string($connection, $_POST["description"]);

    foreach (locations_fetch() as $loc) {
        if ($loc["id"] == $id) {
            if ($loc["name"] == $name)
                $change_name = false;
            if ($loc["description"] == $description)
                $change_description = false;
        } else {
            if ($loc["name"] == $name) {
                $response = array(
                    "status" => "error",
                    "message" => "Localização já existe."
                );
                break;
            }
        }
    }

    if (!isset($response) && ($change_name || $change_description)) {
        $sql = "UPDATE locations
                SET name = ?, description = ? 
                WHERE id = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $name, $description, $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_affected_rows($connection)) {
            $response = array(
                "status" => "success",
                "message" => "Localização alterada com sucesso."
            );
        } else {
            $response = array(
                "status" => "error",
                "message" => "Erro ao alterar localização."
            );
        }
    } else if (isset($response) && $response["status"] != "error") {
        $response = array(
            "status" => "success",
            "message" => "Nada foi alterado."
        );
    }

    $id = mysqli_real_escape_string($connection, $_POST["id"]);
}

if (isset($_POST["add_image"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id"]);

    $response = upload_images($_FILES, "uploads_locations", array($id));
}

if (isset($_POST["delete_image"])) {
    $image_id = mysqli_real_escape_string($connection, $_POST["image_id"]);

    $sql = "SELECT *
            FROM uploads_locations
            WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $image_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_assoc($result);

    if ($result != null) {
        $response = delete_images(array($result), "uploads_locations");

        $sql = "DELETE FROM uploads_locations
                WHERE id = \"" . $image_id . "\"";
        $result = mysqli_query($connection, $sql);
    } else {
        $response = array(
            "status" => "error",
            "message" => "Ficheiro não existe."
        );
    }

    $id = mysqli_real_escape_string($connection, $_POST["id"]);
}

if (isset($_POST["delete_location"]) && isset($_POST["id"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id"]);

    // Take care of the connections this location has
    $sql = "SELECT *
            FROM uploads_connections
            WHERE id_start = ? OR id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $id, $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $response = delete_images($result, "uploads_connections");

    $sql = "DELETE FROM connections
            WHERE id_start = ? OR id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $id, $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Take care of the images this location has
    $sql = "SELECT *
            FROM uploads_locations
            WHERE id_location = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $response = delete_images($result, "uploads_locations");

    $sql = "DELETE FROM locations
            WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    header("Location: dashboard.php");
    exit();
}


if (isset($_POST["add_connection"])) {
    $reverse = mysqli_real_escape_string($connection, $_POST["reverse"]);

    $id_other = mysqli_real_escape_string($connection, $_POST["id_other"]);
    $id_this = mysqli_real_escape_string($connection, $_POST["id_this"]);
    $description = mysqli_real_escape_string($connection, $_POST["description"]);
    $distance = mysqli_real_escape_string($connection, $_POST["distance"]);

    if ($id_this != 0 && $id_other != 0) {
        if ($reverse == "true") {
            $source = $id_other;
            $destination = $id_this;
        } else {
            $source = $id_this;
            $destination = $id_other;
        }

        $sql = "INSERT INTO connections (id_start, id_end, description, distance) 
                VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $source, $destination, $description, $distance);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_affected_rows($connection)) {
            $response = upload_images($_FILES, "uploads_connections", array($source, $destination));

            if (!($response["status"] == "success")) {
                $response = array(
                    "status" => "warning",
                    "message" => "Conexão adicionada com sucesso, mas houve um erro ao adicionar as imagens."
                );
            }
        } else {
            $response = array(
                "status" => "error",
                "message" => "Conexão não pôde ser adicionada devido a um erro na base de dados."
            );
        }
    } else {
        $response = array(
            "status" => "warning",
            "message" => "Por favor, selecione uma localização."
        );
    }

    $id = $id_this;
}

if (isset($_POST["remove_connection"])) {
    $id_start = mysqli_real_escape_string($connection, $_POST["id_start"]);
    $id_end = mysqli_real_escape_string($connection, $_POST["id_end"]);

    $sql = "SELECT *
            FROM uploads_connections
            WHERE id_start = ? AND id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $id_start, $id_end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $response = delete_images($result, "uploads_connections");

    $sql = "DELETE FROM uploads_connections 
            WHERE id_start = ? AND id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $id_start, $id_end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $sql = "DELETE FROM connections 
            WHERE id_start = ? AND id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $id_start, $id_end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $id = $id_start;
}

if (isset($_POST["edit_connection"]) || isset($_POST["edit_connection_cancel"])) {
    $id = mysqli_real_escape_string($connection, $_POST["id_start"]);
}

if (isset($_POST["confirm_edit_connection"])) {
    $description = mysqli_real_escape_string($connection, $_POST["description"]);
    $id_start = mysqli_real_escape_string($connection, $_POST["id_start"]);
    $id_end = mysqli_real_escape_string($connection, $_POST["id_end"]);

    $sql = "UPDATE connections
            SET description = ? 
            WHERE id_start = ? AND id_end = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $description, $id_start, $id_end);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $id = $id_start;
}

if (isset($id)) {
    $locations = locations_fetch();
    $imgs = uploads_fetch(array($id), "uploads_locations");
    $connections = connections_fetch($id);

    foreach ($locations as $loc) {
        if ($loc["id"] == $id) {
            $name = $loc["name"];
            $description = $loc["description"];
            break;
        }
    }

    disconnect($connection);
} else {
    disconnect($connection);
    print("Id não colocado. Voltando para o dashboard em 5 segundos.");
    header("refresh:5;url=dashboard.php");
    exit();
}

header("Cache-Control: no cache");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Localização@UBI - Editor</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>

    <link rel="stylesheet" href="styles/location_editor.css" type="text/css" />
    <link rel="stylesheet" href="styles/global.css" type="text/css" />
</head>

<body>

    <?php include("include/header.php") ?>

    <div class="content">

        <div class="location">
            <h2><span>Localização</span></h2>
            <!-- Has to be like this for horizontal line to show -->
            <span>
                <hr>
            </span>

            <form class="edit_location" action="location_editor.php" method="post">
                <input type="hidden" name="id" value="<?php echo $id ?>" />

                <span>
                    <label for="name">Nome</label>
                    <span>(<a href="location.php?scan=<?php echo $id ?>">Pré-visualizar</a>)</span>
                </span>
                <input class="auto_resize" type="text" name="name" value="<?php echo $name ?>" required />

                <label for="description">Descrição</label><br>
                <textarea name="description" rows="1" cols="1" required><?php echo $description ?></textarea>

                <input type="submit" name="edit_location" value="Confirmar">
            </form>

        </div>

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
                            <form action="location_editor.php" method="post">
                                <input type="hidden" name="id" value="<?php echo $id ?>">
                                <input type="hidden" name="image_id" value="<?php echo $img["id"] ?>">
                                <input type="submit" name="delete_image" value="X" onclick="return confirm('Tem a certeza que quer apagar esta imagem?');">
                            </form>
                            <a target="_blank" href="<?php echo $img["path"] ?>">
                                <img src="<?php echo $img["path"] ?>" width="600" height="400">
                            </a>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <form class="add_image" action="location_editor.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $id ?>">
                <span>
                    <input type="file" name="files[]" id="images" multiple accept="image/jpeg, image/png, image/jpg" required>
                </span>
                <input type="submit" name="add_image" value="Adicionar">

            </form>
        </div>

        <div class="code">
            <h2><span>Código QR</span></h2>
            <!-- Has to be like this for horizontal line to show -->
            <span>
                <hr>
            </span>

            <div class="qr_code">
                <p>Scanear para testar o código QR</p>

                <img src="qr_codes.php?id=<?php echo $id ?>" />

                <p>
                    <a href="qr_codes.php?id=<?php echo $id ?>" download="<?php echo $id . "_" . $name ?>">
                        <button>Guardar</button>
                    </a>
                </p>
            </div>
        </div>

        <h2>
            <span>Adicionar uma conexão</span>
        </h2>
        <hr>

        <div class="insert">
            <form class="connection" action="location_editor.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_this" value="<?php echo $id ?>">
                <input type="hidden" name="reverse" value="false">

                <table>
                    <tr>
                        <th style="width: 170px; font-size: 20px;">
                            <p style="margin: 0;">Origem</p>
                        </th>
                        <th style="width: 25px;"></th>
                        <th style="width: 170px; font-size: 20px;">
                            <p style="margin: 0;">Destino</p>
                        </th>
                    </tr>
                    <tr>
                        <td class="start_cell" style="height: 35px; overflow: hidden;">
                            <p style="margin: 0;"><?php echo $name ?></p>
                            <select name="id_other" style="display: none;">
                                <option value="0">Selecione localização</option>
                                <?php
                                foreach ($locations as $loc) {
                                    if ($loc["id"] == $id) continue;

                                    $add = true;
                                    foreach ($connections as $con) {
                                        if ($loc["id"] == $con["id_start"]) {
                                            $add = false;
                                            break;
                                        }
                                    }

                                    if ($add) {
                                ?>
                                        <option value="<?php echo $loc["id"] ?>"><?php echo $loc["name"] ?></option>
                                <?php
                                    }
                                } ?>
                            </select>

                        </td>
                        <td style="height: 35px; overflow: hidden;">
                            <img class="swap" src="./res/swap.png">
                        </td>
                        <td class="end_cell" style="height: 35px; overflow: hidden;">
                            <p style="margin: 0; display:none;">
                                <?php echo $name ?>
                            </p>
                            <select name="id_other">
                                <option value="0">Selecione localização</option>
                                <?php
                                foreach ($locations as $loc) {
                                    if ($loc["id"] == $id) continue;

                                    $add = true;
                                    foreach ($connections as $con) {
                                        if ($loc["id"] == $con["id_end"]) {
                                            $add = false;
                                            break;
                                        }
                                    }

                                    if ($add) {
                                ?>
                                        <option value="<?php echo $loc["id"] ?>"><?php echo $loc["name"] ?></option>
                                <?php
                                    }
                                } ?>
                            </select>
                        </td>
                    </tr>
                </table>

                <label for="description">Descrição do percurso</label>
                <textarea name="description" rows="1" cols="1" required></textarea>

                <label for="distance">Distância (em metros)</label>
                <input type="number" name="distance" required>

                <label for="images">Imagens</label>
                <span>
                    <input type="file" name="files[]" id="images" multiple accept="image/jpeg, image/png, image/jpg">
                </span>

                <div style="width:100%;
                        display: flex;
                        justify-content: left;
                        align-items: center;
                        flex-wrap: wrap;">
                    <input type="reset" name="reset_connection" value="Cancelar">
                    <input type="submit" name="add_connection" value="Adicionar">
                </div>
            </form>
        </div>


        <h2>Conexões existentes</h2>
        <hr>

        <div class="search">
            <input type="text" placeholder="Pesquisar...">
        </div>

        <div class="accordion">
            <?php foreach ($connections as $con) { ?>
                <div class="accordion_item">
                    <div class="accordion_header">
                        <?php echo $con["name_start"] ?> &#8594; <?php echo $con["name_end"] ?>
                    </div>
                    <div class="accordion_content">
                        <span class="accordion_connection">
                            <span style="white-space: pre-wrap;">Descrição: <?php echo $con["description"] ?></span>
                            <span>Distância: <?php echo $con["distance"] ?> metros</span>

                            <span>
                                <form action="connection_editor.php" method="post">
                                    <input type="hidden" name="id_start" value="<?php echo $con["id_start"] ?>">
                                    <input type="hidden" name="id_end" value="<?php echo $con["id_end"] ?>">
                                    <input type="submit" name="connection_editor" value="Editar">
                                </form>
                                <form action="location_editor.php" method="post">
                                    <input type="hidden" name="id_start" value="<?php echo $con["id_start"] ?>">
                                    <input type="hidden" name="id_end" value="<?php echo $con["id_end"] ?>">
                                    <input type="submit" name="remove_connection" value="Remover" onclick="return confirm('Tem a certeza que quer apagar esta conexão?');">
                                </form>
                            </span>
                        </span>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php include("include/error.php") ?>

    <!-- To calculate input size -->
    <span class="auto_resize"></span>
</body>

<script src="scripts/swap_conn.js"></script>
<script src="scripts/accordion.js"></script>
<script src="scripts/text_area.js"></script>
<script src="scripts/input.js"></script>
<script src="scripts/response.js"></script>
<script src="scripts/search.js"></script>

</html>