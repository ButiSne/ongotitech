<?php
/**
 * Ongoti Tech Self-Service Portal
 * Logout Handler
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destroy session
session_destroy();

// Redirect to home
header('Location: https://support.ongotitech.co.za/');
exit;
