CREATE DATABASE IF NOT EXISTS controle
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE controle;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    perfil VARCHAR(20) NOT NULL DEFAULT 'aluno',
    senha_hash VARCHAR(255) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS areas_enem (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    descricao VARCHAR(255) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_areas_enem_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS edicoes_enem (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ano SMALLINT UNSIGNED NOT NULL,
    nome VARCHAR(50) NOT NULL,
    data_prova DATE NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_edicoes_enem_ano_nome (ano, nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planos_estudos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    edicao_id INT UNSIGNED NOT NULL,
    nome VARCHAR(100) NOT NULL,
    objetivo VARCHAR(255) NULL,
    data_inicio DATE NOT NULL,
    data_fim DATE NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'rascunho',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_planos_usuario (usuario_id),
    KEY idx_planos_edicao (edicao_id),
    KEY idx_planos_status (status),
    CONSTRAINT fk_planos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_planos_edicao
        FOREIGN KEY (edicao_id) REFERENCES edicoes_enem (id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS itens_cronograma (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plano_id INT UNSIGNED NOT NULL,
    area_id INT UNSIGNED NOT NULL,
    assunto VARCHAR(120) NOT NULL,
    descricao VARCHAR(255) NULL,
    data_prevista DATE NOT NULL,
    duracao_prevista SMALLINT UNSIGNED NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pendente',
    concluido_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_itens_plano (plano_id),
    KEY idx_itens_area (area_id),
    KEY idx_itens_data (data_prevista),
    CONSTRAINT fk_itens_plano
        FOREIGN KEY (plano_id) REFERENCES planos_estudos (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_itens_area
        FOREIGN KEY (area_id) REFERENCES areas_enem (id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questoes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    area_id INT UNSIGNED NOT NULL,
    edicao_id INT UNSIGNED NULL,
    assunto VARCHAR(100) NOT NULL,
    enunciado TEXT NULL,
    alternativa_a VARCHAR(500) NULL,
    alternativa_b VARCHAR(500) NULL,
    alternativa_c VARCHAR(500) NULL,
    alternativa_d VARCHAR(500) NULL,
    alternativa_e VARCHAR(500) NULL,
    resposta_correta CHAR(1) NULL,
    resposta_marcada CHAR(1) NULL,
    acertou TINYINT(1) NOT NULL,
    fonte VARCHAR(150) NULL,
    data_registro DATE NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_questoes_usuario (usuario_id),
    KEY idx_questoes_area (area_id),
    KEY idx_questoes_edicao (edicao_id),
    KEY idx_questoes_data_registro (data_registro),
    CONSTRAINT fk_questoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_questoes_area
        FOREIGN KEY (area_id) REFERENCES areas_enem (id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_questoes_edicao
        FOREIGN KEY (edicao_id) REFERENCES edicoes_enem (id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redacoes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    edicao_id INT UNSIGNED NULL,
    tema VARCHAR(200) NOT NULL,
    data_registro DATE NOT NULL,
    competencia_1 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    competencia_2 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    competencia_3 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    competencia_4 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    competencia_5 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    nota_total SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    feedback TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_redacoes_usuario (usuario_id),
    KEY idx_redacoes_edicao (edicao_id),
    KEY idx_redacoes_data (data_registro),
    CONSTRAINT fk_redacoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_redacoes_edicao
        FOREIGN KEY (edicao_id) REFERENCES edicoes_enem (id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
