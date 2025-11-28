<?php

include "connections.php";
include "functions.php";

$queries = array();
parse_str($_SERVER["QUERY_STRING"], $queries);

$connection = connect();

if (isset($queries["start"]) && isset($queries["end"])) {
    $start = $queries["start"];
    $end = $queries["end"];

    if ($start == $end) {
        $guide = "Já se encontra no destino!";
        $how_to = "Já se encontra no destino!";
    }

    $LOCATIONS = locations_fetch();

    $easy_locations = array();
    foreach ($LOCATIONS as $loc) {
        $easy_locations[$loc["id"]] = $loc["name"];
    }

    $connections = array();

    foreach ($LOCATIONS as $loc) {
        $connections[$loc["id"]] = array();

        $sql = "SELECT *
                FROM connections
                WHERE id_start = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "s", $loc["id"]);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_array($result)) {
            $connections[$loc["id"]][$row["id_end"]] = $row["distance"];
        }
    }

    /**
     *  Dijkstra's algorithm in PHP by zairwolf
     * 
     *  Demo: http://www.you4be.com/dijkstra_algorithm.php
     *
     *  Source: https://github.com/zairwolf/Algorithms/blob/master/dijkstra_algorithm.php
     *
     *  Author: Hai Zheng @ https://www.linkedin.com/in/zairwolf/
     *
     */

    //initialize the array for storing
    $S = array(); //the nearest path with its parent and weight
    $Q = array(); //the left nodes without the nearest path
    foreach (array_keys($connections) as $val) $Q[$val] = 99999; //set the weight to be "infinite"
    $Q[$start] = 0;

    // check if the destination is in the connections
    // if (!array_key_exists($end, $S)) {
    //     echo "Found no way.";
    //     return;
    // }

    //start calculating
    while (!empty($Q)) {
        $min = array_search(min($Q), $Q); //the most min weight

        if ($min == $end) break;

        foreach ($connections[$min] as $key => $val) if (!empty($Q[$key]) && $Q[$min] + $val < $Q[$key]) {
            $Q[$key] = $Q[$min] + $val;
            $S[$key] = array($min, $Q[$key]);
        }

        unset($Q[$min]);
    }

    //list the path
    $path = array();
    $pos = $end;
    while ($pos != $start) {
        $path[] = $pos;
        if (!array_key_exists($pos, $S)) {
            $response = array(
                "status" => "error",
                "message" => "Não existe caminho entre os dois locais."
            );
            break;
        }
        $pos = $S[$pos][0];
    }

    if (!isset($response)) {
        $path[] = $start;
        $path = array_reverse($path);

        // Build descriptions
        $guide = "";
        $how_to = "";
        $from = $to = NULL;

        $pairs = array();
        foreach ($path as $loc) {
            if ($from == NULL) {
                $from = $loc;
            } else {
                $to = $loc;

                $sql = "SELECT description
                        FROM connections
                        WHERE id_start = ? AND id_end = ?";
                $stmt = mysqli_prepare($connection, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $from, $to);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) == 1) {
                    $row = mysqli_fetch_array($result);
                    $description = $row["description"];
                }

                $how_to .= " " . $description;

                $guide .= "Go from \"" . $easy_locations[$from] . "\" to \"" . $easy_locations[$to] . "\" and <br />";
                $guide .= "";


                $pairs[] = array($from, $to);

                $from = $to;
            }
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Localização@UBI - Rotas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">

    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript">
    </script>

    <link rel="stylesheet" href="styles/route.css" type="text/css" />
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
                        echo "<a href=\"location.php?browse=" . $row["id"] . "\"><span>&#8594;   " . $row["name"] . "</span></a>";
                        echo "<p style=\"display: none;\">" . $row["description"] . "</p>";
                        echo "</li>";
                    }
                }
                ?>
            </ul>
        </div>
    </div>

    <div class="content">
        <h2>Rota de "<?php echo $easy_locations[$start] ?>" para "<?php echo $easy_locations[$end] ?>"</h2>
        <hr>

        <?php
        if (!isset($response)) {
            foreach ($pairs as $pair) {
                $sql = "SELECT *
                    FROM connections
                    WHERE id_start = ? AND id_end = ?";
                $stmt = mysqli_prepare($connection, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $pair[0], $pair[1]);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) == 1) {
                    $row = mysqli_fetch_array($result);
                    $description = $row["description"];
                    $distance = $row["distance"];
                }

                $sql = "SELECT *
                    FROM uploads_connections
                    WHERE id_start = ? AND id_end = ?";
                $stmt = mysqli_prepare($connection, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $pair[0], $pair[1]);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $result = mysqli_fetch_all($result, MYSQLI_ASSOC);

                $uploads = array();
        ?>
                <div class="pair">
                    <p><?= $description ?></p>
                    <p><?= $distance ?> metros</p>
                    <div class="holder">
                        <?php foreach ($result as $upload) { ?>
                            <div class="responsive">
                                <div class="gallery">
                                    <a target="_blank" href="uploads/connections/<?= $upload["upload_name"] ?>">
                                        <img src="uploads/connections/<?= $upload["upload_name"] ?>" width="600" height="400">
                                    </a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php }
        } else { ?>
            <div class="pair">
                <p><?= $response["message"] ?></p>
            </div>
        <?php } ?>
    </div>

</body>

<script>
    $(document).ready(function() {
        /*************************** Accordion script ***************************/
        //$('.accordion-content').hide();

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