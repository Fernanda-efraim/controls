(function () {
    'use strict';

    var mapaErros = {
        nome: 'erro-nome',
        email: 'erro-email',
        senha: 'erro-senha',
        area_id: 'erro-area',
        edicao_id: 'erro-edicao',
        assunto: 'erro-assunto',
        data_registro: 'erro-data-registro',
        acertou: 'erro-acertou',
        data_inicio: 'erro-data-inicio',
        data_fim: 'erro-data-fim',
        data_prevista: 'erro-data-prevista',
        duracao_prevista: 'erro-duracao',
        tema: 'erro-tema',
        competencia_1: 'erro-competencias',
        competencia_2: 'erro-competencias',
        competencia_3: 'erro-competencias',
        competencia_4: 'erro-competencias',
        competencia_5: 'erro-competencias',
        senha_atual: 'erro-senha-atual',
        nova_senha: 'erro-nova-senha',
        confirmar_senha: 'erro-confirmar-senha'
    };

    var competencias = ['competencia_1', 'competencia_2', 'competencia_3', 'competencia_4', 'competencia_5'];

    function elemento(tag, classe, texto) {
        var item = document.createElement(tag);

        if (classe) {
            item.className = classe;
        }

        if (texto !== undefined) {
            item.textContent = texto;
        }

        return item;
    }

    function tamanhoTexto(texto) {
        return Array.from(texto).length;
    }

    function emailValido(valor) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);
    }

    function dataValida(valor) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(valor)) {
            return false;
        }

        var partes = valor.split('-').map(Number);
        var data = new Date(partes[0], partes[1] - 1, partes[2]);

        return data.getFullYear() === partes[0]
            && data.getMonth() === partes[1] - 1
            && data.getDate() === partes[2];
    }

    function nomesDoErro(nome) {
        return competencias.indexOf(nome) !== -1 ? competencias : [nome];
    }

    function aplicarErro(form, nome, mensagem) {
        nomesDoErro(nome).forEach(function (campoNome) {
            form.querySelectorAll('[name="' + campoNome + '"]').forEach(function (campo) {
                campo.classList.add('campo-invalido');
                campo.setAttribute('aria-invalid', 'true');
            });
        });

        var alvo = document.getElementById(mapaErros[nome]);

        if (alvo) {
            alvo.textContent = mensagem;
            alvo.hidden = false;
        }
    }

    function limparErro(form, campo) {
        if (!campo || !campo.name || !mapaErros[campo.name]) {
            return;
        }

        nomesDoErro(campo.name).forEach(function (campoNome) {
            form.querySelectorAll('[name="' + campoNome + '"]').forEach(function (item) {
                item.classList.remove('campo-invalido');
                item.removeAttribute('aria-invalid');
            });
        });

        var alvo = document.getElementById(mapaErros[campo.name]);

        if (alvo) {
            alvo.hidden = true;
            alvo.textContent = '';
        }
    }

    function mensagemDoCampo(form, nome) {
        var tipo = form.getAttribute('data-validar');
        var campo = form.querySelector('[name="' + nome + '"]');

        if (!campo) {
            return '';
        }

        if (nome === 'nome') {
            var nomeCompleto = campo.value.trim();
            var tamanhoNome = tamanhoTexto(nomeCompleto);

            if (nomeCompleto === '') {
                return tipo === 'plano' ? 'Informe o nome do plano.' : 'Informe seu nome.';
            }

            return tamanhoNome < 2 || tamanhoNome > 100
                ? 'Use entre 2 e 100 caracteres.'
                : '';
        }

        if (nome === 'email' && (tipo === 'login' || tipo === 'cadastro' || tipo === 'perfil')) {
            var email = campo.value.trim();

            if (email === '') {
                return 'Informe seu email.';
            }

            return emailValido(email) ? '' : 'Informe um email válido.';
        }

        if (nome === 'senha' && (tipo === 'login' || tipo === 'cadastro')) {
            var senha = campo.value;

            if (senha === '') {
                return 'Informe sua senha.';
            }

            return tipo === 'cadastro' && senha.length < 6
                ? 'A senha deve ter pelo menos 6 caracteres.'
                : '';
        }

        if (nome === 'area_id') {
            return campo.value === '0' ? 'Escolha a área do ENEM.' : '';
        }

        if (nome === 'edicao_id' && tipo === 'plano') {
            return campo.value === '0' ? 'Escolha a edição do ENEM.' : '';
        }

        if (nome === 'assunto') {
            var assunto = campo.value.trim();
            var tamanhoAssunto = tamanhoTexto(assunto);

            if (assunto === '') {
                return 'Informe o assunto.';
            }

            return tamanhoAssunto < 2 || tamanhoAssunto > 100
                ? 'O assunto deve ter entre 2 e 100 caracteres.'
                : '';
        }

        if (nome === 'data_registro' || nome === 'data_prevista') {
            if (campo.value === '') {
                return 'Informe uma data.';
            }

            return dataValida(campo.value) ? '' : 'Informe uma data válida.';
        }

        if (nome === 'data_inicio') {
            if (campo.value === '') {
                return 'Informe a data de início.';
            }

            return dataValida(campo.value) ? '' : 'Informe uma data válida.';
        }

        if (nome === 'data_fim') {
            if (campo.value === '') {
                return '';
            }

            if (!dataValida(campo.value)) {
                return 'Informe uma data válida.';
            }

            var inicio = form.querySelector('[name="data_inicio"]');

            if (inicio && inicio.value !== '' && campo.value < inicio.value) {
                return 'A data final não pode ser anterior à data de início.';
            }

            return '';
        }

        if (nome === 'duracao_prevista') {
            if (campo.value === '') {
                return '';
            }

            var duracao = Number(campo.value);

            return Number.isInteger(duracao) && duracao >= 1 && duracao <= 1440
                ? ''
                : 'Informe a duração em minutos (1 a 1440).';
        }

        if (nome === 'acertou' && tipo === 'questao') {
            return form.querySelector('[name="acertou"]:checked')
                ? ''
                : 'Marque se acertou ou errou.';
        }

        if (nome === 'tema') {
            var tema = campo.value.trim();
            var tamanhoTema = tamanhoTexto(tema);

            if (tema === '') {
                return 'Informe o tema da redação.';
            }

            return tamanhoTema < 2 || tamanhoTema > 200
                ? 'O tema deve ter entre 2 e 200 caracteres.'
                : '';
        }

        if (competencias.indexOf(nome) !== -1) {
            var invalida = competencias.some(function (competencia) {
                var item = form.querySelector('[name="' + competencia + '"]');
                var valor = item ? Number(item.value) : NaN;

                return item === null
                    || item.value.trim() === ''
                    || !Number.isInteger(valor)
                    || valor < 0
                    || valor > 200;
            });

            return invalida ? 'Informe as cinco competências com notas de 0 a 200.' : '';
        }

        if (nome === 'senha_atual') {
            return campo.value === '' ? 'Informe sua senha atual.' : '';
        }

        if (nome === 'nova_senha') {
            if (campo.value === '') {
                return 'Informe a nova senha.';
            }

            return campo.value.length < 6
                ? 'A nova senha deve ter pelo menos 6 caracteres.'
                : '';
        }

        if (nome === 'confirmar_senha') {
            var novaSenha = form.querySelector('[name="nova_senha"]');

            if (campo.value === '') {
                return 'Confirme a nova senha.';
            }

            return novaSenha && campo.value === novaSenha.value
                ? ''
                : 'As senhas não coincidem.';
        }

        return '';
    }

    function camposDoFormulario(tipo) {
        if (tipo === 'cadastro') {
            return ['nome', 'email', 'senha'];
        }

        if (tipo === 'login') {
            return ['email', 'senha'];
        }

        if (tipo === 'questao') {
            return ['area_id', 'assunto', 'data_registro', 'acertou'];
        }

        if (tipo === 'plano') {
            return ['edicao_id', 'nome', 'data_inicio', 'data_fim'];
        }

        if (tipo === 'item') {
            return ['area_id', 'assunto', 'data_prevista', 'duracao_prevista'];
        }

        if (tipo === 'redacao') {
            return ['tema', 'data_registro'].concat(competencias);
        }

        if (tipo === 'perfil') {
            return ['nome', 'email'];
        }

        if (tipo === 'senha') {
            return ['senha_atual', 'nova_senha', 'confirmar_senha'];
        }

        return [];
    }

    function validarFormulario(form) {
        var erros = [];

        camposDoFormulario(form.getAttribute('data-validar')).forEach(function (nome) {
            var mensagem = mensagemDoCampo(form, nome);

            if (mensagem === '') {
                return;
            }

            aplicarErro(form, nome, mensagem);

            var campo = form.querySelector('[name="' + nome + '"]');
            if (campo) {
                erros.push(campo);
            }
        });

        return erros;
    }

    function validarCampo(form, campo) {
        if (!campo || !campo.name || !mapaErros[campo.name]) {
            return;
        }

        var mensagem = mensagemDoCampo(form, campo.name);

        if (mensagem === '') {
            limparErro(form, campo);
            return;
        }

        aplicarErro(form, campo.name, mensagem);
    }

    function configurarValidacao() {
        document.querySelectorAll('form[data-validar]').forEach(function (form) {
            form.addEventListener('submit', function (evento) {
                var erros = validarFormulario(form);

                if (erros.length > 0) {
                    evento.preventDefault();
                    erros[0].focus();
                    return;
                }

                var botao = form.querySelector('button[type="submit"]');

                if (botao && botao.dataset.textoCarregando) {
                    botao.dataset.textoOriginal = botao.textContent;
                    botao.textContent = botao.dataset.textoCarregando;
                    botao.disabled = true;
                }
            });

            form.addEventListener('input', function (evento) {
                limparErro(form, evento.target);
            });

            form.addEventListener('change', function (evento) {
                limparErro(form, evento.target);
            });

            form.addEventListener('focusout', function (evento) {
                var campo = evento.target;

                if (!campo || !campo.name || campo.disabled || campo.type === 'radio') {
                    return;
                }

                validarCampo(form, campo);
            });
        });

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('button[data-texto-original]').forEach(function (botao) {
                botao.disabled = false;
                botao.textContent = botao.dataset.textoOriginal;
            });
        });
    }

    function configurarConfirmacoes() {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (evento) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    evento.preventDefault();

                    var botao = form.querySelector('button[type="submit"]');
                    if (botao) {
                        botao.focus();
                    }
                }
            });
        });
    }

    function configurarContador(campo, contador) {
        if (!campo || !contador) {
            return;
        }

        var maximo = campo.getAttribute('maxlength');

        function atualizar() {
            var total = tamanhoTexto(campo.value);
            contador.textContent = maximo ? total + '/' + maximo : String(total);
        }

        campo.addEventListener('input', atualizar);
        atualizar();
    }

    function configurarContaDemo() {
        var botao = document.getElementById('preencher-demo');
        var email = document.getElementById('email');
        var senha = document.getElementById('senha');

        if (!botao || !email || !senha) {
            return;
        }

        botao.addEventListener('click', function () {
            email.value = 'ana@teste.com';
            senha.value = '123456';
            email.dispatchEvent(new Event('input', { bubbles: true }));
            senha.dispatchEvent(new Event('input', { bubbles: true }));

            var enviar = email.form ? email.form.querySelector('button[type="submit"]') : null;
            if (enviar) {
                enviar.focus();
            }
        });
    }

    function configurarSenhaVisivel() {
        var botao = document.getElementById('alternar-senha');
        var senha = document.getElementById('senha');

        if (!botao || !senha) {
            return;
        }

        botao.addEventListener('click', function () {
            var visivel = senha.type === 'text';
            senha.type = visivel ? 'password' : 'text';
            botao.setAttribute('aria-pressed', String(!visivel));
            botao.textContent = visivel ? 'Mostrar' : 'Ocultar';
            senha.focus();
        });
    }

    function configurarBotoesSenha() {
        document.querySelectorAll('[data-alternar-senha]').forEach(function (botao) {
            botao.addEventListener('click', function () {
                var alvo = document.getElementById(botao.getAttribute('data-alternar-senha'));

                if (!alvo) {
                    return;
                }

                var visivel = alvo.type === 'text';
                alvo.type = visivel ? 'password' : 'text';
                botao.setAttribute('aria-pressed', String(!visivel));
                botao.textContent = visivel ? 'Mostrar' : 'Ocultar';
                alvo.focus();
            });
        });
    }

    function configurarDicaSenha() {
        var senha = document.getElementById('senha');
        var dica = document.getElementById('dica-senha');

        if (!senha || !dica || !document.querySelector('form[data-validar="cadastro"]')) {
            return;
        }

        function atualizar() {
            var valida = senha.value.length >= 6;
            dica.classList.toggle('dica-ok', valida);
            dica.textContent = valida
                ? 'Senha com tamanho válido.'
                : 'Mínimo de 6 caracteres.';
        }

        senha.addEventListener('input', atualizar);
        atualizar();
    }

    function configurarDicaNovaSenha() {
        var senha = document.getElementById('nova_senha');
        var dica = document.getElementById('dica-nova-senha');

        if (!senha || !dica) {
            return;
        }

        function atualizar() {
            var valida = senha.value.length >= 6;
            dica.classList.toggle('dica-ok', valida);
            dica.textContent = valida
                ? 'Senha com tamanho válido.'
                : 'Mínimo de 6 caracteres.';
        }

        senha.addEventListener('input', atualizar);
        atualizar();
    }

    function configurarQuestao() {
        var form = document.querySelector('form[data-validar="questao"]');

        if (!form) {
            return;
        }

        var area = form.querySelector('[name="area_id"]');
        var assunto = form.querySelector('[name="assunto"]');
        var status = document.getElementById('status-resultado');
        var correta = form.querySelector('[name="resposta_correta"]');
        var marcada = form.querySelector('[name="resposta_marcada"]');

        if (area && assunto) {
            area.addEventListener('change', function () {
                if (area.value !== '0') {
                    assunto.focus();
                }
            });
        }

        function sincronizarResultado() {
            if (!correta || !marcada || correta.value === '' || marcada.value === '') {
                return;
            }

            var acertou = correta.value === marcada.value ? '1' : '0';
            var radio = form.querySelector('[name="acertou"][value="' + acertou + '"]');

            if (radio) {
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        if (correta) {
            correta.addEventListener('change', sincronizarResultado);
        }

        if (marcada) {
            marcada.addEventListener('change', sincronizarResultado);
        }

        if (status) {
            form.addEventListener('change', function (evento) {
                if (evento.target.name !== 'acertou') {
                    return;
                }

                status.textContent = evento.target.value === '1'
                    ? 'Resultado selecionado: Acertou.'
                    : 'Resultado selecionado: Errou.';
            });
        }
    }

    function configurarRedacao() {
        var form = document.querySelector('form[data-validar="redacao"]');

        if (!form) {
            return;
        }

        var previa = document.getElementById('nota-total-preview');

        if (!previa) {
            return;
        }

        function atualizar() {
            var total = competencias.reduce(function (soma, nome) {
                var campo = form.querySelector('[name="' + nome + '"]');
                var valor = campo ? Number(campo.value) : 0;

                return soma + (Number.isFinite(valor) ? valor : 0);
            }, 0);

            previa.textContent = total + ' / 1000';
        }

        form.addEventListener('input', atualizar);
        form.addEventListener('change', atualizar);
        atualizar();
    }

    var temporizadorToast = null;
    var temporizadorFechamento = null;
    var versaoToast = 0;

    function esconderToast(versao) {
        var toast = document.getElementById('toast');

        if (!toast || versao !== versaoToast) {
            return;
        }

        toast.classList.remove('visivel');

        function concluir(evento) {
            if (evento && evento.target !== toast) {
                return;
            }

            toast.removeEventListener('transitionend', concluir);

            if (versao === versaoToast) {
                toast.hidden = true;
            }
        }

        toast.addEventListener('transitionend', concluir);
        window.clearTimeout(temporizadorFechamento);
        temporizadorFechamento = window.setTimeout(concluir, 250);
    }

    function mostrarToast(mensagem) {
        var toast = document.getElementById('toast');

        if (!toast) {
            return;
        }

        versaoToast += 1;
        var versao = versaoToast;

        toast.textContent = mensagem;
        toast.hidden = false;
        toast.classList.add('visivel');

        window.clearTimeout(temporizadorToast);
        window.clearTimeout(temporizadorFechamento);
        temporizadorToast = window.setTimeout(function () {
            esconderToast(versao);
        }, 4000);
    }

    function configurarDashboard() {
        var app = document.getElementById('conteudo-dashboard');

        if (!app) {
            return;
        }

        var filtroArea = document.getElementById('filtro-area');
        var filtroPeriodo = document.getElementById('filtro-periodo');
        var filtroOrdem = document.getElementById('filtro-ordem');
        var formulario = document.getElementById('filtros-dashboard');
        var selects = [filtroArea, filtroPeriodo, filtroOrdem].filter(Boolean);
        var botaoAplicar = formulario ? formulario.querySelector('button[type="submit"]') : null;
        var alerta = document.getElementById('alerta-dashboard');
        var textoAlerta = document.getElementById('texto-alerta-dashboard');
        var listaRegistros = document.getElementById('lista-registros');
        var cabecalhoRegistros = document.getElementById('cabecalho-registros');
        var vazioRegistros = document.getElementById('vazio-registros');
        var contagemRegistros = document.getElementById('contagem-registros');
        var listaPorArea = document.getElementById('lista-por-area');
        var listaPorAssunto = document.getElementById('lista-por-assunto');
        var vazioPorAssunto = document.getElementById('vazio-por-assunto');
        var ultimaRequisicao = 0;
        var controlador = null;

        if (listaPorArea && filtroArea) {
            listaPorArea.addEventListener('click', function (evento) {
                var item = evento.target.closest('.progresso-area');

                if (!item || filtroArea.disabled) {
                    return;
                }

                var areaId = item.getAttribute('data-area-id');

                if (!areaId) {
                    return;
                }

                filtroArea.value = filtroArea.value === areaId ? '0' : areaId;
                filtroArea.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        function esconderAlerta() {
            if (alerta) {
                alerta.hidden = true;
            }
        }

        function mostrarAlerta(mensagem) {
            if (alerta && textoAlerta) {
                textoAlerta.textContent = mensagem;
                alerta.hidden = false;
            }
        }

        function definirCarregando(ativo) {
            app.classList.toggle('atualizando', ativo);
            app.setAttribute('aria-busy', ativo ? 'true' : 'false');

            selects.forEach(function (select) {
                select.disabled = ativo;
            });

            if (botaoAplicar) {
                botaoAplicar.disabled = ativo;
            }
        }

        function parametros() {
            var params = new URLSearchParams();

            if (filtroArea) {
                params.set('area', filtroArea.value);
            }
            if (filtroPeriodo) {
                params.set('periodo', filtroPeriodo.value);
            }
            if (filtroOrdem) {
                params.set('ordem', filtroOrdem.value);
            }

            return params;
        }

        function atualizarEstatisticas(estatisticas) {
            var valores = {
                total: estatisticas.total,
                acertos: estatisticas.acertos,
                erros: estatisticas.erros,
                percentual: estatisticas.percentual + '%'
            };

            Object.keys(valores).forEach(function (chave) {
                var alvo = app.querySelector('[data-stat="' + chave + '"]');

                if (alvo) {
                    alvo.textContent = valores[chave];
                }
            });
        }

        function renderizarPorArea(areas) {
            if (!listaPorArea) {
                return;
            }

            listaPorArea.textContent = '';

            areas.forEach(function (area) {
                var item = elemento('button', 'progresso-area');
                item.type = 'button';
                item.setAttribute('data-area-id', area.id);
                item.setAttribute(
                    'aria-label',
                    'Filtrar por ' + area.nome + ': ' + area.acertos + ' de '
                        + area.total + ' acertos, ' + area.percentual + '%'
                );
                item.title = 'Filtrar por ' + area.nome;

                var topo = elemento('span', 'progresso-topo');
                topo.append(elemento('span', 'progresso-nome', area.nome));
                topo.append(elemento(
                    'span',
                    'progresso-contagem',
                    area.acertos + '/' + area.total + ' · ' + area.percentual + '%'
                ));

                var barra = document.createElement('progress');
                barra.className = 'barra-progresso';
                barra.value = area.acertos;
                barra.max = Math.max(1, area.total);
                barra.setAttribute('aria-label', area.nome + ': ' + area.percentual + '% de acerto');
                barra.textContent = area.percentual + '%';

                item.append(topo);
                item.append(barra);

                if (area.total === 0) {
                    item.append(elemento('span', 'progresso-vazio', 'sem registros no período'));
                }

                listaPorArea.append(item);
            });
        }

        function renderizarPorAssunto(grupos) {
            if (!listaPorAssunto) {
                return;
            }

            var abertos = new Set();

            listaPorAssunto.querySelectorAll('details[open]').forEach(function (detalhe) {
                abertos.add(detalhe.getAttribute('data-area-id'));
            });

            listaPorAssunto.textContent = '';

            if (grupos.length === 0) {
                if (vazioPorAssunto) {
                    vazioPorAssunto.hidden = false;
                }
                return;
            }

            if (vazioPorAssunto) {
                vazioPorAssunto.hidden = true;
            }

            grupos.forEach(function (grupo) {
                var detalhe = elemento('details', 'card detalhe-area');
                detalhe.setAttribute('data-area-id', grupo.area_id);

                if (abertos.has(String(grupo.area_id))) {
                    detalhe.open = true;
                }

                var resumo = document.createElement('summary');
                resumo.append(elemento('span', 'detalhe-nome', grupo.area));
                resumo.append(elemento(
                    'span',
                    'detalhe-resumo',
                    grupo.assuntos.length + ' ' + (grupo.assuntos.length === 1 ? 'assunto' : 'assuntos')
                        + ' · ' + grupo.acertos + '/' + grupo.total
                ));
                detalhe.append(resumo);

                var linhas = elemento('div', 'detalhe-linhas');

                grupo.assuntos.forEach(function (assunto) {
                    var linha = elemento('div', 'detalhe-linha');
                    linha.append(elemento('span', null, assunto.assunto));
                    linha.append(elemento(
                        'span',
                        'detalhe-numeros',
                        assunto.acertos + '/' + assunto.total + ' · ' + assunto.percentual + '%'
                    ));
                    linhas.append(linha);
                });

                detalhe.append(linhas);
                listaPorAssunto.append(detalhe);
            });
        }

        function montarEstadoVazio(dados) {
            vazioRegistros.textContent = '';

            if (dados.total_geral === 0) {
                vazioRegistros.append(elemento('h3', null, 'Você ainda não registrou nenhuma questão.'));
                vazioRegistros.append(elemento(
                    'p',
                    null,
                    'Comece registrando a primeira questão para acompanhar seus acertos e erros.'
                ));

                var link = elemento('a', 'btn btn-primary', 'Registrar questão');
                link.href = 'questao.php';
                vazioRegistros.append(link);
            } else {
                vazioRegistros.append(elemento('h3', null, 'Nenhuma questão neste período.'));
                vazioRegistros.append(elemento('p', null, 'Ajuste os filtros para ver seus outros registros.'));

                var botao = elemento('button', 'btn btn-secundario', 'Limpar filtros');
                botao.type = 'button';
                botao.id = 'limpar-filtros-vazio';
                vazioRegistros.append(botao);
            }
        }

        function renderizarRegistros(registros, dados) {
            listaRegistros.textContent = '';
            contagemRegistros.textContent = registros.length + ' '
                + (registros.length === 1 ? 'questão' : 'questões');

            if (registros.length === 0) {
                listaRegistros.hidden = true;
                cabecalhoRegistros.hidden = true;
                vazioRegistros.hidden = false;
                montarEstadoVazio(dados);
                return;
            }

            vazioRegistros.hidden = true;
            listaRegistros.hidden = false;
            cabecalhoRegistros.hidden = false;

            registros.forEach(function (registro) {
                var artigo = elemento('article', 'registro');
                artigo.setAttribute('data-id', registro.id);

                var celulaArea = elemento('div', 'registro-celula registro-area');
                celulaArea.append(elemento('span', 'rotulo-celula', 'Área'));
                celulaArea.append(elemento('span', null, registro.area));

                if (registro.edicao) {
                    celulaArea.append(elemento('span', 'registro-edicao', registro.edicao));
                }

                var celulaAssunto = elemento('div', 'registro-celula registro-assunto');
                celulaAssunto.append(elemento('span', 'rotulo-celula', 'Assunto'));
                celulaAssunto.append(elemento('span', 'assunto-nome', registro.assunto));

                var celulaResultado = elemento('div', 'registro-celula registro-resultado');
                celulaResultado.append(elemento('span', 'rotulo-celula', 'Resultado'));
                celulaResultado.append(elemento(
                    'span',
                    'selo ' + (registro.acertou ? 'selo-acerto' : 'selo-erro'),
                    registro.acertou ? 'Acertou' : 'Errou'
                ));

                var celulaData = elemento('div', 'registro-celula registro-data');
                celulaData.append(elemento('span', 'rotulo-celula', 'Data'));
                var data = document.createElement('time');
                data.dateTime = registro.data_iso;
                data.textContent = registro.data;
                celulaData.append(data);

                var celulaAcao = elemento('div', 'registro-celula registro-acao');
                var editar = elemento('a', 'btn-link', 'Editar');
                editar.href = 'questao.php?editar=' + registro.id;
                editar.setAttribute(
                    'aria-label',
                    'Editar a questão ' + registro.assunto + ' de ' + registro.area
                );

                var botao = elemento('button', 'btn-link btn-perigo btn-excluir', 'Excluir');
                botao.type = 'button';
                botao.setAttribute('data-id', registro.id);
                botao.setAttribute(
                    'aria-label',
                    'Excluir a questão ' + registro.assunto + ' de ' + registro.area
                );

                celulaAcao.append(editar);
                celulaAcao.append(botao);

                artigo.append(celulaArea);
                artigo.append(celulaAssunto);
                artigo.append(celulaResultado);
                artigo.append(celulaData);
                artigo.append(celulaAcao);
                listaRegistros.append(artigo);
            });
        }

        function renderizar(dados) {
            atualizarEstatisticas(dados.estatisticas);
            renderizarPorArea(dados.por_area);
            renderizarPorAssunto(dados.por_assunto);
            renderizarRegistros(dados.registros, dados);

            app.setAttribute('data-total-geral', String(dados.total_geral));
        }

        function carregar(opcoes) {
            var config = opcoes || {};
            var params = parametros();
            var requisicao = ++ultimaRequisicao;

            if (controlador) {
                controlador.abort();
            }

            controlador = new AbortController();

            if (config.carregando !== false) {
                definirCarregando(true);
            }

            return fetch(app.getAttribute('data-api') + '?' + params.toString(), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                signal: controlador.signal
            })
                .then(function (resposta) {
                    return resposta.json().catch(function () {
                        return {};
                    }).then(function (corpo) {
                        if (!resposta.ok) {
                            throw new Error(corpo.erro || 'Não foi possível carregar os dados. Tente novamente.');
                        }

                        return corpo;
                    });
                })
                .then(function (dados) {
                    if (requisicao !== ultimaRequisicao) {
                        return;
                    }

                    esconderAlerta();
                    renderizar(dados);

                    if (config.atualizarUrl !== false) {
                        var consulta = params.toString();
                        var endereco = 'dashboard.php' + (consulta ? '?' + consulta : '');
                        window.history.replaceState(null, '', endereco);
                    }
                })
                .catch(function (erro) {
                    if (erro.name === 'AbortError' || requisicao !== ultimaRequisicao) {
                        return;
                    }

                    mostrarAlerta(erro.message || 'Não foi possível carregar os dados. Tente novamente.');
                })
                .finally(function () {
                    if (requisicao === ultimaRequisicao) {
                        definirCarregando(false);
                    }
                });
        }

        function limparFiltros() {
            if (filtroArea) {
                filtroArea.value = '0';
            }
            if (filtroPeriodo) {
                filtroPeriodo.value = 'tudo';
            }
            if (filtroOrdem) {
                filtroOrdem.value = 'recentes';
            }

            carregar();
        }

        selects.forEach(function (select) {
            select.addEventListener('change', function () {
                carregar();
            });
        });

        if (formulario) {
            formulario.addEventListener('submit', function (evento) {
                evento.preventDefault();
                carregar();
            });
        }

        document.addEventListener('click', function (evento) {
            if (evento.target.closest('#limpar-filtros')) {
                evento.preventDefault();
                limparFiltros();
                return;
            }

            if (evento.target.closest('#limpar-filtros-vazio')) {
                evento.preventDefault();
                limparFiltros();
            }
        });

        var tentarNovamente = document.getElementById('tentar-dashboard');

        if (tentarNovamente) {
            tentarNovamente.addEventListener('click', function () {
                carregar();
            });
        }

        listaRegistros.addEventListener('click', function (evento) {
            var botao = evento.target.closest('.btn-excluir');

            if (!botao) {
                return;
            }

            evento.preventDefault();

            if (!window.confirm('Excluir esta questão? Essa ação não pode ser desfeita.')) {
                botao.focus();
                return;
            }

            var botoes = Array.from(listaRegistros.querySelectorAll('.btn-excluir'));
            var indice = botoes.indexOf(botao);
            var dados = new FormData();
            dados.append('csrf', app.getAttribute('data-csrf'));
            dados.append('id', botao.getAttribute('data-id'));
            dados.append('area', filtroArea ? filtroArea.value : '0');
            dados.append('periodo', filtroPeriodo ? filtroPeriodo.value : 'tudo');
            dados.append('ordem', filtroOrdem ? filtroOrdem.value : 'recentes');

            botao.disabled = true;
            botao.textContent = 'Excluindo...';

            fetch('api/excluir-questao.php', {
                method: 'POST',
                body: dados,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (resposta) {
                    return resposta.json().catch(function () {
                        return {};
                    }).then(function (corpo) {
                        if (!resposta.ok) {
                            throw new Error(corpo.erro || 'Não foi possível excluir a questão. Tente novamente.');
                        }

                        return corpo;
                    });
                })
                .then(function (corpo) {
                    mostrarToast(corpo.mensagem || 'Questão excluída.');

                    return carregar({ atualizarUrl: false }).then(function () {
                        var restantes = Array.from(listaRegistros.querySelectorAll('.btn-excluir'));

                        if (restantes.length > 0) {
                            restantes[Math.min(indice, restantes.length - 1)].focus();
                        } else {
                            var acao = vazioRegistros.querySelector('a, button');
                            if (acao) {
                                acao.focus();
                            }
                        }
                    });
                })
                .catch(function (erro) {
                    mostrarAlerta(erro.message || 'Não foi possível excluir a questão. Tente novamente.');
                    botao.disabled = false;
                    botao.textContent = 'Excluir';
                    botao.focus();
                });
        });
    }

    configurarValidacao();
    configurarConfirmacoes();
    configurarContador(document.getElementById('nome'), document.getElementById('contador-nome'));
    configurarContador(document.getElementById('assunto'), document.getElementById('contador-assunto'));
    configurarContaDemo();
    configurarSenhaVisivel();
    configurarBotoesSenha();
    configurarDicaSenha();
    configurarDicaNovaSenha();
    configurarQuestao();
    configurarRedacao();
    configurarDashboard();
})();
