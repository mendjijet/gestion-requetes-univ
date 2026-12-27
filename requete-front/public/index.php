<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';

Auth::start();

if (!Auth::isLogged()) {
    redirect('/login.php');
}
if (Auth::mustChangePassword()) {
    redirect('/change-password.php');
}
redirect('/dashboard.php');