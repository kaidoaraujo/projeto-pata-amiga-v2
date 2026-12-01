<?php
// sessao.php: sessão, mensagens rápidas (flash) e proteção contra CSRF.
date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Protege as páginas internas: sem login, volta para a tela de entrada.
function exigirLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: index.php');
        exit;
    }
}

// Guarda uma mensagem para ser mostrada na próxima tela (tipo: sucesso ou erro).
function mensagem($tipo, $texto) {
    $_SESSION['mensagem'] = ['tipo' => $tipo, 'texto' => $texto];
}

// Lê a mensagem guardada e já apaga, para ela aparecer uma vez só.
function pegarMensagem() {
    if (!isset($_SESSION['mensagem'])) {
        return null;
    }
    $m = $_SESSION['mensagem'];
    unset($_SESSION['mensagem']);
    return $m;
}

// Token CSRF: garante que o formulário foi enviado pelo nosso próprio site.
function tokenCsrf() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function campoCsrf() {
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function csrfValido() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
