<?php
function conexao(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $arquivo = __DIR__ . '/config.php';

    if (!is_file($arquivo)) {
        http_response_code(500);
        exit('Configuração ausente: copie includes/config.example.php para includes/config.php.');
    }

    $config = require $arquivo;

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['porta'],
        $config['banco'],
        $config['charset']
    );

    try {
        $pdo = new PDO($dsn, $config['usuario'], $config['senha'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec("SET time_zone = '-03:00'");
    } catch (PDOException $excecao) {
        error_log('EnemFlow: falha na conexão com o banco: ' . $excecao->getMessage());
        http_response_code(500);

        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['erro' => 'Não foi possível acessar o banco de dados.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        exit('Não foi possível acessar o banco de dados. Verifique o MySQL e o arquivo includes/config.php.');
    }

    return $pdo;
}
