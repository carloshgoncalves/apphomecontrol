# App Home Control

Sistema PHP nativo para controle financeiro doméstico.

## Estrutura

- `php/classes`: modelos e conexão com banco.
- `php/includes`: funções compartilhadas, sessão e CSRF.
- `telas`: páginas administrativas por módulo.
- `html`: partes comuns de layout.
- `public`: única pasta exposta pelo Apache, com front controller e assets.
- `database`: schema e carga inicial.

Copie `env.example.php` para `env.php` e ajuste os dados do MySQL.

Para produção, use `env.production.example.php` como referência e mantenha o arquivo real fora do Git.

## Acesso Local

Este projeto deve ser servido pelo Apache em:

`http://localhost/homecontrol`

O alias/link local deve apontar para:

`/home/carlos/dev/projetos/apphomecontrol/public`

No estado atual desta maquina, `/var/www/html/homecontrol` pertence ao root e ainda aponta para `/home/carlos/dev/projetos/apphomecontrol/migrador`. Como nao ha sudo sem senha na sessao do Codex, `migrador` foi criado como symlink temporario para `public`.

## Banco Local

Nesta maquina, o projeto foi importado no MySQL local na base `desenvolvimento`.

## Migrador FTP

O migrador envia arquivos apenas para dois destinos fixos:

- `public/` -> `/professorpapai.eti.br/homecontrol`
- restante do projeto -> `/apphomecontrol`

Esses destinos ficam travados em `migrador/atualizarFtp.php`; o `migrador/config.php` guarda apenas credenciais FTP e lista de ignorados. O script valida cada `ftp_mkdir`, `ftp_put` e atualização de data remota para impedir escrita fora dessas duas raízes.
