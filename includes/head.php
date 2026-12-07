<?php
$titulo = $titulo ?? 'EnemFlow';
$pagina = $pagina ?? '';
$auth = $auth ?? false;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($titulo) ?> · EnemFlow</title>
    <link rel="stylesheet" href="assets/css/flyonui.css">
    <link rel="stylesheet" href="assets/css/estilo.css">
    <script src="assets/js/dashboard.js" defer></script>
</head>
<body class="<?= $auth ? 'pagina-auth' : 'pagina-app' ?>">
<a class="pular-conteudo" href="#conteudo">Pular para o conteúdo</a>
<?php if (!$auth): ?>
    <header class="topo">
        <div class="container topo-interno">
            <a class="marca" href="dashboard.php">
                <span class="marca-simbolo" aria-hidden="true">E</span>
                <span class="marca-nome">EnemFlow</span>
            </a>
            <nav class="navegacao" aria-label="Navegação principal">
                <a href="dashboard.php" class="<?= $pagina === 'dashboard' ? 'ativo' : '' ?>"<?= $pagina === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
                <a href="materias.php" class="<?= $pagina === 'materias' ? 'ativo' : '' ?>"<?= $pagina === 'materias' ? ' aria-current="page"' : '' ?>>Áreas</a>
                <a href="questao.php" class="link-nova"<?= $pagina === 'questao' ? ' aria-current="page"' : '' ?>>+ Nova questão</a>
                <a href="planos.php" class="<?= $pagina === 'planos' ? 'ativo' : '' ?>"<?= $pagina === 'planos' ? ' aria-current="page"' : '' ?>>Planos</a>
                <a href="redacoes.php" class="<?= $pagina === 'redacoes' ? 'ativo' : '' ?>"<?= $pagina === 'redacoes' ? ' aria-current="page"' : '' ?>>Redações</a>
                <a href="conta.php" class="<?= $pagina === 'conta' ? 'ativo' : '' ?>"<?= $pagina === 'conta' ? ' aria-current="page"' : '' ?>>Conta</a>
                <?php if (usuario_admin()): ?>
                    <a href="usuarios.php" class="<?= $pagina === 'usuarios' ? 'ativo' : '' ?>"<?= $pagina === 'usuarios' ? ' aria-current="page"' : '' ?>>Usuários</a>
                <?php endif; ?>
                <a href="logout.php" class="link-sair">Sair</a>
            </nav>
        </div>
    </header>
<?php endif; ?>
