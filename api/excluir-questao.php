<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';

exigir_login_api();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json(['erro' => 'Método não permitido.'], 405);
}

if (!csrf_valido($_POST['csrf'] ?? null)) {
    responder_json(['erro' => 'Sessão expirada. Recarregue a página e tente novamente.'], 403);
}

$questao_id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);

if ($questao_id === false || $questao_id <= 0) {
    responder_json(['erro' => 'Questão não encontrada.'], 404);
}

$usuario_id = usuario_id();

try {
    if (!excluir_questao($usuario_id, (int) $questao_id)) {
        responder_json(['erro' => 'Questão não encontrada.'], 404);
    }

    $filtros = filtros_questoes($_POST);

    responder_json([
        'ok' => true,
        'mensagem' => 'Questão excluída.',
        'estatisticas' => estatisticas_gerais($usuario_id, $filtros),
    ]);
} catch (Throwable $excecao) {
    error_log('EnemFlow: falha ao excluir questão: ' . $excecao->getMessage());
    responder_json(['erro' => 'Não foi possível excluir a questão. Tente novamente.'], 500);
}
