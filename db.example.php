<?php

$conn = mysqli_connect(
    "localhost",
    "YOUR_USERNAME",
    "YOUR_PASSWORD",
    "YOUR_DATABASE"
);

if (!$conn) {
    die("Database connection failed.");
}
?>