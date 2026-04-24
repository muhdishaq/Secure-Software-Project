<?php
$pass = "admin";
$hash = '$2y$10$T1jgKWDw4UACko2wKmWVTudoIoFLOVFyLUZYPbY96TY2m/r0.uQDW';

if (password_verify($pass, $hash)) {
    echo "Password is CORRECT";
} else {
    echo "Password is WRONG";
}
?>