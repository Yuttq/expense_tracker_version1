<?php
require 'db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserCurrency() {
    if (isLoggedIn() && isset($_SESSION['currency'])) {
        return $_SESSION['currency'];
    }
    return 'USD';
}

function getCurrencySymbol() {
    $currency = getUserCurrency();
    return $currency === 'PHP' ? '₱' : '$';
}
?>