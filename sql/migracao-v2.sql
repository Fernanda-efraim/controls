USE controle;

SET NAMES utf8mb4;

-- Execute depois do schema.sql e apenas uma vez, em um banco que ainda usa materias.
-- Em uma instalação nova, o schema.sql já cria o modelo definitivo.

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

ALTER TABLE usuarios
    ADD COLUMN atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER criado_em;

ALTER TABLE questoes
    ADD COLUMN usuario_id INT UNSIGNED NULL AFTER id,
    ADD COLUMN area_id INT UNSIGNED NULL AFTER usuario_id,
    ADD COLUMN edicao_id INT UNSIGNED NULL AFTER area_id,
    ADD COLUMN enunciado TEXT NULL AFTER assunto,
    ADD COLUMN alternativa_a VARCHAR(500) NULL AFTER enunciado,
    ADD COLUMN alternativa_b VARCHAR(500) NULL AFTER alternativa_a,
    ADD COLUMN alternativa_c VARCHAR(500) NULL AFTER alternativa_b,
    ADD COLUMN alternativa_d VARCHAR(500) NULL AFTER alternativa_c,
    ADD COLUMN alternativa_e VARCHAR(500) NULL AFTER alternativa_d,
    ADD COLUMN resposta_correta CHAR(1) NULL AFTER alternativa_e,
    ADD COLUMN resposta_marcada CHAR(1) NULL AFTER resposta_correta,
    ADD COLUMN fonte VARCHAR(150) NULL AFTER acertou,
    ADD COLUMN data_registro DATE NULL AFTER fonte,
    ADD COLUMN atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER criado_em;

SET @area_linguagens := (SELECT id FROM areas_enem WHERE nome = 'Linguagens, Códigos e suas Tecnologias');
SET @area_humanas := (SELECT id FROM areas_enem WHERE nome = 'Ciências Humanas e suas Tecnologias');
SET @area_natureza := (SELECT id FROM areas_enem WHERE nome = 'Ciências da Natureza e suas Tecnologias');
SET @area_matematica := (SELECT id FROM areas_enem WHERE nome = 'Matemática e suas Tecnologias');

UPDATE questoes q
JOIN materias m ON m.id = q.materia_id
SET
    q.usuario_id = m.usuario_id,
    q.area_id = CASE
        WHEN LOWER(m.nome) LIKE '%matem%' THEN @area_matematica
        WHEN LOWER(m.nome) LIKE '%biolog%' OR LOWER(m.nome) LIKE '%fisic%' OR LOWER(m.nome) LIKE '%quimic%' THEN @area_natureza
        WHEN LOWER(m.nome) LIKE '%linguag%' OR LOWER(m.nome) LIKE '%portug%' OR LOWER(m.nome) LIKE '%literat%' OR LOWER(m.nome) LIKE '%ingles%' OR LOWER(m.nome) LIKE '%espanh%' THEN @area_linguagens
        WHEN LOWER(m.nome) LIKE '%human%' OR LOWER(m.nome) LIKE '%histor%' OR LOWER(m.nome) LIKE '%geograf%' OR LOWER(m.nome) LIKE '%filosof%' OR LOWER(m.nome) LIKE '%sociolog%' THEN @area_humanas
        ELSE @area_linguagens
    END,
    q.data_registro = DATE(q.criado_em);

ALTER TABLE questoes
    DROP FOREIGN KEY fk_questoes_materia;

ALTER TABLE questoes
    DROP INDEX idx_questoes_materia;

ALTER TABLE questoes
    DROP COLUMN materia_id;

ALTER TABLE questoes
    MODIFY usuario_id INT UNSIGNED NOT NULL,
    MODIFY area_id INT UNSIGNED NOT NULL,
    MODIFY data_registro DATE NOT NULL;

ALTER TABLE questoes
    ADD KEY idx_questoes_usuario (usuario_id),
    ADD KEY idx_questoes_area (area_id),
    ADD KEY idx_questoes_edicao (edicao_id),
    ADD KEY idx_questoes_data_registro (data_registro),
    ADD CONSTRAINT fk_questoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_questoes_area
        FOREIGN KEY (area_id) REFERENCES areas_enem (id)
        ON DELETE RESTRICT,
    ADD CONSTRAINT fk_questoes_edicao
        FOREIGN KEY (edicao_id) REFERENCES edicoes_enem (id)
        ON DELETE RESTRICT;

DROP TABLE materias;
