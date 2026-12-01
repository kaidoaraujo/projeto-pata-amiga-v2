## Conta existente no banco

- E-mail: `admin@pataamiga.com`
- Senha: `admin123`

A senha foi verificada contra o hash armazenado no banco original. O projeto não oferece cadastro público de contas; esta cópia mantém a conta de administrador que já existia no banco.

**Segurança:** o banco contém uma senha de teste conhecida e pode também conter registros pessoais. Não coloque este repositório como público nem deixe o serviço exposto ao público sem proteção adicional. Quem tiver acesso ao site pode entrar com a credencial acima; a aplicação não possui fluxo de criação de contas. Para uma instância pública, crie uma senha exclusiva e restrinja o acesso ou altere a autenticação antes de publicar.

O banco é versionado apenas nesta cópia intencionalmente. Se precisar zerar a instância de teste, apague o arquivo `database/bdPataAmiga.db` do disco persistente via shell do serviço e reinicie; a próxima inicialização sem arquivo existente copiará novamente o banco-semente da imagem. Faça isso somente se puder perder as alterações feitas desde a cópia inicial.

## Executar localmente

Requer PHP 8 ou superior e as extensões PDO_SQLite e Fileinfo. Na pasta do projeto, execute:

```bash
php -S localhost:8000
```

Abra `http://localhost:8000` e use as credenciais listadas acima.

## Dados e estrutura

- `database/bdPataAmiga.db`: banco original restaurado nesta cópia.
- `database/schema.sql` e `database/dados-exemplo.sql`: estrutura e dados para instalações novas.
- `api.php`: API consumida pelo painel.
- `Dockerfile`, `render.yaml` e `health.php`: configuração de implantação no Render.

Não abra `index.html` diretamente pelo explorador de arquivos: a aplicação precisa ser servida por PHP.
