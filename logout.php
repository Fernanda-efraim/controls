<?php
require_once __DIR__ . '/includes/auth.php';

sair_usuario();
session_start();
definir_flash('info', 'Você saiu da sua conta.');
redirecionar('login.php');
