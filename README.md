# Notado

Plataforma de reconhecimento entre colegas. O Notado lê o trabalho que já acontece no Jira (entregas, revisões e testes), avisa quando uma contribuição merece ser reconhecida e facilita mandar um reconhecimento ligado a um valor da cultura da empresa.

## O que faz

- **Reconhecimentos**: qualquer pessoa reconhece um colega, escolhe um valor da cultura e a visibilidade (equipe, empresa, perfil ou privado). Os colegas podem celebrar o reconhecimento.
- **Feeds**: o da equipe (`/equipe`) e o da empresa (`/empresa`).
- **Contribuições do Jira**: issues concluídas viram contribuições de entrega (responsável), revisão e teste (quem tirou a issue do status marcado como revisão ou teste). Veja [docs/jira-cloud.md](docs/jira-cloud.md).
- **Gatilhos**: sugestões de quem reconhecer, como contribuições sem reconhecimento, primeira entrega, revisões, testes, aniversários e tempo de empresa.
- **Liderança**: métricas de reconhecimento da equipe para quem a gerencia.
- **Administração**: equipes, pessoas, conexão com o Jira por OAuth 2.0 (3LO) e mapeamento de status por equipe.
- **Conta**: login com e-mail e senha, verificação de e-mail, autenticação em dois fatores, passkeys e restrição de cadastro por domínio de e-mail.

## Stack

- PHP 8.3+ com Laravel 13, Fortify e Inertia
- React 19, TypeScript e Tailwind CSS 4
- SQLite por padrão; fila, cache e sessões no banco
- Pest, Larastan e Pint

## Rodar localmente

Requisitos: PHP 8.3+, Composer e Node 24 (veja `.nvmrc`).

```bash
composer setup                 # instala dependências, cria o .env, gera a APP_KEY, migra e compila o front
php artisan db:seed            # valores da cultura e dados de demonstração
composer dev                   # servidor, fila, logs e Vite
```

Abra <http://localhost:8000> e entre com `marina@notado.test` / `password` (dados de demonstração).

Para dar acesso de administração a alguém:

```bash
php artisan notado:make-admin pessoa@empresa.com.br
```

## Configuração

As variáveis próprias do Notado ficam no `.env` (veja [.env.example](.env.example)):

| Variável                       | Para quê                                                                  |
| ------------------------------ | ------------------------------------------------------------------------- |
| `NOTADO_ALLOWED_EMAIL_DOMAINS` | Domínios que podem se cadastrar, separados por vírgula. Vazio libera todos. |
| `JIRA_CLIENT_ID`               | Client ID do app OAuth da Atlassian                                       |
| `JIRA_CLIENT_SECRET`           | Secret do app OAuth da Atlassian                                          |
| `JIRA_WEBHOOK_SECRET`          | Segredo do webhook do Jira (`/webhooks/jira/{secret}`)                    |

O passo a passo da integração, com quem faz cada etapa, está em [docs/jira-cloud.md](docs/jira-cloud.md).

## Tarefas agendadas

Em produção, rode o agendador (`php artisan schedule:work`, ou `schedule:run` no cron a cada minuto) e um worker de fila (`php artisan queue:work`).

| Comando                         | Quando              | O que faz                                                    |
| ------------------------------- | ------------------- | ------------------------------------------------------------ |
| `notado:jira-sync`              | A cada 10 minutos   | Importa contribuições das issues concluídas. Aceita `--team=` e `--days=`. |
| `notado:occasion-triggers`      | Todo dia às 06:00   | Cria gatilhos de aniversário e tempo de empresa              |

## Testes e qualidade

```bash
composer test        # Pint, PHPStan e Pest
composer ci:check    # o mesmo do CI, mais lint e tipos do front
composer lint        # corrige o estilo do PHP
npm run check:fix    # corrige o estilo do front
```
