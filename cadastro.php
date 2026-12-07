<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

if (usuario_logado()) {
    redirecionar('dashboard.php');
}

$erros = [];
$nome = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim(valor_post('nome'));
    $email = trim(valor_post('email'));
    $senha = valor_post('senha');

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $tamanho_nome = mb_strlen($nome, 'UTF-8');

        if ($nome === '') {
            $erros['nome'] = 'Informe seu nome.';
        } elseif ($tamanho_nome < 2 || $tamanho_nome > 100) {
            $erros['nome'] = 'O nome deve ter entre 2 e 100 caracteres.';
        }

        if ($email === '') {
            $erros['email'] = 'Informe seu email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros['email'] = 'Informe um email válido.';
        } elseif (email_em_uso(conexao(), $email)) {
            $erros['email'] = 'Este email já está cadastrado.';
        }

        if ($senha === '') {
            $erros['senha'] = 'Informe sua senha.';
        } elseif (strlen($senha) < 6) {
            $erros['senha'] = 'A senha deve ter pelo menos 6 caracteres.';
        }

        if ($erros === []) {
            try {
                $consulta = conexao()->prepare(
                    'INSERT INTO usuarios (nome, email, senha_hash) VALUES (:nome, :email, :senha_hash)'
                );
                $consulta->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
                ]);

                definir_flash('sucesso', 'Conta criada. Faça login.');
                redirecionar('login.php');
            } catch (PDOException $excecao) {
                error_log('EnemFlow: falha no cadastro: ' . $excecao->getMessage());

                if ($excecao->getCode() === '23000') {
                    $erros['email'] = 'Este email já está cadastrado.';
                } else {
                    $erros['geral'] = 'Não foi possível criar a conta. Tente novamente.';
                }
            }
        }
    }
}

$titulo = 'Criar conta';
$auth = true;
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="acesso">
    <div class="acesso-marca">
        <span class="marca-simbolo marca-simbolo-grande" aria-hidden="true">E</span>
        <p class="acesso-nome">EnemFlow</p>
        <p class="acesso-frase">Seu desempenho no ENEM, matéria por matéria.</p>
    </div>

    <section class="card cartao-acesso" aria-labelledby="titulo-cadastro">
        <div class="card-body">
            <h1 id="titulo-cadastro" class="titulo-acesso">Criar conta</h1>
            <p class="texto-apoio">Leva menos de um minuto. Depois é só registrar suas questões.</p>

            <?php renderizar_flash(); ?>

            <?php if (isset($erros['geral'])): ?>
                <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
            <?php endif; ?>

            <form method="post" action="cadastro.php" data-validar="cadastro" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="campo">
                    <label class="label-text" for="nome">Nome</label>
                    <input
                        class="input<?= isset($erros['nome']) ? ' campo-invalido' : '' ?>"
                        type="text"
                        id="nome"
                        name="nome"
                        value="<?= e($nome) ?>"
                        autocomplete="name"
                        maxlength="100"
                        required
                        autofocus
                        aria-describedby="erro-nome"
                        <?= isset($erros['nome']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="contador-caracteres" id="contador-nome" aria-hidden="true">0/100</p>
                    <p class="erro-campo" id="erro-nome" role="alert"<?= isset($erros['nome']) ? '' : ' hidden' ?>><?= e($erros['nome'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="email">Email</label>
                    <input
                        class="input<?= isset($erros['email']) ? ' campo-invalido' : '' ?>"
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        autocomplete="email"
                        inputmode="email"
                        required
                        aria-describedby="erro-email"
                        <?= isset($erros['email']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="erro-campo" id="erro-email" role="alert"<?= isset($erros['email']) ? '' : ' hidden' ?>><?= e($erros['email'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="senha">Senha</label>
                    <div class="campo-senha">
                        <input
                            class="input<?= isset($erros['senha']) ? ' campo-invalido' : '' ?>"
                            type="password"
                            id="senha"
                            name="senha"
                            autocomplete="new-password"
                            minlength="6"
                            required
                            aria-describedby="dica-senha erro-senha"
                            <?= isset($erros['senha']) ? 'aria-invalid="true"' : '' ?>
                        >
                        <button
                            type="button"
                            class="btn-senha"
                            id="alternar-senha"
                            aria-pressed="false"
                            aria-controls="senha"
                        >Mostrar</button>
                    </div>
                    <p class="dica-campo" id="dica-senha">Mínimo de 6 caracteres.</p>
                    <p class="erro-campo" id="erro-senha" role="alert"<?= isset($erros['senha']) ? '' : ' hidden' ?>><?= e($erros['senha'] ?? '') ?></p>
                </div>

                <button class="btn btn-primary btn-bloco" type="submit" data-texto-carregando="Criando conta...">
                    Criar conta
                </button>
            </form>

            <a class="link link-central" href="login.php">Já tenho conta</a>
        </div>
    </section>

    <p class="acesso-rodape">Registre acertos e erros por matéria, sem complicação.</p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
