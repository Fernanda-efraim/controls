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

function buscar_usuario_por_id(int $usuario_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT id, nome, email, perfil, senha_hash, criado_em FROM usuarios WHERE id = :id LIMIT 1'
    );
    $consulta->execute([':id' => $usuario_id]);
    $usuario = $consulta->fetch();

    return $usuario === false ? null : $usuario;
}

function email_em_uso(PDO $pdo, string $email): bool
{
    $consulta = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = :email LIMIT 1');
    $consulta->execute([':email' => $email]);

    return $consulta->fetchColumn() !== false;
}

function email_em_uso_por_outro(PDO $pdo, string $email, int $usuario_id): bool
{
    $consulta = $pdo->prepare(
        'SELECT 1 FROM usuarios WHERE email = :email AND id <> :usuario_id LIMIT 1'
    );
    $consulta->execute([
        ':email' => $email,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->fetchColumn() !== false;
}

function atualizar_usuario(int $usuario_id, string $nome, string $email): bool
{
    $consulta = conexao()->prepare(
        'UPDATE usuarios SET nome = :nome, email = :email WHERE id = :id'
    );
    $consulta->execute([
        ':nome' => $nome,
        ':email' => $email,
        ':id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function atualizar_senha_usuario(int $usuario_id, string $senha_hash): bool
{
    $consulta = conexao()->prepare(
        'UPDATE usuarios SET senha_hash = :senha_hash WHERE id = :id'
    );
    $consulta->execute([
        ':senha_hash' => $senha_hash,
        ':id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function excluir_usuario(int $usuario_id): bool
{
    $consulta = conexao()->prepare('DELETE FROM usuarios WHERE id = :id');
    $consulta->execute([':id' => $usuario_id]);

    return $consulta->rowCount() > 0;
}

function listar_usuarios(): array
{
    $consulta = conexao()->query(
        'SELECT u.id, u.nome, u.email, u.perfil, u.criado_em,
                (SELECT COUNT(*) FROM planos_estudos p WHERE p.usuario_id = u.id) AS total_planos,
                (SELECT COUNT(*) FROM questoes q WHERE q.usuario_id = u.id) AS total_questoes,
                (SELECT COUNT(*) FROM redacoes r WHERE r.usuario_id = u.id) AS total_redacoes
         FROM usuarios u
         ORDER BY u.criado_em DESC, u.id DESC'
    );

    $usuarios = [];
    foreach ($consulta->fetchAll() as $linha) {
        $usuarios[] = [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'email' => $linha['email'],
            'perfil' => $linha['perfil'],
            'total_planos' => (int) $linha['total_planos'],
            'total_questoes' => (int) $linha['total_questoes'],
            'total_redacoes' => (int) $linha['total_redacoes'],
            'cadastro' => formatar_data_completa($linha['criado_em']),
        ];
    }

    return $usuarios;
}

function listar_areas(): array
{
    $consulta = conexao()->query(
        'SELECT id, nome, descricao FROM areas_enem ORDER BY nome'
    );

    return array_map(static function (array $linha): array {
        return [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'descricao' => $linha['descricao'],
        ];
    }, $consulta->fetchAll());
}

function area_por_id(int $area_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT id, nome, descricao FROM areas_enem WHERE id = :id LIMIT 1'
    );
    $consulta->execute([':id' => $area_id]);
    $area = $consulta->fetch();

    return $area === false ? null : [
        'id' => (int) $area['id'],
        'nome' => $area['nome'],
        'descricao' => $area['descricao'],
    ];
}

function listar_edicoes(): array
{
    $consulta = conexao()->query(
        'SELECT id, ano, nome, data_prova FROM edicoes_enem ORDER BY ano DESC, nome DESC'
    );

    return array_map(static function (array $linha): array {
        return [
            'id' => (int) $linha['id'],
            'ano' => (int) $linha['ano'],
            'nome' => $linha['nome'],
            'data_prova' => $linha['data_prova'],
        ];
    }, $consulta->fetchAll());
}

function edicao_por_id(int $edicao_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT id, ano, nome, data_prova FROM edicoes_enem WHERE id = :id LIMIT 1'
    );
    $consulta->execute([':id' => $edicao_id]);
    $edicao = $consulta->fetch();

    return $edicao === false ? null : [
        'id' => (int) $edicao['id'],
        'ano' => (int) $edicao['ano'],
        'nome' => $edicao['nome'],
        'data_prova' => $edicao['data_prova'],
    ];
}

function filtros_questoes(array $origem): array
{
    $area = filter_var($origem['area'] ?? 0, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0],
    ]);

    $periodo = (string) ($origem['periodo'] ?? 'tudo');
    if (!in_array($periodo, ['7dias', 'mes', 'tudo'], true)) {
        $periodo = 'tudo';
    }

    $ordem = (string) ($origem['ordem'] ?? 'recentes');
    if (!in_array($ordem, ['recentes', 'antigas'], true)) {
        $ordem = 'recentes';
    }

    return [
        'area' => $area === false ? 0 : (int) $area,
        'periodo' => $periodo,
        'ordem' => $ordem,
    ];
}

function montar_where(int $usuario_id, array $filtros, bool $aplicar_area = true): array
{
    $condicoes = ['q.usuario_id = :usuario_id'];
    $parametros = [':usuario_id' => $usuario_id];

    if ($aplicar_area && (int) $filtros['area'] > 0) {
        $condicoes[] = 'q.area_id = :area_id';
        $parametros[':area_id'] = (int) $filtros['area'];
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
        'SELECT q.id, q.assunto, q.acertou, q.data_registro, q.edicao_id,
                a.id AS area_id, a.nome AS area,
                e.ano AS edicao_ano, e.nome AS edicao
         FROM questoes q
         JOIN areas_enem a ON a.id = q.area_id
         LEFT JOIN edicoes_enem e ON e.id = q.edicao_id
         ' . $where . '
         ORDER BY q.data_registro ' . $ordem . ', q.id ' . $ordem
    );
    $consulta->execute($parametros);

    return array_map(static function (array $questao): array {
        return [
            'id' => (int) $questao['id'],
            'area_id' => (int) $questao['area_id'],
            'area' => $questao['area'],
            'edicao_id' => $questao['edicao_id'] === null ? null : (int) $questao['edicao_id'],
            'edicao' => $questao['edicao'],
            'edicao_ano' => $questao['edicao_ano'] === null ? null : (int) $questao['edicao_ano'],
            'assunto' => $questao['assunto'],
            'acertou' => (bool) $questao['acertou'],
            'data' => formatar_data($questao['data_registro']),
            'data_iso' => date('Y-m-d', strtotime($questao['data_registro'])),
        ];
    }, $consulta->fetchAll());
}

function questao_do_usuario(int $usuario_id, int $questao_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT q.*, a.nome AS area, e.ano AS edicao_ano, e.nome AS edicao
         FROM questoes q
         JOIN areas_enem a ON a.id = q.area_id
         LEFT JOIN edicoes_enem e ON e.id = q.edicao_id
         WHERE q.id = :id AND q.usuario_id = :usuario_id
         LIMIT 1'
    );
    $consulta->execute([
        ':id' => $questao_id,
        ':usuario_id' => $usuario_id,
    ]);
    $questao = $consulta->fetch();

    return $questao === false ? null : $questao;
}

function criar_questao(array $dados): int
{
    $consulta = conexao()->prepare(
        'INSERT INTO questoes (
            usuario_id, area_id, edicao_id, assunto, enunciado,
            alternativa_a, alternativa_b, alternativa_c, alternativa_d, alternativa_e,
            resposta_correta, resposta_marcada, acertou, fonte, data_registro
        ) VALUES (
            :usuario_id, :area_id, :edicao_id, :assunto, :enunciado,
            :alternativa_a, :alternativa_b, :alternativa_c, :alternativa_d, :alternativa_e,
            :resposta_correta, :resposta_marcada, :acertou, :fonte, :data_registro
        )'
    );
    $consulta->execute([
        ':usuario_id' => $dados['usuario_id'],
        ':area_id' => $dados['area_id'],
        ':edicao_id' => $dados['edicao_id'] ?: null,
        ':assunto' => $dados['assunto'],
        ':enunciado' => $dados['enunciado'] !== '' ? $dados['enunciado'] : null,
        ':alternativa_a' => $dados['alternativa_a'] !== '' ? $dados['alternativa_a'] : null,
        ':alternativa_b' => $dados['alternativa_b'] !== '' ? $dados['alternativa_b'] : null,
        ':alternativa_c' => $dados['alternativa_c'] !== '' ? $dados['alternativa_c'] : null,
        ':alternativa_d' => $dados['alternativa_d'] !== '' ? $dados['alternativa_d'] : null,
        ':alternativa_e' => $dados['alternativa_e'] !== '' ? $dados['alternativa_e'] : null,
        ':resposta_correta' => $dados['resposta_correta'] !== '' ? $dados['resposta_correta'] : null,
        ':resposta_marcada' => $dados['resposta_marcada'] !== '' ? $dados['resposta_marcada'] : null,
        ':acertou' => $dados['acertou'],
        ':fonte' => $dados['fonte'] !== '' ? $dados['fonte'] : null,
        ':data_registro' => $dados['data_registro'],
    ]);

    return (int) conexao()->lastInsertId();
}

function atualizar_questao(int $usuario_id, int $questao_id, array $dados): bool
{
    $consulta = conexao()->prepare(
        'UPDATE questoes SET
            area_id = :area_id,
            edicao_id = :edicao_id,
            assunto = :assunto,
            enunciado = :enunciado,
            alternativa_a = :alternativa_a,
            alternativa_b = :alternativa_b,
            alternativa_c = :alternativa_c,
            alternativa_d = :alternativa_d,
            alternativa_e = :alternativa_e,
            resposta_correta = :resposta_correta,
            resposta_marcada = :resposta_marcada,
            acertou = :acertou,
            fonte = :fonte,
            data_registro = :data_registro
         WHERE id = :id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':area_id' => $dados['area_id'],
        ':edicao_id' => $dados['edicao_id'] ?: null,
        ':assunto' => $dados['assunto'],
        ':enunciado' => $dados['enunciado'] !== '' ? $dados['enunciado'] : null,
        ':alternativa_a' => $dados['alternativa_a'] !== '' ? $dados['alternativa_a'] : null,
        ':alternativa_b' => $dados['alternativa_b'] !== '' ? $dados['alternativa_b'] : null,
        ':alternativa_c' => $dados['alternativa_c'] !== '' ? $dados['alternativa_c'] : null,
        ':alternativa_d' => $dados['alternativa_d'] !== '' ? $dados['alternativa_d'] : null,
        ':alternativa_e' => $dados['alternativa_e'] !== '' ? $dados['alternativa_e'] : null,
        ':resposta_correta' => $dados['resposta_correta'] !== '' ? $dados['resposta_correta'] : null,
        ':resposta_marcada' => $dados['resposta_marcada'] !== '' ? $dados['resposta_marcada'] : null,
        ':acertou' => $dados['acertou'],
        ':fonte' => $dados['fonte'] !== '' ? $dados['fonte'] : null,
        ':data_registro' => $dados['data_registro'],
        ':id' => $questao_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function excluir_questao(int $usuario_id, int $questao_id): bool
{
    $consulta = conexao()->prepare(
        'DELETE FROM questoes WHERE id = :id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':id' => $questao_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function estatisticas_gerais(int $usuario_id, array $filtros): array
{
    [$where, $parametros] = montar_where($usuario_id, $filtros);

    $consulta = conexao()->prepare(
        'SELECT COUNT(*) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM questoes q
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

function estatisticas_por_area(int $usuario_id, string $periodo): array
{
    $periodo_sql = condicao_periodo($periodo);
    $condicao_join = 'q.area_id = a.id AND q.usuario_id = :usuario_id';

    if ($periodo_sql !== null) {
        $condicao_join .= ' AND ' . $periodo_sql;
    }

    $consulta = conexao()->prepare(
        'SELECT a.id, a.nome, COUNT(q.id) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM areas_enem a
         LEFT JOIN questoes q ON ' . $condicao_join . '
         GROUP BY a.id, a.nome
         ORDER BY a.nome'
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
        'SELECT a.id AS area_id, a.nome AS area, q.assunto,
                COUNT(*) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM questoes q
         JOIN areas_enem a ON a.id = q.area_id
         ' . $where . '
         GROUP BY a.id, a.nome, q.assunto
         ORDER BY a.nome, q.assunto'
    );
    $consulta->execute($parametros);

    $areas = [];
    foreach ($consulta->fetchAll() as $linha) {
        $area_id = (int) $linha['area_id'];

        if (!isset($areas[$area_id])) {
            $areas[$area_id] = [
                'area_id' => $area_id,
                'area' => $linha['area'],
                'total' => 0,
                'acertos' => 0,
                'assuntos' => [],
            ];
        }

        $total = (int) $linha['total'];
        $acertos = (int) $linha['acertos'];

        $areas[$area_id]['total'] += $total;
        $areas[$area_id]['acertos'] += $acertos;
        $areas[$area_id]['assuntos'][] = [
            'assunto' => $linha['assunto'],
            'total' => $total,
            'acertos' => $acertos,
            'percentual' => percentual($acertos, $total),
        ];
    }

    return array_values($areas);
}

function total_questoes_usuario(int $usuario_id): int
{
    $consulta = conexao()->prepare(
        'SELECT COUNT(*) FROM questoes WHERE usuario_id = :usuario_id'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    return (int) $consulta->fetchColumn();
}

function areas_com_resumo(int $usuario_id): array
{
    $pdo = conexao();

    $consulta = $pdo->prepare(
        'SELECT a.id, a.nome, a.descricao, COUNT(q.id) AS total, COALESCE(SUM(q.acertou), 0) AS acertos
         FROM areas_enem a
         LEFT JOIN questoes q ON q.area_id = a.id AND q.usuario_id = :usuario_id
         GROUP BY a.id, a.nome, a.descricao
         ORDER BY a.nome'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    $areas = [];
    foreach ($consulta->fetchAll() as $linha) {
        $total = (int) $linha['total'];
        $acertos = (int) $linha['acertos'];

        $areas[(int) $linha['id']] = [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'descricao' => $linha['descricao'],
            'total' => $total,
            'acertos' => $acertos,
            'erros' => $total - $acertos,
            'percentual' => percentual($acertos, $total),
            'previa' => [],
            'conteudos' => [],
        ];
    }

    $consulta = $pdo->prepare(
        'SELECT q.id, q.area_id, q.assunto, q.acertou, q.data_registro
         FROM questoes q
         WHERE q.usuario_id = :usuario_id
         ORDER BY q.data_registro DESC, q.id DESC'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    foreach ($consulta->fetchAll() as $linha) {
        $area_id = (int) $linha['area_id'];

        if (!isset($areas[$area_id])) {
            continue;
        }

        $areas[$area_id]['conteudos'][] = [
            'id' => (int) $linha['id'],
            'assunto' => $linha['assunto'],
            'acertou' => (bool) $linha['acertou'],
            'data' => formatar_data($linha['data_registro']),
        ];

        if (!in_array($linha['assunto'], $areas[$area_id]['previa'], true)) {
            $areas[$area_id]['previa'][] = $linha['assunto'];
        }
    }

    foreach ($areas as &$area) {
        $area['previa'] = array_slice($area['previa'], 0, 3);
    }
    unset($area);

    return array_values($areas);
}

function listar_planos(int $usuario_id): array
{
    $consulta = conexao()->prepare(
        'SELECT p.id, p.nome, p.objetivo, p.data_inicio, p.data_fim, p.status,
                e.id AS edicao_id, e.ano AS edicao_ano, e.nome AS edicao,
                COUNT(i.id) AS total_itens,
                COALESCE(SUM(i.status = "concluido"), 0) AS itens_concluidos
         FROM planos_estudos p
         JOIN edicoes_enem e ON e.id = p.edicao_id
         LEFT JOIN itens_cronograma i ON i.plano_id = p.id
         WHERE p.usuario_id = :usuario_id
         GROUP BY p.id, p.nome, p.objetivo, p.data_inicio, p.data_fim, p.status,
                  e.id, e.ano, e.nome
         ORDER BY FIELD(p.status, "ativo", "rascunho", "concluido", "arquivado"),
                  p.criado_em DESC, p.id DESC'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    return array_map(static function (array $linha): array {
        $total = (int) $linha['total_itens'];
        $concluidos = (int) $linha['itens_concluidos'];

        return [
            'id' => (int) $linha['id'],
            'nome' => $linha['nome'],
            'objetivo' => $linha['objetivo'],
            'data_inicio' => $linha['data_inicio'],
            'data_fim' => $linha['data_fim'],
            'status' => $linha['status'],
            'edicao_id' => (int) $linha['edicao_id'],
            'edicao_ano' => (int) $linha['edicao_ano'],
            'edicao' => $linha['edicao'],
            'total_itens' => $total,
            'itens_concluidos' => $concluidos,
            'percentual' => percentual($concluidos, $total),
        ];
    }, $consulta->fetchAll());
}

function plano_do_usuario(int $usuario_id, int $plano_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT p.*, e.ano AS edicao_ano, e.nome AS edicao
         FROM planos_estudos p
         JOIN edicoes_enem e ON e.id = p.edicao_id
         WHERE p.id = :id AND p.usuario_id = :usuario_id
         LIMIT 1'
    );
    $consulta->execute([
        ':id' => $plano_id,
        ':usuario_id' => $usuario_id,
    ]);
    $plano = $consulta->fetch();

    return $plano === false ? null : $plano;
}

function criar_plano(array $dados): int
{
    $consulta = conexao()->prepare(
        'INSERT INTO planos_estudos
            (usuario_id, edicao_id, nome, objetivo, data_inicio, data_fim, status)
         VALUES
            (:usuario_id, :edicao_id, :nome, :objetivo, :data_inicio, :data_fim, :status)'
    );
    $consulta->execute([
        ':usuario_id' => $dados['usuario_id'],
        ':edicao_id' => $dados['edicao_id'],
        ':nome' => $dados['nome'],
        ':objetivo' => $dados['objetivo'] !== '' ? $dados['objetivo'] : null,
        ':data_inicio' => $dados['data_inicio'],
        ':data_fim' => $dados['data_fim'] !== '' ? $dados['data_fim'] : null,
        ':status' => $dados['status'] ?? 'rascunho',
    ]);

    return (int) conexao()->lastInsertId();
}

function atualizar_status_plano(int $usuario_id, int $plano_id, string $status): bool
{
    $consulta = conexao()->prepare(
        'UPDATE planos_estudos SET status = :status WHERE id = :id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':status' => $status,
        ':id' => $plano_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function excluir_plano(int $usuario_id, int $plano_id): bool
{
    $consulta = conexao()->prepare(
        'DELETE FROM planos_estudos WHERE id = :id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':id' => $plano_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function listar_itens_cronograma(int $usuario_id, int $plano_id): array
{
    $consulta = conexao()->prepare(
        'SELECT i.id, i.plano_id, i.area_id, i.assunto, i.descricao, i.data_prevista,
                i.duracao_prevista, i.status, i.concluido_em, a.nome AS area
         FROM itens_cronograma i
         JOIN planos_estudos p ON p.id = i.plano_id
         JOIN areas_enem a ON a.id = i.area_id
         WHERE i.plano_id = :plano_id AND p.usuario_id = :usuario_id
         ORDER BY i.data_prevista, i.id'
    );
    $consulta->execute([
        ':plano_id' => $plano_id,
        ':usuario_id' => $usuario_id,
    ]);

    return array_map(static function (array $linha): array {
        return [
            'id' => (int) $linha['id'],
            'plano_id' => (int) $linha['plano_id'],
            'area_id' => (int) $linha['area_id'],
            'area' => $linha['area'],
            'assunto' => $linha['assunto'],
            'descricao' => $linha['descricao'],
            'data_prevista' => $linha['data_prevista'],
            'duracao_prevista' => $linha['duracao_prevista'] === null ? null : (int) $linha['duracao_prevista'],
            'status' => $linha['status'],
            'concluido_em' => $linha['concluido_em'],
        ];
    }, $consulta->fetchAll());
}

function item_do_usuario(int $usuario_id, int $item_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT i.*, p.status AS plano_status, p.nome AS plano_nome, a.nome AS area
         FROM itens_cronograma i
         JOIN planos_estudos p ON p.id = i.plano_id
         JOIN areas_enem a ON a.id = i.area_id
         WHERE i.id = :id AND p.usuario_id = :usuario_id
         LIMIT 1'
    );
    $consulta->execute([
        ':id' => $item_id,
        ':usuario_id' => $usuario_id,
    ]);
    $item = $consulta->fetch();

    return $item === false ? null : $item;
}

function criar_item_cronograma(array $dados): int
{
    $consulta = conexao()->prepare(
        'INSERT INTO itens_cronograma
            (plano_id, area_id, assunto, descricao, data_prevista, duracao_prevista, status)
         VALUES
            (:plano_id, :area_id, :assunto, :descricao, :data_prevista, :duracao_prevista, :status)'
    );
    $consulta->execute([
        ':plano_id' => $dados['plano_id'],
        ':area_id' => $dados['area_id'],
        ':assunto' => $dados['assunto'],
        ':descricao' => $dados['descricao'] !== '' ? $dados['descricao'] : null,
        ':data_prevista' => $dados['data_prevista'],
        ':duracao_prevista' => $dados['duracao_prevista'] !== '' ? $dados['duracao_prevista'] : null,
        ':status' => $dados['status'] ?? 'pendente',
    ]);

    return (int) conexao()->lastInsertId();
}

function atualizar_status_item(int $usuario_id, int $item_id, string $status): bool
{
    $concluido_em = $status === 'concluido' ? date('Y-m-d H:i:s') : null;

    $consulta = conexao()->prepare(
        'UPDATE itens_cronograma i
         JOIN planos_estudos p ON p.id = i.plano_id
         SET i.status = :status, i.concluido_em = :concluido_em
         WHERE i.id = :id AND p.usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':status' => $status,
        ':concluido_em' => $concluido_em,
        ':id' => $item_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function excluir_item_cronograma(int $usuario_id, int $item_id): bool
{
    $consulta = conexao()->prepare(
        'DELETE i
         FROM itens_cronograma i
         JOIN planos_estudos p ON p.id = i.plano_id
         WHERE i.id = :id AND p.usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':id' => $item_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function listar_redacoes(int $usuario_id): array
{
    $consulta = conexao()->prepare(
        'SELECT r.*, e.ano AS edicao_ano, e.nome AS edicao
         FROM redacoes r
         LEFT JOIN edicoes_enem e ON e.id = r.edicao_id
         WHERE r.usuario_id = :usuario_id
         ORDER BY r.data_registro DESC, r.id DESC'
    );
    $consulta->execute([':usuario_id' => $usuario_id]);

    return array_map(static function (array $linha): array {
        return [
            'id' => (int) $linha['id'],
            'edicao_id' => $linha['edicao_id'] === null ? null : (int) $linha['edicao_id'],
            'edicao_ano' => $linha['edicao_ano'] === null ? null : (int) $linha['edicao_ano'],
            'edicao' => $linha['edicao'],
            'tema' => $linha['tema'],
            'data_registro' => $linha['data_registro'],
            'competencia_1' => (int) $linha['competencia_1'],
            'competencia_2' => (int) $linha['competencia_2'],
            'competencia_3' => (int) $linha['competencia_3'],
            'competencia_4' => (int) $linha['competencia_4'],
            'competencia_5' => (int) $linha['competencia_5'],
            'nota_total' => (int) $linha['nota_total'],
            'feedback' => $linha['feedback'],
        ];
    }, $consulta->fetchAll());
}

function redacao_do_usuario(int $usuario_id, int $redacao_id): ?array
{
    $consulta = conexao()->prepare(
        'SELECT r.*, e.ano AS edicao_ano, e.nome AS edicao
         FROM redacoes r
         LEFT JOIN edicoes_enem e ON e.id = r.edicao_id
         WHERE r.id = :id AND r.usuario_id = :usuario_id
         LIMIT 1'
    );
    $consulta->execute([
        ':id' => $redacao_id,
        ':usuario_id' => $usuario_id,
    ]);
    $redacao = $consulta->fetch();

    return $redacao === false ? null : $redacao;
}

function criar_redacao(array $dados): int
{
    $consulta = conexao()->prepare(
        'INSERT INTO redacoes (
            usuario_id, edicao_id, tema, data_registro,
            competencia_1, competencia_2, competencia_3, competencia_4, competencia_5,
            nota_total, feedback
        ) VALUES (
            :usuario_id, :edicao_id, :tema, :data_registro,
            :competencia_1, :competencia_2, :competencia_3, :competencia_4, :competencia_5,
            :nota_total, :feedback
        )'
    );
    $consulta->execute([
        ':usuario_id' => $dados['usuario_id'],
        ':edicao_id' => $dados['edicao_id'] ?: null,
        ':tema' => $dados['tema'],
        ':data_registro' => $dados['data_registro'],
        ':competencia_1' => $dados['competencia_1'],
        ':competencia_2' => $dados['competencia_2'],
        ':competencia_3' => $dados['competencia_3'],
        ':competencia_4' => $dados['competencia_4'],
        ':competencia_5' => $dados['competencia_5'],
        ':nota_total' => $dados['nota_total'],
        ':feedback' => $dados['feedback'] !== '' ? $dados['feedback'] : null,
    ]);

    return (int) conexao()->lastInsertId();
}

function atualizar_redacao(int $usuario_id, int $redacao_id, array $dados): bool
{
    $consulta = conexao()->prepare(
        'UPDATE redacoes SET
            edicao_id = :edicao_id,
            tema = :tema,
            data_registro = :data_registro,
            competencia_1 = :competencia_1,
            competencia_2 = :competencia_2,
            competencia_3 = :competencia_3,
            competencia_4 = :competencia_4,
            competencia_5 = :competencia_5,
            nota_total = :nota_total,
            feedback = :feedback
         WHERE id = :id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':edicao_id' => $dados['edicao_id'] ?: null,
        ':tema' => $dados['tema'],
        ':data_registro' => $dados['data_registro'],
        ':competencia_1' => $dados['competencia_1'],
        ':competencia_2' => $dados['competencia_2'],
        ':competencia_3' => $dados['competencia_3'],
        ':competencia_4' => $dados['competencia_4'],
        ':competencia_5' => $dados['competencia_5'],
        ':nota_total' => $dados['nota_total'],
        ':feedback' => $dados['feedback'] !== '' ? $dados['feedback'] : null,
        ':id' => $redacao_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}

function excluir_redacao(int $usuario_id, int $redacao_id): bool
{
    $consulta = conexao()->prepare(
        'DELETE FROM redacoes WHERE id = :id AND usuario_id = :usuario_id'
    );
    $consulta->execute([
        ':id' => $redacao_id,
        ':usuario_id' => $usuario_id,
    ]);

    return $consulta->rowCount() > 0;
}
