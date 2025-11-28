<?php

include "connections.php";
include "functions.php";

$queries = array();
parse_str($_SERVER["QUERY_STRING"], $queries);

$id_display = "";
$name_display = "Localização não encontrada";
$description_display = "Localização não encontrada";

$id_scan = "";
$name_scan = "Localização não encontrada";
$description_scan = "Localização não encontrada";

$connection = connect();

if (isset($queries["scan"])) {
    $scan = $queries["scan"];

    $sql = "SELECT *
            FROM locations
            WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $scan);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_array($result);
        $id_scan = $row["id"];
        $name_scan = $row["name"];
        $description_scan = $row["description"];
    }else {
        $response = array(
            "status" => "alert-danger",
            "message" => "Não foi possível encontrar a localização."
        );
    }
}

if (isset($queries["browse"])) {
    $browse = $queries["browse"];
}

if (!isset($queries["scan"]) && !isset($queries["browse"])) {
    // If none are set
    $response = array(
        "status" => "alert-danger",
        "message" => "Não foi possível encontrar a localização."
    );
} else if (isset($queries["scan"]) && !isset($queries["browse"])) {
    // If only scanned is set
    $code = $scan;
} else if (!isset($queries["scan"]) && isset($queries["browse"])) {
    // If only browsed is set
    $code = $browse;
} else {
    // If both are set
    $code = $browse;
}


if (isset($code)) {
    $sql = "SELECT *
            FROM locations
            WHERE id = ?";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "s", $code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_array($result);
        $id_display = $row["id"];
        $name_display = $row["name"];
        $description_display = $row["description"];
    }
} else {
    $response = array(
        "status" => "alert-danger",
        "message" => "Não foi possível encontrar a localização."
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Localização@UBI - <?php echo $name_display ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">

    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript">
    </script>

    <link rel="stylesheet" href="styles/location.css" type="text/css" />
</head>

<body>

    <div class="header">
        <h1>Localização@UBI</h1>

        <div class="search_box">
            <input type="text" id="myInput" onkeyup="myFunction()" placeholder="Para onde deseja ir?" title="Escreva uma localização">

            <ul id="myUL">
                <?php
                $sql = "SELECT * FROM locations ORDER BY name ASC";
                $stmt = mysqli_prepare($connection, $sql);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) >= 1) {
                    while ($row = mysqli_fetch_array($result)) {
                        echo "<li>";
                        if (isset($scan)) {
                            echo "<a href=\"location.php?scan=" . $scan . "&browse=" . $row["id"] . "\"><span>&#8594;   " . $row["name"] . "</span></a>";
                        } else {
                            echo "<a href=\"location.php?browse=" . $row["id"] . "\"><span>&#8594;   " . $row["name"] . "</span></a>";
                        }
                        echo "<p style=\"display: none;\">" . $row["description"] . "</p>";
                        echo "</li>";
                    }
                }
                ?>
            </ul>
        </div>
    </div>

    <div class="content">

        <div>
            <h2><?php echo $name_display ?></h2>
            <hr>
            <p style="white-space: pre-wrap;"><?php echo $description_display ?></p>

            <div class="accordion">
                <div class="accordion-item">
                    <div class="accordion-header">Galeria</div>
                    <div class="accordion-content">
                        <?php foreach (uploads_fetch(array($id_display), "uploads_locations") as $img) { ?>
                            <div class="responsive">
                                <div class="gallery">
                                    <a target="_blank" href="<?php echo $img["path"] ?>">
                                        <img src="<?php echo $img["path"] ?>" width="600" height="400">
                                    </a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="route">
            <h2>Calcule uma rota</h2>
            <hr>

            <?php
            $sql = "SELECT * FROM locations ORDER BY name ASC";
            $stmt = mysqli_prepare($connection, $sql);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($result) >= 1) {
                // save rows for reuse
                $rows = array();
                while ($row = mysqli_fetch_array($result)) {
                    $rows[] = $row;
                }
            }

            if (isset($scan) && $scan != $code && isset($browse)) { ?>
                <div class="browse_route">
                    <p>Calcular de "<?php echo $name_scan ?>" até aqui</p>
                    <form action="route.php" method="get">
                        <input type="hidden" name="start" id="start" value="<?php echo $id_scan ?>">
                        <input type="hidden" name="end" id="end" value="<?php echo $id_display ?>">
                        <input type="submit" value="Calcular rota!">
                    </form>
                </div>
            <?php }

            if (isset($scan) && $scan == $code && !isset($browse)) { ?>
                <p>Partir de "<?php echo $name_scan ?>" para: </p>
                <div class="scan_route">
                    <form action="route.php" method="get">
                        <input type="hidden" name="start" id="start" value="<?php echo $id_display ?>">
                        <select name="end" id="end">
                            <?php
                            for ($i = 0; $i < count($rows); $i++) {
                                if ($rows[$i]["id"] != $id_display)
                                    echo "<option value=\"" . $rows[$i]["id"] . "\">" . $rows[$i]["name"] . "</option>";
                            }
                            ?>
                        </select>

                        <input type="submit" value="Calcular rota!">
                    </form>
                </div>

                <br>
                <p>Ou calcule a sua rota:</p>
            <?php } else { ?>
                <p>Calcular rota customizada:</p>
            <?php } ?>

            <div class="user_route">
                <form action="route.php" method="get">
                    <select name="start" id="start">
                        <?php
                        for ($i = 0; $i < count($rows); $i++) {
                            echo "<option value=\"" . $rows[$i]["id"] . "\">" . $rows[$i]["name"] . "</option>";
                        }
                        ?>
                    </select>
                    <span>&#8594;</span>
                    <select name="end" id="end">
                        <?php
                        for ($i = 0; $i < count($rows); $i++) {
                            echo "<option value=\"" . $rows[$i]["id"] . "\">" . $rows[$i]["name"] . "</option>";
                        }
                        ?>
                    </select>

                    <input type="submit" value="Calcular rota!">
                </form>
            </div>
        </div>

        <?php
            disconnect($connection);
        ?>
    </div>
</body>

<script>
    $(document).ready(function() {
        /*************************** Accordion script ***************************/
        $('.accordion-content').hide();

        $('.accordion-header').click(function() {
            $(this).toggleClass('active');
            $(this).next('.accordion-content').slideToggle(100);
        });
        /*********************** End of Accordion script ************************/
    });

    function myFunction() {
        var input = document.getElementById("myInput");
        var ul = document.getElementById("myUL");
        var li = ul.getElementsByTagName("li");

        var filter = input.value.toUpperCase();
        var tokens = filter.split(" ");
        tokens = tokens.filter(function(token) {
            return token.length > 0;
        });

        if (tokens.length == 0) {
            ul.style.display = "none";
            return;
        }

        // If we've got more than 1 char in <input>, show it, otherwise, hide
        const inputDisplay = input.value.length > 1 ? 'flex' : 'none';
        ul.style.display = inputDisplay;

        for (var i = 0; i < li.length; i++) {
            var a = li[i].getElementsByTagName("a")[0];
            var p = li[i].getElementsByTagName("p")[0];
            var txtValue = a.textContent || a.innerText;
            txtValue += p.textContent || p.innerText;

            var count = 0;

            for (var j = 0; j < tokens.length; j++) {
                if (txtValue.toUpperCase().includes(tokens[j])) {
                    count += 1;
                }
            }

            if (count > 0) {
                li[i].style.display = "";
                li[i].style.order = (tokens.length - count + 1).toString();
            } else {
                li[i].style.display = "none";
                li[i].style.order = (tokens.length + 1).toString();
            }
        }
    }
</script>

</html>