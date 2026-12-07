# Comandos do EnemFlow

Guia rápido para preparar o banco e executar o projeto no XAMPP.

## Pré-requisitos

- XAMPP com Apache e MySQL/MariaDB.
- PHP 8.x.
- Git Bash para os comandos com `C:/...` e redirecionamento `<`.

## Primeira execução

```bash
cd C:/xampp/htdocs/controls
git pull origin main

# 1. Cria o banco controle e as tabelas
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/schema.sql

# 2. Cria o usuário padrão e os dados de demonstração
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/seed.sql

# 3. Confere os usuários criados
"C:/xampp/mysql/bin/mysql.exe" -u root -e "USE controle; SHOW TABLES; SELECT nome, email FROM usuarios;"
```

Depois:

1. Abra o XAMPP Control Panel e inicie **Apache** e **MySQL**.
2. Acesse `http://localhost/controls/`.
3. Entre com:
   - Email: `admin@controle.com.br`
   - Senha: `Contr013`
4. Com o usuário padrão, abra `http://localhost/controls/usuarios.php`.

## Atualizar banco já existente

Se o banco `controle` foi criado antes do perfil de administrador, adicione a coluna uma única vez:

```bash
"C:/xampp/mysql/bin/mysql.exe" -u root -e "USE controle; ALTER TABLE usuarios ADD COLUMN perfil VARCHAR(20) NOT NULL DEFAULT 'aluno' AFTER email; UPDATE usuarios SET perfil = 'admin' WHERE email = 'admin@controle.com.br';"
```

Depois importe o seed atualizado para gravar o perfil do usuário padrão.

## MySQL com senha no root

Use `-p` no final dos comandos:

```bash
"C:/xampp/mysql/bin/mysql.exe" -u root -p < sql/schema.sql
"C:/xampp/mysql/bin/mysql.exe" -u root -p < sql/seed.sql
```

## Alternativa pelo phpMyAdmin

1. Abra `http://localhost/phpmyadmin/`.
2. Importe `sql/schema.sql`.
3. Importe `sql/seed.sql`.

## Clone novo

```bash
cd C:/xampp/htdocs
git clone https://github.com/Fernanda-efraim/controls.git controls
cd controls
cp includes/config.example.php includes/config.php
```

Depois execute a importação do banco mostrada em "Primeira execução".

## Observação

O `includes/config.php` é local e não é versionado. O arquivo de exemplo já aponta para o banco `controle`.
