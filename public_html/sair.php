<?php
require __DIR__ . '/_app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
}
redirecionar('index.php');
