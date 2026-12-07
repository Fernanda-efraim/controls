# Comandos do EnemFlow

Guia rápido para preparar o banco e executar o projeto no XAMPP.

## Pré-requisitos

- XAMPP com Apache e MySQL/MariaDB.
- PHP 8.x.
- Git Bash para os comandos com `C:/...` e redirecionamento `<`.

## Primeira execução (banco novo)

```bash
cd C:/xampp/htdocs/controls
git pull origin main

# 1. Cria o banco controle e as sete tabelas
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/schema.sql

# 2. Cria o usuário padrão, as contas de demonstração e os dados fixos
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/seed.sql

# 3. Confere as tabelas e os usuários criados
"C:/xampp/mysql/bin/mysql.exe" -u root -e "USE controle; SHOW TABLES; SELECT nome, email, perfil FROM usuarios;"
```

Depois:

1. Abra o XAMPP Control Panel e inicie **Apache** e **MySQL**.
2. Acesse `http://localhost/controls/`.
3. Entre com:
   - Email: `admin@controle.com.br`
   - Senha: `Contr013`
4. Com o usuário padrão, abra `http://localhost/controls/usuarios.php`.

## Banco antigo (modelo de matérias)

Se o banco `controle` ainda tem a tabela `materias` e as questões ligadas a ela:

```bash
cd C:/xampp/htdocs/controls

# 1. Cria as tabelas novas e mantém as existentes
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/schema.sql

# 2. Migra as questões antigas para áreas e remove materias (executar uma única vez)
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/migracao-v2.sql

# 3. Regera as contas e os dados de demonstração
"C:/xampp/mysql/bin/mysql.exe" -u root < sql/seed.sql

# 4. Confere o resultado
"C:/xampp/mysql/bin/mysql.exe" -u root -e "USE controle; SHOW TABLES; SELECT COUNT(*) AS questoes FROM questoes;"
```

A migração mapeia o nome da matéria antiga para uma das quatro áreas do ENEM e usa a data de criação como `data_registro`. Faça backup antes: a tabela `materias` é removida.

## MySQL com senha no root

Use `-p` no final dos comandos:

```bash
"C:/xampp/mysql/bin/mysql.exe" -u root -p < sql/schema.sql
"C:/xampp/mysql/bin/mysql.exe" -u root -p < sql/seed.sql
```

## Alternativa pelo phpMyAdmin

1. Abra `http://localhost/phpmyadmin/`.
2. Importe `sql/schema.sql`.
3. Em banco antigo, importe `sql/migracao-v2.sql` uma única vez.
4. Importe `sql/seed.sql`.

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
