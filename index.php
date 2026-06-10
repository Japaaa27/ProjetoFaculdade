<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard/dashboard.php');
} else {
    header('Location: login/login.php');
}
exit;
