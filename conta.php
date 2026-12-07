<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$usuario = buscar_usuario_por_id($usuario_id);

if ($usuario === null) {
    sair_usuario();
    redirecionar('login.php');
}

$erros = [];
$valores = [
    'nome' => $usuario['nome'],
    'email' => $usuario['email'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $acao = valor_post('acao');

        if ($acao === 'perfil') {
            $valores = [
                'nome' => valor_post('nome'),
                'email' => valor_post('email'),
            ];

            $tamanho_nome = mb_strlen($valores['nome'], 'UTF-8');
            if ($valores['nome'] === '') {
                $erros['nome'] = 'Informe seu nome.';
            } elseif ($tamanho_nome < 2 || $tamanho_nome > 100) {
                $erros['nome'] = 'O nome deve ter entre 2 e 100 caracteres.';
            }

            if ($valores['email'] === '') {
                $erros['email'] = 'Informe seu email.';
            } elseif (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
                $erros['email'] = 'Informe um email válido.';
            } elseif (email_em_uso_por_outro(conexao(), $valores['email'], $usuario_id)) {
                $erros['email'] = 'Este email já está em uso por outra conta.';
            }

            if ($erros === []) {
                try {
                    atualizar_usuario($usuario_id, $valores['nome'], $valores['email']);
                    $_SESSION['usuario']['nome'] = $valores['nome'];
                    $_SESSION['usuario']['email'] = $valores['email'];

                    definir_flash('sucesso', 'Dados da conta atualizados.');
                    redirecionar('conta.php');
                } catch (PDOException $excecao) {
                    error_log('EnemFlow: falha ao atualizar conta: ' . $excecao->getMessage());

                    if ($excecao->getCode() === '23000') {
                        $erros['email'] = 'Este email já está em uso por outra conta.';
                    } else {
                        $erros['perfil'] = 'Não foi possível atualizar a conta. Tente novamente.';
                    }
                }
            }
        } elseif ($acao === 'senha') {
            $senha_atual = valor_post('senha_atual');
            $nova_senha = valor_post('nova_senha');
            $confirmar_senha = valor_post('confirmar_senha');

            if ($senha_atual === '') {
                $erros['senha_atual'] = 'Informe sua senha atual.';
            } elseif (!password_verify($senha_atual, $usuario['senha_hash'])) {
                $erros['senha_atual'] = 'A senha atual está incorreta.';
            }

            if ($nova_senha === '') {
                $erros['nova_senha'] = 'Informe a nova senha.';
            } elseif (strlen($nova_senha) < 6) {
                $erros['nova_senha'] = 'A nova senha deve ter pelo menos 6 caracteres.';
            }

            if ($confirmar_senha === '') {
                $erros['confirmar_senha'] = 'Confirme a nova senha.';
            } elseif ($nova_senha !== $confirmar_senha) {
                $erros['confirmar_senha'] = 'As senhas não coincidem.';
            }

            if ($erros === []) {
                atualizar_senha_usuario($usuario_id, password_hash($nova_senha, PASSWORD_DEFAULT));
                session_regenerate_id(true);

                definir_flash('sucesso', 'Senha atualizada.');
                redirecionar('conta.php');
            }
        } elseif ($acao === 'excluir') {
            $senha_confirmacao = valor_post('senha_confirmacao');

            if (!isset($_POST['confirmar_exclusao'])) {
                $erros['exclusao'] = 'Marque a confirmação para excluir a conta.';
            }

            if ($senha_confirmacao === '') {
                $erros['senha_confirmacao'] = 'Informe sua senha para confirmar.';
            } elseif (!password_verify($senha_confirmacao, $usuario['senha_hash'])) {
                $erros['senha_confirmacao'] = 'Senha incorreta.';
            }

            if ($erros === []) {
                if (excluir_usuario($usuario_id)) {
                    sair_usuario();
                    redirecionar('login.php?conta=excluida');
                }

                $erros['exclusao'] = 'Não foi possível excluir a conta. Tente novamente.';
            }
        }
    }
}

$titulo = 'Minha conta';
$pagina = 'conta';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div class="cabecalho-pagina">
        <div>
            <h1>Minha conta</h1>
            <p class="texto-apoio">Atualize seus dados, troque a senha ou exclua a conta.</p>
        </div>
        <span class="selo <?= $usuario['perfil'] === 'admin' ? 'selo-azul' : 'selo-neutro' ?>">
            <?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Aluno' ?>
        </span>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <div class="conta-grade">
        <section class="card painel-formulario" aria-labelledby="titulo-dados-conta">
            <h2 id="titulo-dados-conta">Dados da conta</h2>
            <p class="texto-apoio">Cadastro em <?= e(formatar_data_completa($usuario['criado_em'])) ?>.</p>

            <?php if (isset($erros['perfil'])): ?>
                <div class="alert alerta-erro" role="alert"><?= e($erros['perfil']) ?></div>
            <?php endif; ?>

            <form method="post" action="conta.php" data-validar="perfil" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="perfil">

                <div class="campo">
                    <label class="label-text" for="nome">Nome</label>
                    <input class="input<?= isset($erros['nome']) ? ' campo-invalido' : '' ?>" type="text" id="nome" name="nome" value="<?= e($valores['nome']) ?>" maxlength="100" autocomplete="name" required>
                    <p class="erro-campo" id="erro-nome" role="alert"<?= isset($erros['nome']) ? '' : ' hidden' ?>><?= e($erros['nome'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="email">Email</label>
                    <input class="input<?= isset($erros['email']) ? ' campo-invalido' : '' ?>" type="email" id="email" name="email" value="<?= e($valores['email']) ?>" autocomplete="email" inputmode="email" required>
                    <p class="erro-campo" id="erro-email" role="alert"<?= isset($erros['email']) ? '' : ' hidden' ?>><?= e($erros['email'] ?? '') ?></p>
                </div>

                <button class="btn btn-primary" type="submit" data-texto-carregando="Salvando...">Salvar dados</button>
            </form>
        </section>

        <section class="card painel-formulario" aria-labelledby="titulo-senha">
            <h2 id="titulo-senha">Trocar senha</h2>
            <p class="texto-apoio">Confirme a senha atual antes de definir uma nova.</p>

            <form method="post" action="conta.php" data-validar="senha" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="senha">

                <div class="campo">
                    <label class="label-text" for="senha_atual">Senha atual</label>
                    <div class="campo-senha">
                        <input class="input<?= isset($erros['senha_atual']) ? ' campo-invalido' : '' ?>" type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
                        <button class="btn-senha" type="button" data-alternar-senha="senha_atual" aria-pressed="false">Mostrar</button>
                    </div>
                    <p class="erro-campo" id="erro-senha-atual" role="alert"<?= isset($erros['senha_atual']) ? '' : ' hidden' ?>><?= e($erros['senha_atual'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="nova_senha">Nova senha</label>
                    <div class="campo-senha">
                        <input class="input<?= isset($erros['nova_senha']) ? ' campo-invalido' : '' ?>" type="password" id="nova_senha" name="nova_senha" autocomplete="new-password" minlength="6" required>
                        <button class="btn-senha" type="button" data-alternar-senha="nova_senha" aria-pressed="false">Mostrar</button>
                    </div>
                    <p class="dica-campo" id="dica-nova-senha">Mínimo de 6 caracteres.</p>
                    <p class="erro-campo" id="erro-nova-senha" role="alert"<?= isset($erros['nova_senha']) ? '' : ' hidden' ?>><?= e($erros['nova_senha'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="confirmar_senha">Confirmar nova senha</label>
                    <div class="campo-senha">
                        <input class="input<?= isset($erros['confirmar_senha']) ? ' campo-invalido' : '' ?>" type="password" id="confirmar_senha" name="confirmar_senha" autocomplete="new-password" minlength="6" required>
                        <button class="btn-senha" type="button" data-alternar-senha="confirmar_senha" aria-pressed="false">Mostrar</button>
                    </div>
                    <p class="erro-campo" id="erro-confirmar-senha" role="alert"<?= isset($erros['confirmar_senha']) ? '' : ' hidden' ?>><?= e($erros['confirmar_senha'] ?? '') ?></p>
                </div>

                <button class="btn btn-primary" type="submit" data-texto-carregando="Atualizando...">Atualizar senha</button>
            </form>
        </section>
    </div>

    <section class="card zona-perigo" aria-labelledby="titulo-excluir-conta">
        <h2 id="titulo-excluir-conta">Excluir conta</h2>
        <p class="texto-apoio">
            A exclusão remove permanentemente seus planos, cronogramas, questões e redações.
            Não é possível desfazer.
        </p>

        <?php if (isset($erros['exclusao'])): ?>
            <div class="alert alerta-erro" role="alert"><?= e($erros['exclusao']) ?></div>
        <?php endif; ?>

        <form method="post" action="conta.php" data-confirm="Excluir sua conta e todos os seus dados? Essa ação não pode ser desfeita.">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="excluir">

            <div class="campo">
                <label class="label-text" for="senha_confirmacao">Senha atual</label>
                <input class="input<?= isset($erros['senha_confirmacao']) ? ' campo-invalido' : '' ?>" type="password" id="senha_confirmacao" name="senha_confirmacao" autocomplete="current-password" required>
                <p class="erro-campo" id="erro-senha-confirmacao" role="alert"<?= isset($erros['senha_confirmacao']) ? '' : ' hidden' ?>><?= e($erros['senha_confirmacao'] ?? '') ?></p>
            </div>

            <label class="opcao-confirmacao">
                <input type="checkbox" name="confirmar_exclusao" value="1" required>
                <span>Entendo que meus dados serão apagados definitivamente.</span>
            </label>

            <button class="btn btn-perigo" type="submit">Excluir minha conta</button>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
