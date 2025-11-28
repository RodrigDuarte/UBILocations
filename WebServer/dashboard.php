<?php

session_start();

if (!isset($_SESSION["username"])) {

    header("Location: login.php");
    exit();
}

include "connections.php";
include "functions.php";

$connection = connect();

if (isset($_POST["add_location"])) {
    $name = mysqli_real_escape_string($connection, $_POST["name"]);
    $description = mysqli_real_escape_string($connection, $_POST["description"]);

    // Check if location already exists in database
    $sql = "SELECT * FROM locations WHERE name = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $result = mysqli_fetch_all($result, MYSQLI_ASSOC);

    if (count($result) > 0) {
        $response = array(
            "status" => "error",
            "message" => "Já existe uma localização com esse nome."
        );
    }

    if (!isset($response) || $response["status"] != "error") {
        // Add location to database
        $id_location = generate_id($connection, "locations");
        $sql = "INSERT INTO locations (id, name, description) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $id_location, $name, $description);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // Upload images if any
        $response = upload_images($_FILES, "uploads_locations", array($id_location));

        if ($response["status"] == "success") {
            $response["message"] = "Localização adicionada com sucesso.";
        }
    }
}

$sql = "SELECT * FROM locations ORDER BY name ASC";
$stmt = mysqli_prepare($connection, $sql);
mysqli_stmt_execute($stmt);
$LOCATIONS = mysqli_stmt_get_result($stmt);
$LOCATIONS = mysqli_fetch_all($LOCATIONS, MYSQLI_ASSOC);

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

    <link rel="stylesheet" href="styles/dashboard.css" type="text/css" />
    <link rel="stylesheet" href="styles/global.css" type="text/css" />
</head>

<body>

    <?php include("include/header.php") ?>


    <div class="content">

        <div>
            <h2>Adicionar uma localização</h2>
            <p>Adicione uma nova localização à base de dados.</p>
            <hr>

            <form class="add_location" action="dashboard.php" method="post" enctype="multipart/form-data">

                <label for="name">Nome</label>
                <input type="text" name="name" required>

                <label for="description">Descrição</label>
                <textarea name="description" rows="1" cols="1" required></textarea>

                <label for="images">Imagens</label>
                <span>
                    <input type="file" name="files[]" id="images" multiple accept="image/jpeg, image/png, image/jpg">
                </span>
                <image_preview></image_preview>

                <input type="submit" name="add_location" value="Adicionar">
            </form>
        </div>

        <div>
            <h2>Localizações</h2>
            <p>Uma lista com todas as localizações disponíveis.</p>
            <hr>

            <div class="search">
                <input type="text" placeholder="Pesquisar...">
            </div>

            <div class="accordion">

                <?php foreach ($LOCATIONS as $location) { ?>

                    <div class="accordion_item">
                        <div class="accordion_header"><?php echo $location["name"] ?></div>
                        <div class="accordion_content">
                            <form class="location" action="location_editor.php" method="post">
                                <span style="white-space: pre-wrap;"><?php echo $location["description"] ?></span>

                                <input type="hidden" name="id" value="<?php echo $location["id"] ?>">
                                <span>
                                    <input type="submit" name="location_editor" value="Editar">
                                    <input type="submit" name="delete_location" value="Apagar" onclick="return confirm('Tem a certeza que quer apagar esta localização?');">
                                </span>
                            </form>
                        </div>
                    </div>

                <?php } ?>

            </div>
        </div>

    </div>

    <?php include("include/error.php") ?>

</body>

<script src="scripts/accordion.js"></script>
<script src="scripts/textarea.js"></script>
<script src="scripts/file_preview.js"></script>
<script src="scripts/response.js"></script>
<script src="scripts/search.js"></script>

</html>