<?php
date_default_timezone_set('America/Sao_Paulo');

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

function definir_flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = [
        'tipo' => $tipo,
        'mensagem' => $mensagem,
    ];
}

function pegar_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function renderizar_flash(): void
{
    $flash = pegar_flash();

    if ($flash === null) {
        return;
    }

    $classes = [
        'sucesso' => 'alerta-sucesso',
        'info' => 'alerta-info',
        'aviso' => 'alerta-aviso',
        'erro' => 'alerta-erro',
    ];

    $classe = $classes[$flash['tipo']] ?? 'alerta-info';
    $papel = $flash['tipo'] === 'erro' ? 'alert' : 'status';

    echo '<div class="alert ' . $classe . '" role="' . $papel . '" aria-live="polite">'
        . e($flash['mensagem'])
        . '</div>';
}

function percentual(int $acertos, int $total): int
{
    if ($total <= 0) {
        return 0;
    }

    return (int) round($acertos * 100 / $total);
}

function formatar_data(string $data): string
{
    $timestamp = strtotime($data);

    return $timestamp === false ? '' : date('d/m', $timestamp);
}

function formatar_data_completa(string $data): string
{
    $timestamp = strtotime($data);

    return $timestamp === false ? '' : date('d/m/Y', $timestamp);
}

function valor_post(string $campo): string
{
    return is_string($_POST[$campo] ?? null) ? trim($_POST[$campo]) : '';
}

function filtros_questoes(array $origem): array
{
    $materia = filter_var($origem['materia'] ?? 0, FILTER_VALIDATE_INT, [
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
        'materia' => $materia === false ? 0 : (int) $materia,
        'periodo' => $periodo,
        'ordem' => $ordem,
    ];
}

function condicao_periodo(string $periodo): ?string
{
    return match ($periodo) {
        '7dias' => 'q.criado_em >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)',
        'mes' => 'q.criado_em >= DATE_FORMAT(CURDATE(), "%Y-%m-01")',
        default => null,
    };
}

function texto_plural(int $quantidade, string $singular, string $plural): string
{
    return $quantidade === 1 ? $singular : $plural;
}

function mensagem_confirmacao_materia(string $nome, int $quantidade): string
{
    if ($quantidade === 0) {
        return "Excluir '" . $nome . "'? Nenhuma questão está vinculada.";
    }

    if ($quantidade === 1) {
        return "Excluir '" . $nome . "'? A 1 questão vinculada também será excluída.";
    }

    return "Excluir '" . $nome . "'? As " . $quantidade . ' questões vinculadas também serão excluídas.';
}

function responder_json(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
