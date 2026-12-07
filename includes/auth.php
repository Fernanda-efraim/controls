<?php
require_once __DIR__ . '/funcoes.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function usuario_logado(): bool
{
    return isset($_SESSION['usuario']['id']);
}

function usuario_atual(): array
{
    return $_SESSION['usuario'] ?? [];
}

function usuario_id(): int
{
    return (int) ($_SESSION['usuario']['id'] ?? 0);
}

function require_login(): void
{
    if (!usuario_logado()) {
        definir_flash('aviso', 'Faça login para continuar.');
        redirecionar('login.php');
    }
}

function usuario_admin(): bool
{
    return usuario_logado() && (usuario_atual()['perfil'] ?? '') === 'admin';
}

function require_admin(): void
{
    require_login();

    if (!usuario_admin()) {
        definir_flash('erro', 'Acesso restrito a administradores.');
        redirecionar('dashboard.php');
    }
}

function exigir_login_api(): void
{
    if (!usuario_logado()) {
        responder_json(['erro' => 'Não autenticado.'], 401);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_valido(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function entrar_usuario(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int) $usuario['id'],
        'nome' => (string) $usuario['nome'],
        'email' => (string) $usuario['email'],
        'perfil' => (string) ($usuario['perfil'] ?? 'aluno'),
    ];
}

function sair_usuario(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametros['path'],
            $parametros['domain'],
            $parametros['secure'],
            $parametros['httponly']
        );
    }

    session_destroy();
}
