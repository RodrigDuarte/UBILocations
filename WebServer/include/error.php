<?php
    if (isset($response)) {
        if ($response["status"] == "success") {
            echo "<div class=\"response success\">" . $response["message"] . "</div>";
        } else if ($response["status"] == "warning") {
            echo "<div class=\"response warning\">" . $response["message"] . "</div>";
        } else {
            echo "<div class=\"response error\">" . $response["message"] . "</div>";
        }
    }
?>
