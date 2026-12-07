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

SET @ana := (SELECT id FROM usuarios WHERE email = 'ana@teste.com');
SET @joao := (SELECT id FROM usuarios WHERE email = 'joao@teste.com');

INSERT INTO materias (usuario_id, nome)
VALUES
    (@ana, 'Matemática'),
    (@ana, 'Biologia'),
    (@ana, 'Linguagens'),
    (@ana, 'Ciências Humanas'),
    (@joao, 'Física'),
    (@joao, 'Química'),
    (@joao, 'Matemática')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome);

-- Recria apenas os registros das contas de demonstração, sem tocar em outros usuários.
DELETE q
FROM questoes q
JOIN materias m ON m.id = q.materia_id
JOIN usuarios u ON u.id = m.usuario_id
WHERE u.email IN ('ana@teste.com', 'joao@teste.com');

SET @ana_matematica := (SELECT id FROM materias WHERE usuario_id = @ana AND nome = 'Matemática');
SET @ana_biologia := (SELECT id FROM materias WHERE usuario_id = @ana AND nome = 'Biologia');
SET @ana_linguagens := (SELECT id FROM materias WHERE usuario_id = @ana AND nome = 'Linguagens');
SET @ana_humanas := (SELECT id FROM materias WHERE usuario_id = @ana AND nome = 'Ciências Humanas');

SET @joao_fisica := (SELECT id FROM materias WHERE usuario_id = @joao AND nome = 'Física');
SET @joao_quimica := (SELECT id FROM materias WHERE usuario_id = @joao AND nome = 'Química');
SET @joao_matematica := (SELECT id FROM materias WHERE usuario_id = @joao AND nome = 'Matemática');

INSERT INTO questoes (materia_id, assunto, acertou, criado_em) VALUES
    (@ana_matematica, 'Funções quadráticas', 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
    (@ana_matematica, 'Resolver inequações', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (@ana_matematica, 'Trigonometria', 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (@ana_matematica, 'Progressão aritmética', 1, DATE_SUB(NOW(), INTERVAL 9 DAY)),
    (@ana_matematica, 'Geometria plana', 0, DATE_SUB(NOW(), INTERVAL 14 DAY)),
    (@ana_matematica, 'Probabilidade', 1, DATE_SUB(NOW(), INTERVAL 21 DAY)),
    (@ana_matematica, 'Análise combinatória', 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),

    (@ana_biologia, 'Fotossíntese', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (@ana_biologia, 'Genética mendeliana', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (@ana_biologia, 'Ecologia', 1, DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (@ana_biologia, 'Citologia', 1, DATE_SUB(NOW(), INTERVAL 8 DAY)),

    (@ana_linguagens, 'Interpretação de texto', 1, DATE_SUB(NOW(), INTERVAL 1 DAY) - INTERVAL 3 HOUR),
    (@ana_linguagens, 'Figuras de linguagem', 0, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (@ana_linguagens, 'Variação linguística', 1, DATE_SUB(NOW(), INTERVAL 18 DAY)),

    (@ana_humanas, 'Revolução Industrial', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (@ana_humanas, 'Iluminismo', 0, DATE_SUB(NOW(), INTERVAL 11 DAY)),
    (@ana_humanas, 'Geopolítica', 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),

    (@joao_fisica, 'Cinemática', 1, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
    (@joao_fisica, 'Leis de Newton', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (@joao_fisica, 'Termodinâmica', 1, DATE_SUB(NOW(), INTERVAL 10 DAY)),

    (@joao_quimica, 'Ligações químicas', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (@joao_quimica, 'Estequiometria', 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (@joao_quimica, 'Ácidos e bases', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),

    (@joao_matematica, 'Logaritmos', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (@joao_matematica, 'Funções', 0, DATE_SUB(NOW(), INTERVAL 7 DAY));
