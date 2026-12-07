(function () {
    'use strict';

    var mapaErros = {
        email: 'erro-email',
        senha: 'erro-senha',
        nome: 'erro-nome',
        materia_id: 'erro-materia',
        assunto: 'erro-assunto',
        acertou: 'erro-acertou'
    };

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

    function aplicarErro(form, nome, mensagem) {
        var campos = form.querySelectorAll('[name="' + nome + '"]');

        campos.forEach(function (campo) {
            campo.classList.add('campo-invalido');
            campo.setAttribute('aria-invalid', 'true');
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

        form.querySelectorAll('[name="' + campo.name + '"]').forEach(function (item) {
            item.classList.remove('campo-invalido');
            item.removeAttribute('aria-invalid');
        });

        var alvo = document.getElementById(mapaErros[campo.name]);

        if (alvo) {
            alvo.hidden = true;
            alvo.textContent = '';
        }
    }

    function mensagemDoCampo(form, nome) {
        var tipo = form.getAttribute('data-validar');

        if (nome === 'nome' && tipo === 'cadastro') {
            var nomeCompleto = form.querySelector('[name="nome"]').value.trim();
            var tamanhoNome = tamanhoTexto(nomeCompleto);

            if (nomeCompleto === '') {
                return 'Informe seu nome.';
            }

            return tamanhoNome < 2 || tamanhoNome > 100
                ? 'O nome deve ter entre 2 e 100 caracteres.'
                : '';
        }

        if (nome === 'nome' && tipo === 'materia') {
            var nomeMateria = form.querySelector('[name="nome"]').value.trim();
            var tamanhoMateria = tamanhoTexto(nomeMateria);

            if (nomeMateria === '') {
                return 'Informe o nome da matéria.';
            }

            return tamanhoMateria < 2 || tamanhoMateria > 50
                ? 'O nome deve ter entre 2 e 50 caracteres.'
                : '';
        }

        if (nome === 'email' && (tipo === 'login' || tipo === 'cadastro')) {
            var email = form.querySelector('[name="email"]').value.trim();

            if (email === '') {
                return 'Informe seu email.';
            }

            return emailValido(email) ? '' : 'Informe um email válido.';
        }

        if (nome === 'senha' && (tipo === 'login' || tipo === 'cadastro')) {
            var senha = form.querySelector('[name="senha"]').value;

            if (senha === '') {
                return 'Informe sua senha.';
            }

            return tipo === 'cadastro' && senha.length < 6
                ? 'A senha deve ter pelo menos 6 caracteres.'
                : '';
        }

        if (nome === 'materia_id' && tipo === 'questao') {
            var materia = form.querySelector('[name="materia_id"]');
            return materia.value === '0' ? 'Escolha a matéria.' : '';
        }

        if (nome === 'assunto' && tipo === 'questao') {
            var assunto = form.querySelector('[name="assunto"]').value.trim();
            var tamanhoAssunto = tamanhoTexto(assunto);

            if (assunto === '') {
                return 'Informe o assunto.';
            }

            return tamanhoAssunto < 2 || tamanhoAssunto > 100
                ? 'O assunto deve ter entre 2 e 100 caracteres.'
                : '';
        }

        if (nome === 'acertou' && tipo === 'questao') {
            return form.querySelector('[name="acertou"]:checked')
                ? ''
                : 'Marque se acertou ou errou.';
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

        if (tipo === 'materia') {
            return ['nome'];
        }

        if (tipo === 'questao') {
            return ['materia_id', 'assunto', 'acertou'];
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
        if (!campo || !campo.name) {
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

                if (!campo || !campo.name || campo.disabled || campo.name === 'acertou') {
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

    function configurarConteudos() {
        document.addEventListener('click', function (evento) {
            var botao = evento.target.closest('.btn-conteudos');

            if (!botao) {
                return;
            }

            var materia = botao.getAttribute('data-materia');

            if (!materia) {
                return;
            }

            var aberto = botao.getAttribute('aria-expanded') === 'true';
            var novoEstado = !aberto;

            document.querySelectorAll('.btn-conteudos[data-materia="' + materia + '"]').forEach(function (outro) {
                outro.setAttribute('aria-expanded', String(novoEstado));
                outro.textContent = novoEstado ? 'Ocultar conteúdos' : 'Ver conteúdos';
            });

            document.querySelectorAll(
                '.linha-conteudos[data-materia="' + materia + '"], .conteudos-mobile[data-materia="' + materia + '"]'
            ).forEach(function (regiao) {
                regiao.hidden = !novoEstado;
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

    function configurarQuestao() {
        var form = document.querySelector('form[data-validar="questao"]');

        if (!form) {
            return;
        }

        var materia = form.querySelector('[name="materia_id"]');
        var assunto = form.querySelector('[name="assunto"]');
        var status = document.getElementById('status-resultado');

        if (materia && assunto) {
            materia.addEventListener('change', function () {
                if (materia.value !== '0') {
                    assunto.focus();
                }
            });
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

    function configurarAtalhoConteudos() {
        if (!document.querySelector('.btn-conteudos')) {
            return;
        }

        document.addEventListener('keydown', function (evento) {
            if (evento.key !== 'Escape') {
                return;
            }

            var abertos = Array.from(document.querySelectorAll('.btn-conteudos[aria-expanded="true"]'))
                .filter(function (botao) {
                    return botao.offsetParent !== null;
                });

            if (abertos.length === 0) {
                return;
            }

            evento.preventDefault();

            var materias = new Set();
            abertos.forEach(function (botao) {
                materias.add(botao.getAttribute('data-materia'));
            });

            materias.forEach(function (id) {
                var botao = document.querySelector('.btn-conteudos[data-materia="' + id + '"]');

                if (botao) {
                    botao.click();
                }
            });

            abertos[0].focus();
        });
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

        var filtroMateria = document.getElementById('filtro-materia');
        var filtroPeriodo = document.getElementById('filtro-periodo');
        var filtroOrdem = document.getElementById('filtro-ordem');
        var formulario = document.getElementById('filtros-dashboard');
        var selects = [filtroMateria, filtroPeriodo, filtroOrdem].filter(Boolean);
        var botaoAplicar = formulario ? formulario.querySelector('button[type="submit"]') : null;
        var alerta = document.getElementById('alerta-dashboard');
        var textoAlerta = document.getElementById('texto-alerta-dashboard');
        var listaRegistros = document.getElementById('lista-registros');
        var cabecalhoRegistros = document.getElementById('cabecalho-registros');
        var vazioRegistros = document.getElementById('vazio-registros');
        var contagemRegistros = document.getElementById('contagem-registros');
        var listaPorMateria = document.getElementById('lista-por-materia');
        var vazioPorMateria = document.getElementById('vazio-por-materia');
        var listaPorAssunto = document.getElementById('lista-por-assunto');
        var vazioPorAssunto = document.getElementById('vazio-por-assunto');
        var ultimaRequisicao = 0;
        var controlador = null;

        if (listaPorMateria && filtroMateria) {
            listaPorMateria.addEventListener('click', function (evento) {
                var item = evento.target.closest('.progresso-materia');

                if (!item || filtroMateria.disabled) {
                    return;
                }

                var materiaId = item.getAttribute('data-materia-id');

                if (!materiaId) {
                    return;
                }

                filtroMateria.value = filtroMateria.value === materiaId ? '0' : materiaId;
                filtroMateria.dispatchEvent(new Event('change', { bubbles: true }));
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

            if (filtroMateria) {
                params.set('materia', filtroMateria.value);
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

        function mensagemVazia(container, texto, linkTexto, linkHref) {
            container.textContent = '';
            container.append(document.createTextNode(texto + ' '));

            if (linkTexto && linkHref) {
                var link = elemento('a', null, linkTexto);
                link.href = linkHref;
                container.append(link);
                container.append(document.createTextNode('.'));
            }

            container.hidden = false;
        }

        function renderizarPorMateria(materias, temMaterias) {
            listaPorMateria.textContent = '';

            if (materias.length === 0) {
                mensagemVazia(
                    vazioPorMateria,
                    temMaterias ? 'Nenhum registro no período.' : 'Nenhuma matéria registrada ainda.',
                    temMaterias ? 'Ver matérias' : 'Criar matéria',
                    'materias.php'
                );
                return;
            }

            vazioPorMateria.hidden = true;

            materias.forEach(function (materia) {
                var item = elemento('button', 'progresso-materia');
                item.type = 'button';
                item.setAttribute('data-materia-id', materia.id);
                item.setAttribute(
                    'aria-label',
                    'Filtrar por ' + materia.nome + ': ' + materia.acertos + ' de '
                        + materia.total + ' acertos, ' + materia.percentual + '%'
                );
                item.title = 'Filtrar por ' + materia.nome;

                var topo = elemento('span', 'progresso-topo');
                topo.append(elemento('span', 'progresso-nome', materia.nome));
                topo.append(elemento(
                    'span',
                    'progresso-contagem',
                    materia.acertos + '/' + materia.total + ' · ' + materia.percentual + '%'
                ));

                var barra = document.createElement('progress');
                barra.className = 'barra-progresso';
                barra.value = materia.acertos;
                barra.max = Math.max(1, materia.total);
                barra.setAttribute('aria-label', materia.nome + ': ' + materia.percentual + '% de acerto');
                barra.textContent = materia.percentual + '%';

                item.append(topo);
                item.append(barra);

                if (materia.total === 0) {
                    item.append(elemento('span', 'progresso-vazio', 'sem registros no período'));
                }

                listaPorMateria.append(item);
            });
        }

        function renderizarPorAssunto(grupos) {
            var abertos = new Set();

            listaPorAssunto.querySelectorAll('details[open]').forEach(function (detalhe) {
                abertos.add(detalhe.getAttribute('data-materia-id'));
            });

            listaPorAssunto.textContent = '';

            if (grupos.length === 0) {
                vazioPorAssunto.hidden = false;
                return;
            }

            vazioPorAssunto.hidden = true;

            grupos.forEach(function (grupo) {
                var detalhe = elemento('details', 'card detalhe-materia');
                detalhe.setAttribute('data-materia-id', grupo.materia_id);

                if (abertos.has(String(grupo.materia_id))) {
                    detalhe.open = true;
                }

                var resumo = document.createElement('summary');
                resumo.append(elemento('span', 'detalhe-nome', grupo.materia));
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

                var link = elemento(
                    'a',
                    'btn btn-primary',
                    dados.tem_materias ? 'Registrar questão' : 'Criar matéria'
                );
                link.href = dados.tem_materias ? 'questao.php' : 'materias.php';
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

                var celulaMateria = elemento('div', 'registro-celula registro-materia');
                celulaMateria.append(elemento('span', 'rotulo-celula', 'Matéria'));
                celulaMateria.append(elemento('span', null, registro.materia));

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
                var botao = elemento('button', 'btn-link btn-perigo btn-excluir', 'Excluir');
                botao.type = 'button';
                botao.setAttribute('data-id', registro.id);
                botao.setAttribute(
                    'aria-label',
                    'Excluir a questão ' + registro.assunto + ' de ' + registro.materia
                );
                celulaAcao.append(botao);

                artigo.append(celulaMateria);
                artigo.append(celulaAssunto);
                artigo.append(celulaResultado);
                artigo.append(celulaData);
                artigo.append(celulaAcao);
                listaRegistros.append(artigo);
            });
        }

        function renderizar(dados) {
            atualizarEstatisticas(dados.estatisticas);
            renderizarPorMateria(dados.por_materia, dados.tem_materias);
            renderizarPorAssunto(dados.por_assunto);
            renderizarRegistros(dados.registros, dados);

            app.setAttribute('data-total-geral', String(dados.total_geral));
            app.setAttribute('data-tem-materias', dados.tem_materias ? '1' : '0');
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
            if (filtroMateria) {
                filtroMateria.value = '0';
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
            dados.append('materia', filtroMateria ? filtroMateria.value : '0');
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
    configurarConteudos();
    configurarContador(document.getElementById('nome'), document.getElementById('contador-nome'));
    configurarContador(document.getElementById('assunto'), document.getElementById('contador-assunto'));
    configurarContaDemo();
    configurarSenhaVisivel();
    configurarDicaSenha();
    configurarQuestao();
    configurarAtalhoConteudos();
    configurarDashboard();
})();
