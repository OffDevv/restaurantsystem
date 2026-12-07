<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username = "root";
$passwordBD = "";
$dbname = "restaurantsystem";

$conection = mysqli_connect($servername, $username, $passwordBD, $dbname);
mysqli_set_charset($conection, "utf8mb4");
