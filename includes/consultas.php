<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/funcoes.php';

function buscar_usuario_por_email(PDO $pdo, string $email): ?array
{
    $consulta = $pdo->prepare('SELECT id, nome, email, perfil, senha_hash FROM usuarios WHERE email = :email LIMIT 1');
    $consulta->execute([':email' => $email]);
    $usuario = $consulta->fetch();

    return $usuario === false ? null : $usuario;
}

function email_em_uso(PDO $pdo, string $email): bool
{
    $consulta = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = :email LIMIT 1');
    $consulta->execute([':email' => $email]);

    return $consulta->fetchColumn() !== false;
}

function listar_usuarios(): array
{
    $consulta = conexao()->prepare(
        'SELECT u.id, u.nome, u.email, u.perfil, u.criado_em,
                COUNT(DISTINCT m.id) AS total_materias,
                COUNT(q.id) AS total_questoes
         FROM usuarios u
         LEFT JOIN materias m ON m.usuario_id = u.id
         LEFT JOIN questoes q ON q.materia_id = m.id
         GROUP BY u.id, u.nome, u.email, u.perfil, u.criado_em
         ORDER BY u.criado_em DESC, u.id DESC'
    );
    $consulta->execute();

    $usuarios = [];
    foreach ($consulta->fetchAll() as $linha) {
        $usuarios[] = [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'email' => $linha['email'],
            'perfil' => $linha['perfil'],
            'total_materias' => (int) $linha['total_materias'],
            'total_questoes' => (int) $linha['total_questoes'],
            'cadastro' => formatar_data_completa($linha['criado_em']),
        ];
    }

    return $usuarios;
}

function buscar_materias(int $usuario_id): array
{
    $consulta = conexao()->prepare(
        'SELECT id, nome FROM materias WHERE usuario_id = :usuario_id ORDER BY nome'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    return $consulta->fetchAll();
}

function materia_do_usuario(int $usuario_id, int $materia_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT id, nome FROM materias WHERE id = :materia_id AND usuario_id = :usuario_id LIMIT 1'
    );
    $consulta->execute([
        ':materia_id' => $materia_id,
        ':usuario_id' => $usuario_id,
    ]);
    $materia = $consulta->fetch();

    return $materia === false ? null : $materia;
}

function montar_where(int $usuario_id, array $filtros, bool $aplicar_materia = true): array
{
    $condicoes = ['m.usuario_id = :usuario_id'];
    $parametros = [':usuario_id' => $usuario_id];

    if ($aplicar_materia && (int) $filtros['materia'] > 0) {
        $condicoes[] = 'm.id = :materia_id';
        $parametros[':materia_id'] = (int) $filtros['materia'];
    }

    $periodo = condicao_periodo($filtros['periodo']);
    if ($periodo !== null) {
        $condicoes[] = $periodo;
    }

    return ['WHERE ' . implode(' AND ', $condicoes), $parametros];
}

function buscar_questoes(int $usuario_id, array $filtros): array
{
    [$where, $parametros] = montar_where($usuario_id, $filtros);

    $ordem = $filtros['ordem'] === 'antigas' ? 'ASC' : 'DESC';

    $consulta = conexao()->prepare(
        'SELECT q.id, q.assunto, q.acertou, q.criado_em, m.id AS materia_id, m.nome AS materia
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         ' . $where . '
         ORDER BY q.criado_em ' . $ordem . ', q.id ' . $ordem
    );
    $consulta->execute($parametros);

    return array_map(static function (array $questao): array {
        return [
            'id' => (int) $questao['id'],
            'materia_id' => (int) $questao['materia_id'],
            'materia' => $questao['materia'],
            'assunto' => $questao['assunto'],
            'acertou' => (bool) $questao['acertou'],
            'data' => formatar_data($questao['criado_em']),
            'data_iso' => date('Y-m-d', strtotime($questao['criado_em'])),
        ];
    }, $consulta->fetchAll());
}

function estatisticas_gerais(int $usuario_id, array $filtros): array
{
    [$where, $parametros] = montar_where($usuario_id, $filtros);

    $consulta = conexao()->prepare(
        'SELECT COUNT(*) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         ' . $where
    );
    $consulta->execute($parametros);
    $linha = $consulta->fetch();

    $total = (int) $linha['total'];
    $acertos = (int) $linha['acertos'];
    $erros = $total - $acertos;

    return [
        'total' => $total,
        'acertos' => $acertos,
        'erros' => $erros,
        'percentual' => percentual($acertos, $total),
    ];
}

function estatisticas_por_materia(int $usuario_id, string $periodo): array
{
    $periodo_sql = condicao_periodo($periodo);
    $condicao_join = 'q.materia_id = m.id';

    if ($periodo_sql !== null) {
        $condicao_join .= ' AND ' . $periodo_sql;
    }

    $consulta = conexao()->prepare(
        'SELECT m.id, m.nome, COUNT(q.id) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM materias m
         LEFT JOIN questoes q ON ' . $condicao_join . '
         WHERE m.usuario_id = :usuario_id
         GROUP BY m.id, m.nome
         ORDER BY m.nome'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    return array_map(static function (array $linha): array {
        $total = (int) $linha['total'];
        $acertos = (int) $linha['acertos'];

        return [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'total' => $total,
            'acertos' => $acertos,
            'erros' => $total - $acertos,
            'percentual' => percentual($acertos, $total),
        ];
    }, $consulta->fetchAll());
}

function estatisticas_por_assunto(int $usuario_id, array $filtros): array
{
    [$where, $parametros] = montar_where($usuario_id, $filtros);

    $consulta = conexao()->prepare(
        'SELECT m.id AS materia_id, m.nome AS materia, q.assunto,
                COUNT(*) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         ' . $where . '
         GROUP BY m.id, m.nome, q.assunto
         ORDER BY m.nome, q.assunto'
    );
    $consulta->execute($parametros);

    $materias = [];
    foreach ($consulta->fetchAll() as $linha) {
        $materia_id = (int) $linha['materia_id'];

        if (!isset($materias[$materia_id])) {
            $materias[$materia_id] = [
                'materia_id' => $materia_id,
                'materia' => $linha['materia'],
                'total' => 0,
                'acertos' => 0,
                'assuntos' => [],
            ];
        }

        $total = (int) $linha['total'];
        $acertos = (int) $linha['acertos'];

        $materias[$materia_id]['total'] += $total;
        $materias[$materia_id]['acertos'] += $acertos;
        $materias[$materia_id]['assuntos'][] = [
            'assunto' => $linha['assunto'],
            'total' => $total,
            'acertos' => $acertos,
            'percentual' => percentual($acertos, $total),
        ];
    }

    return array_values($materias);
}

function total_questoes_usuario(int $usuario_id): int
{
    $consulta = conexao()->prepare(
        'SELECT COUNT(*)
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         WHERE m.usuario_id = :usuario_id'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    return (int) $consulta->fetchColumn();
}

function materias_com_resumo(int $usuario_id): array
{
    $pdo = conexao();

    $consulta = $pdo->prepare(
        'SELECT m.id, m.nome, COUNT(q.id) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM materias m
         LEFT JOIN questoes q ON q.materia_id = m.id
         WHERE m.usuario_id = :usuario_id
         GROUP BY m.id, m.nome
         ORDER BY m.nome'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    $materias = [];
    foreach ($consulta->fetchAll() as $linha) {
        $total = (int) $linha['total'];
        $acertos = (int) $linha['acertos'];

        $materias[(int) $linha['id']] = [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'total' => $total,
            'acertos' => $acertos,
            'erros' => $total - $acertos,
            'percentual' => percentual($acertos, $total),
            'previa' => [],
            'conteudos' => [],
        ];
    }

    $consulta = $pdo->prepare(
        'SELECT q.id, q.materia_id, q.assunto, q.acertou, q.criado_em
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         WHERE m.usuario_id = :usuario_id
         ORDER BY q.criado_em DESC, q.id DESC'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    foreach ($consulta->fetchAll() as $linha) {
        $materia_id = (int) $linha['materia_id'];

        if (!isset($materias[$materia_id])) {
            continue;
        }

        $materias[$materia_id]['conteudos'][] = [
            'id' => (int) $linha['id'],
            'assunto' => $linha['assunto'],
            'acertou' => (bool) $linha['acertou'],
            'data' => formatar_data($linha['criado_em']),
        ];

        if (!in_array($linha['assunto'], $materias[$materia_id]['previa'], true)) {
            $materias[$materia_id]['previa'][] = $linha['assunto'];
        }
    }

    foreach ($materias as &$materia) {
        $materia['previa'] = array_slice($materia['previa'], 0, 3);
    }
    unset($materia);

    return array_values($materias);
}

function contar_questoes_materia(int $usuario_id, int $materia_id): int
{
    $consulta = conexao()->prepare(
        'SELECT COUNT(q.id)
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         WHERE m.id = :materia_id AND m.usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':materia_id' => $materia_id,
        ':usuario_id' => $usuario_id,
    ]);

    return (int) $consulta->fetchColumn();
}

function excluir_materia(int $usuario_id, int $materia_id): bool
{
    $consulta = conexao()->prepare(
        'DELETE FROM materias WHERE id = :materia_id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':materia_id' => $materia_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function excluir_questao(int $usuario_id, int $questao_id): bool
{
    $consulta = conexao()->prepare(
        'DELETE q
         FROM questoes q
         JOIN materias m ON m.id = q.materia_id
         WHERE q.id = :questao_id AND m.usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':questao_id' => $questao_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}
