<?php

$upload_dir = "./uploads/";
$locations_dir = "locations/";      // This uses the $upload_dir as a base
$connections_dir = "connections/";  // This uses the $upload_dir as a base
$allowed_types = array("jpg", "png", "jpeg");

/**
 * Checks if it is the first time the server is being run.
 * 
 * It does this by checking if there are any admins in the database.
 * 
 * @return bool True if it is the first time
 */
function first_time()
{
    $connection = connect();

    $sql = "SELECT * FROM admins";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result === false) {
        printf("ERRO: %s\n", mysqli_error($connection));
        exit();
    }

    mysqli_close($connection);

    return mysqli_num_rows($result) == 0;
}

/**
 * Generates a random id that is not already in a specified table.
 * The id is between 1 and 2147483647.
 * 
 * @param mysqli $connection
 * @param string $table
 * 
 * @return int The id
 */
function generate_id($connection, $table)
{

    while (true) { // Generate a random available id
        $random = random_int(0, getrandmax());
        $date = date("Y-m-d H:i:s");
        $id = hash("sha256", $random . $date);

        $sql = "SELECT * FROM " . $table . " WHERE id = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "s", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) == 0) {
            break;
        }
    }

    return $id;
}

/**
 * Returns an array of all the locations
 * 
 * @return array The locations
 */
function locations_fetch(): array
{
    global $connection;

    $sql = "SELECT * FROM locations";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $locations = mysqli_fetch_all($result, MYSQLI_ASSOC);

    if ($locations == null || count($locations) == 0) {
        disconnect($connection);
        print("ERRO: Nenhuma localização encontrada. Voltando para o dashboard em 5 segundos.");
        header("refresh:5;url=dashboard.php");
        exit();
    }

    return $locations;
}

/**
 * Returns an array of all the connections for a given location
 * 
 * @param string $location_id The id of the location
 * 
 * @return array The connections
 */
function connections_fetch($location_id): array
{
    global $connection;

    $sql = "SELECT l1.name AS 'name_start', l2.name AS 'name_end', C.id_start, C.id_end, C.description, C.distance
            FROM connections C
            JOIN locations l1 on l1.id = C.id_start
            JOIN locations l2 on l2.id = C.id_end
            WHERE l1.id = ? OR l2.id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $location_id, $location_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $connections = mysqli_fetch_all($result, MYSQLI_ASSOC);

    return $connections;
}

/**
 * Gets all uploads given an id and the corresponding table
 * 
 * @param array $ids The ids of the elements
 * @param string $table The table to search
 * 
 * @return array The uploads
 */
function uploads_fetch($ids, $table)
{
    global $connection, $upload_dir, $locations_dir, $connections_dir;

    if ($table == "uploads_locations") {
        $sql = "SELECT *
                FROM uploads_locations
                WHERE id_location = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "s", $ids[0]);
    } else if ($table == "uploads_connections") {
        $sql = "SELECT *
                FROM uploads_connections
                WHERE id_start = ? AND id_end = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $ids[0], $ids[1]);
    } else {
        return [];
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) >= 1) {
        $uploads = array();

        while ($row = mysqli_fetch_array($result)) {
            $element = array();
            $element["id"] = $row["id"];
            $element["name"] = $row["upload_name"];

            if ($table == "uploads_locations") {
                $element["path"] = $upload_dir . $locations_dir . $row["upload_name"];
            } else if ($table == "uploads_connections") {
                $element["path"] = $upload_dir . $connections_dir . $row["upload_name"];
            }

            $uploads[] = $element;
        }

        return $uploads;
    }

    return [];
}

/**
 * Uploads images to the server and adds them to the database
 * 
 * @param array $files The files to upload
 * @param string $table The table to add the images to
 * @param array $ids The ids of the elements
 * 
 * @return array The status of the upload
 */
function upload_images($files, $table, $ids)
{
    global $connection, $upload_dir, $locations_dir, $connections_dir, $allowed_types;

    if ($files["files"]["name"][0] == null || $files["files"]["name"][0] == "") {
        return array(
            "status" => "success",
            "message" => "Nenhum ficheiro selecionado."
        );
    }

    if ($table == "uploads_locations") {
        $upload_base = $upload_dir . $locations_dir;
        $sql = "INSERT INTO uploads_locations (id, id_location, upload_name, upload_time, upload_type) VALUES (?, ?, ?, ?, ?)";
    } else if ($table == "uploads_connections") {
        $upload_base = $upload_dir . $connections_dir;
        $sql = "INSERT INTO uploads_connections (id, id_start, id_end, upload_name, upload_time, upload_type) VALUES (?, ?, ?, ?, ?, ?)";
    } else {
        return array(
            "status" => "error",
            "message" => "Tabela inválida."
        ); // The user should never see this
    }

    $stmt = mysqli_prepare($connection, $sql);

    foreach ($files["files"]["name"] as $id => $val) {
        $file_name = basename($files["files"]["name"][$id]);
        $temp_location = $files["files"]["tmp_name"][$id];
        $target_file_path = $upload_base . $file_name;
        $file_type = strtolower(pathinfo($target_file_path, PATHINFO_EXTENSION));
        $upload_date = date("Y-m-d H:i:s");

        if (in_array($file_type, $allowed_types)) {
            if (move_uploaded_file($temp_location, $target_file_path)) {
                $generated_id = generate_id($connection, $table);
                if ($table == "uploads_locations") {
                    mysqli_stmt_bind_param($stmt, "sssss", $generated_id, $ids[0], $file_name, $upload_date, $file_type);
                } else if ($table == "uploads_connections") {
                    mysqli_stmt_bind_param($stmt, "ssssss", $generated_id, $ids[0], $ids[1], $file_name, $upload_date, $file_type);
                } else {
                    return array(
                        "status" => "error",
                        "message" => "Tabela inválida."
                    ); // The user should never see this
                }
            } else {
                return array(
                    "status" => "error",
                    "message" => "Ficheiros não puderam ser carregados devido a um erro no servidor."
                );
            }
        } else {
            return array(
                "status" => "error",
                "message" => "Apenas ficheiros JPG, JPEG e PNG são permitidos."
            );
        }

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_affected_rows($connection)) {
            $response = array(
                "status" => "success",
                "message" => "Ficheiro(s) carregado(s) com sucesso."
            );
        } else {
            return array(
                "status" => "error",
                "message" => "Ficheiros não puderam ser carregados devido a um erro na base de dados."
            );
        }
    }

    return ($response["status"] == "success") ? $response : array(
        "status" => "error",
        "message" => "Ficheiros não puderam ser carregados devido a um erro desconhecido."
    );
}

/**
 * Deletes images from the server and removes them from the database
 * 
 * @param array $files The files to delete
 * @param string $table The table to remove the images from
 * 
 * @return array The status of the deletion
 */
function delete_images($files,  $table)
{
    global $connection, $upload_dir, $locations_dir, $connections_dir;

    if (empty($files)) {
        return array(
            "status" => "success",
            "message" => "Nenhum ficheiro para apagar."
        );
    }

    if ($table == "uploads_locations") {
        $upload_base = $upload_dir . $locations_dir;
        $sql_count = "SELECT COUNT(*) AS 'count'
                      FROM uploads_locations
                      WHERE upload_name = ?";
        $sql_delete = "DELETE FROM uploads_locations WHERE id = ?";
    } else if ($table == "uploads_connections") {
        $upload_base = $upload_dir . $connections_dir;
        $sql_count = "SELECT COUNT(*) AS 'count'
                      FROM uploads_connections
                      WHERE upload_name = ?";
        $sql_delete = "DELETE FROM uploads_connections WHERE id = ?";
    } else {
        return array(
            "status" => "error",
            "message" => "ERRO: Tabela inválida."
        ); // The user should never see this
    }

    // Only delete if the file is used in one connection
    foreach ($files as $file) {
        $stmt = mysqli_prepare($connection, $sql_count);
        mysqli_stmt_bind_param($stmt, "s", $file["upload_name"]);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result) {
            $count = mysqli_fetch_assoc($result)["count"];

            $stmt = mysqli_prepare($connection, $sql_delete);
            mysqli_stmt_bind_param($stmt, "s", $file["id"]);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($count == 1) {
                if (mysqli_affected_rows($connection)) {
                    if (unlink($upload_base . $file["upload_name"])) {
                        $response = array(
                            "status" => "success",
                            "message" => "Ficheiro apagado com sucesso."
                        );
                    } else {
                        return array(
                            "status" => "error",
                            "message" => "Ficheiro não pôde ser apagado."
                        );
                    }
                } else {
                    return array(
                        "status" => "error",
                        "message" => "Ficheiro não pôde ser apagado devido a um erro na base de dados."
                    );
                }
            } else {
                $response = array(
                    "status" => "success",
                    "message" => "Ficheiro desassociado com sucesso."
                );
            }
        } else {
            return array(
                "status" => "error",
                "message" => "Ficheiro não pôde ser apagado devido a um erro na base de dados."
            );
        }
    }

    return ($response["status"] == "success") ? $response : array(
        "status" => "error",
        "message" => "Ficheiro não pôde ser apagado devido a um erro desconhecido."
    );
}
