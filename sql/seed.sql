USE controle;

SET NAMES utf8mb4;

-- Usuário padrão: admin@controle.com.br / Contr013
INSERT INTO usuarios (nome, email, perfil, senha_hash)
VALUES ('Administrador', 'admin@controle.com.br', 'admin', '$2y$12$z.ti8eoslM9duIBtjBNF6.8R3DT6lhXfl7HtF667I0Nl0F/qqTSHW')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    perfil = VALUES(perfil),
    senha_hash = VALUES(senha_hash);

-- Contas de demonstração: senha 123456 para as duas.
INSERT INTO usuarios (nome, email, perfil, senha_hash)
VALUES
    ('Ana Souza', 'ana@teste.com', 'aluno', '$2y$12$IntmpglnwiBYnzV2nyUzWOk9HT6rJrJIlvmF6NNRfQHOXEp.R9GOO'),
    ('João Lima', 'joao@teste.com', 'aluno', '$2y$12$IntmpglnwiBYnzV2nyUzWOk9HT6rJrJIlvmF6NNRfQHOXEp.R9GOO')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    perfil = VALUES(perfil),
    senha_hash = VALUES(senha_hash);

INSERT INTO areas_enem (nome, descricao)
VALUES
    ('Linguagens, Códigos e suas Tecnologias', 'Língua portuguesa, literatura, língua estrangeira, artes, educação física e tecnologias da informação.'),
    ('Ciências Humanas e suas Tecnologias', 'História, geografia, filosofia, sociologia e conhecimentos sobre a sociedade.'),
    ('Ciências da Natureza e suas Tecnologias', 'Biologia, física, química e conhecimentos sobre a natureza.'),
    ('Matemática e suas Tecnologias', 'Matemática e suas aplicações.')
ON DUPLICATE KEY UPDATE
    descricao = VALUES(descricao);

INSERT INTO edicoes_enem (ano, nome, data_prova)
VALUES
    (2024, 'ENEM 2024', '2024-11-03'),
    (2025, 'ENEM 2025', '2025-11-09'),
    (2026, 'ENEM 2026', '2026-11-08')
ON DUPLICATE KEY UPDATE
    data_prova = VALUES(data_prova);

SET @ana := (SELECT id FROM usuarios WHERE email = 'ana@teste.com');
SET @joao := (SELECT id FROM usuarios WHERE email = 'joao@teste.com');

SET @area_linguagens := (SELECT id FROM areas_enem WHERE nome = 'Linguagens, Códigos e suas Tecnologias');
SET @area_humanas := (SELECT id FROM areas_enem WHERE nome = 'Ciências Humanas e suas Tecnologias');
SET @area_natureza := (SELECT id FROM areas_enem WHERE nome = 'Ciências da Natureza e suas Tecnologias');
SET @area_matematica := (SELECT id FROM areas_enem WHERE nome = 'Matemática e suas Tecnologias');

SET @ed2024 := (SELECT id FROM edicoes_enem WHERE ano = 2024 AND nome = 'ENEM 2024');
SET @ed2025 := (SELECT id FROM edicoes_enem WHERE ano = 2025 AND nome = 'ENEM 2025');
SET @ed2026 := (SELECT id FROM edicoes_enem WHERE ano = 2026 AND nome = 'ENEM 2026');

-- Recria apenas os dados das contas de demonstração.
DELETE FROM redacoes WHERE usuario_id IN (@ana, @joao);
DELETE FROM planos_estudos WHERE usuario_id IN (@ana, @joao);
DELETE FROM questoes WHERE usuario_id IN (@ana, @joao);

INSERT INTO planos_estudos (usuario_id, edicao_id, nome, objetivo, data_inicio, data_fim, status)
VALUES
    (@ana, @ed2026, 'Revisão ENEM 2026', 'Manter o ritmo de revisão e melhorar o desempenho em Matemática.', DATE_SUB(CURDATE(), INTERVAL 30 DAY), '2026-11-01', 'ativo'),
    (@joao, @ed2025, 'Base ENEM 2025', 'Fechar as lacunas de Ciências da Natureza antes da prova.', DATE_SUB(CURDATE(), INTERVAL 20 DAY), '2025-11-01', 'ativo');

SET @plano_ana := (SELECT id FROM planos_estudos WHERE usuario_id = @ana AND nome = 'Revisão ENEM 2026' LIMIT 1);
SET @plano_joao := (SELECT id FROM planos_estudos WHERE usuario_id = @joao AND nome = 'Base ENEM 2025' LIMIT 1);

INSERT INTO itens_cronograma (plano_id, area_id, assunto, descricao, data_prevista, duracao_prevista, status, concluido_em)
VALUES
    (@plano_ana, @area_matematica, 'Funções quadráticas', 'Revisar gráficos e resolver questões do ENEM.', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 60, 'concluido', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (@plano_ana, @area_matematica, 'Probabilidade', 'Treinar análise combinatória e probabilidade.', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 45, 'pendente', NULL),
    (@plano_ana, @area_natureza, 'Genética mendeliana', 'Rever leis de Mendel e heredogramas.', DATE_ADD(CURDATE(), INTERVAL 4 DAY), 50, 'pendente', NULL),
    (@plano_ana, @area_linguagens, 'Interpretação de texto', 'Ler e resolver uma prova antiga.', DATE_ADD(CURDATE(), INTERVAL 6 DAY), 90, 'pendente', NULL),
    (@plano_ana, @area_humanas, 'Revolução Industrial', 'Revisar causas e consequências.', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 40, 'concluido', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (@plano_joao, @area_natureza, 'Leis de Newton', 'Revisar exercícios de dinâmica.', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 60, 'pendente', NULL),
    (@plano_joao, @area_natureza, 'Estequiometria', 'Refazer questões de cálculo estequiométrico.', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 50, 'pendente', NULL),
    (@plano_joao, @area_matematica, 'Logaritmos', 'Revisar propriedades e aplicações.', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 45, 'concluido', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO questoes (
    usuario_id, area_id, edicao_id, assunto, enunciado,
    alternativa_a, alternativa_b, alternativa_c, alternativa_d, alternativa_e,
    resposta_correta, resposta_marcada, acertou, fonte, data_registro
) VALUES
    (@ana, @area_matematica, @ed2025, 'Funções quadráticas', 'Uma função quadrática tem concavidade para cima quando:', 'a > 0', 'a < 0', 'a = 0', 'b > 0', 'c > 0', 'A', 'A', 1, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
    (@ana, @area_matematica, @ed2025, 'Resolver inequações', 'O conjunto solução de x² - 5x + 6 < 0 é:', 'x < 2 ou x > 3', '2 < x < 3', 'x = 2 ou x = 3', 'x > 0', 'x < 0', 'B', 'A', 0, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
    (@ana, @area_matematica, @ed2024, 'Trigonometria', 'Em um triângulo retângulo, o seno de um ângulo agudo é a razão entre:', 'cateto oposto e hipotenusa', 'cateto adjacente e hipotenusa', 'cateto oposto e cateto adjacente', 'hipotenusa e cateto oposto', 'dois catetos', 'A', 'A', 1, 'ENEM 2024', DATE_SUB(CURDATE(), INTERVAL 9 DAY)),
    (@ana, @area_natureza, @ed2025, 'Fotossíntese', 'A fotossíntese transforma energia luminosa em energia:', 'química', 'térmica', 'mecânica', 'elétrica', 'sonora', 'A', 'A', 1, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
    (@ana, @area_natureza, @ed2025, 'Genética mendeliana', 'Na primeira lei de Mendel, os fatores hereditários se separam durante a:', 'mitose', 'meiose', 'fecundação', 'tradução', 'replicação', 'B', 'C', 0, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
    (@ana, @area_linguagens, @ed2025, 'Interpretação de texto', 'A ideia principal de um texto é:', 'a informação central defendida pelo autor', 'a primeira palavra do texto', 'a opinião do leitor', 'o título obrigatoriamente', 'a conclusão gramatical', 'A', 'A', 1, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
    (@ana, @area_humanas, @ed2024, 'Revolução Industrial', 'Uma consequência da Revolução Industrial foi:', 'o crescimento das cidades', 'o fim do comércio', 'a diminuição da produção', 'o fim da burguesia', 'a volta do feudalismo', 'A', 'A', 1, 'ENEM 2024', DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
    (@ana, @area_humanas, @ed2024, 'Iluminismo', 'O Iluminismo defendia principalmente:', 'a razão e a liberdade individual', 'o absolutismo monárquico', 'a censura religiosa', 'o feudalismo', 'a servidão', 'A', 'B', 0, 'ENEM 2024', DATE_SUB(CURDATE(), INTERVAL 11 DAY)),
    (@joao, @area_natureza, @ed2025, 'Cinemática', 'A aceleração mede a variação de:', 'velocidade no tempo', 'posição no tempo', 'massa no tempo', 'força no tempo', 'energia no tempo', 'A', 'A', 1, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
    (@joao, @area_natureza, @ed2025, 'Leis de Newton', 'A terceira lei de Newton afirma que:', 'toda ação gera uma reação de mesma intensidade e sentido oposto', 'um corpo em repouso permanece em repouso', 'a força é igual à massa', 'a energia se conserva', 'a velocidade é constante', 'A', 'B', 0, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
    (@joao, @area_natureza, @ed2024, 'Termodinâmica', 'A primeira lei da termodinâmica trata da:', 'conservação da energia', 'entropia', 'dilatação', 'eletricidade', 'óptica', 'A', 'A', 1, 'ENEM 2024', DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
    (@joao, @area_matematica, @ed2025, 'Logaritmos', 'O logaritmo de 100 na base 10 é:', '1', '2', '10', '100', '0', 'B', 'B', 1, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
    (@joao, @area_matematica, @ed2025, 'Funções', 'Uma função é uma relação que associa cada elemento do domínio a:', 'um único elemento do contradomínio', 'dois elementos do contradomínio', 'nenhum elemento', 'todos os elementos', 'um elemento aleatório', 'A', 'C', 0, 'ENEM 2025', DATE_SUB(CURDATE(), INTERVAL 7 DAY));

INSERT INTO redacoes (
    usuario_id, edicao_id, tema, data_registro,
    competencia_1, competencia_2, competencia_3, competencia_4, competencia_5, nota_total, feedback
) VALUES
    (@ana, @ed2025, 'Desafios da mobilidade urbana no Brasil', '2025-10-05', 160, 180, 160, 180, 180, 860, 'Boa proposta de intervenção; revisar a coesão entre os parágrafos.'),
    (@ana, NULL, 'O papel da leitura na formação cidadã', '2026-03-12', 160, 160, 160, 160, 160, 800, 'Treino livre. Melhorar o repertório sociocultural.'),
    (@joao, @ed2025, 'Caminhos para combater a desinformação', '2025-09-20', 140, 160, 160, 160, 180, 800, 'Atenção à norma culta e à conclusão.');
