<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// cSpell:disable

// Database connection information
$db_host     = "localhost:3306";
$db_user     = "your_db_user";
$db_password = "your_secure_password";
$db_name     = "UBILocations";

// Google reCAPTCHA information
$domain = "your-domain.com";
$secret = "your_recaptcha_secret_key";

// cSpell:enable

/**
 * Connect to the database
 * 
 * @global string $db_host
 * @global string $db_user
 * @global string $db_password
 * @global string $db_name
 * 
 * @return mysqli The connection to the database
 */
function connect() {
    global $db_host, $db_user, $db_password, $db_name;

    $connection = mysqli_connect($db_host,
                                 $db_user,
                                 $db_password,
                                 $db_name);

    if (mysqli_connect_errno()) {
        printf("ERROR: %s\n", mysqli_connect_error());
        exit();
    }

    return $connection;
}

/**
 * Disconnect from the database
 * 
 * @param mysqli $connection
 * 
 * @return bool True if successful
 */
function disconnect($connection) {
    return mysqli_close($connection);
}
