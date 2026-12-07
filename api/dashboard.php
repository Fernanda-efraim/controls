<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';

exigir_login_api();

$usuario_id = usuario_id();
$filtros = filtros_questoes($_GET);

try {
    $registros = buscar_questoes($usuario_id, $filtros);
    $estatisticas = estatisticas_gerais($usuario_id, $filtros);
    $por_materia = estatisticas_por_materia($usuario_id, $filtros['periodo']);
    $por_assunto = estatisticas_por_assunto($usuario_id, $filtros);
    $total_geral = total_questoes_usuario($usuario_id);
    $materias = buscar_materias($usuario_id);
} catch (Throwable $excecao) {
    error_log('EnemFlow: falha ao carregar o dashboard: ' . $excecao->getMessage());
    responder_json(['erro' => 'Não foi possível carregar os dados. Tente novamente.'], 500);
}

responder_json([
    'estatisticas' => $estatisticas,
    'por_materia' => $por_materia,
    'por_assunto' => $por_assunto,
    'registros' => $registros,
    'filtros' => $filtros,
    'total_geral' => $total_geral,
    'tem_materias' => $materias !== [],
]);
