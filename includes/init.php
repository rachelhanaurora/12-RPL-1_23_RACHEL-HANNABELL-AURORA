<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/db.php';

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header(isSupport() ? 'Location: ../admin/index.php' : 'Location: ../user/index.php');
        exit();
    }
}

function requireSupport() {
    requireLogin();
    if (!isSupport()) {
        if (isAdmin()) {
            header('Location: ../admin/index.php');
        } else {
            header('Location: ../support/index.php');
        }
        exit();
    }
}

function requireAdminOrSupport() {
    requireLogin();
    if (!isAdminOrSupport()) {
        header('Location: ../user/index.php');
        exit();
    }
}

function requireUser() {
    requireLogin();
    if (isAdminOrSupport()) {
        header('Location: ../admin/index.php');
        exit();
    }
}
?>
