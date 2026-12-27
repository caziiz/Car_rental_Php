<?php
// Switch between light and dark mode, remembered in a cookie for 30 days
$theme = ($_COOKIE['theme'] ?? '') === 'dark' ? 'light' : 'dark';
setcookie('theme', $theme, time() + 60 * 60 * 24 * 30, '/');

// Go back to the same page (only pages of this project are allowed)
$back = $_GET['back'] ?? '';
if (!preg_match('/^[a-z_]+\.php(\?[^\r\n]*)?$/', $back)) {
    $back = 'login.php';
}
header("Location: $back");
exit;