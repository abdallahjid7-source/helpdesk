<?php
require_once __DIR__ . '/includes/init.php';

if (utilisateur_connecte()) {
    rediriger(url('dashboard.php'));
} else {
    rediriger(url('auth/login.php'));
}
