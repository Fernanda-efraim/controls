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

function condicao_periodo(string $periodo): ?string
{
    return match ($periodo) {
        '7dias' => 'q.data_registro >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)',
        'mes' => 'q.data_registro >= DATE_FORMAT(CURDATE(), "%Y-%m-01")',
        default => null,
    };
}

function data_valida(string $data): bool
{
    $valor = DateTime::createFromFormat('Y-m-d', $data);

    return $valor !== false && $valor->format('Y-m-d') === $data;
}

function rotulo_status_plano(string $status): string
{
    return match ($status) {
        'ativo' => 'Ativo',
        'concluido' => 'Concluído',
        'arquivado' => 'Arquivado',
        default => 'Rascunho',
    };
}

function classe_status_plano(string $status): string
{
    return match ($status) {
        'ativo' => 'selo-azul',
        'concluido' => 'selo-acerto',
        'arquivado' => 'selo-neutro',
        default => 'selo-neutro',
    };
}

function rotulo_status_item(string $status): string
{
    return match ($status) {
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
        default => 'Pendente',
    };
}

function classe_status_item(string $status): string
{
    return match ($status) {
        'concluido' => 'selo-acerto',
        'cancelado' => 'selo-erro',
        default => 'selo-azul',
    };
}

function transicoes_plano(string $status): array
{
    return match ($status) {
        'rascunho' => ['ativo'],
        'ativo' => ['concluido', 'arquivado'],
        'concluido' => ['arquivado'],
        default => [],
    };
}

function texto_plural(int $quantidade, string $singular, string $plural): string
{
    return $quantidade === 1 ? $singular : $plural;
}

function responder_json(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
