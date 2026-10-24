# Conectar o Notado ao Jira Cloud

Este guia liga o Notado a um site do Jira Cloud para que entregas, revisões e testes virem contribuições registradas, sem exigir nenhuma configuração especial no Jira. Ele funciona com qualquer fluxo de trabalho.

Tempo estimado: 15 minutos. Você precisa de acesso de administrador no Notado e de uma conta Atlassian com acesso aos projetos que serão lidos.

## Como o Notado lê o Jira

O Notado só olha issues **concluídas** (categoria de status "Done") dos projetos ligados às equipes e registra:

| Contribuição | Quem recebe                                                          |
| ------------ | -------------------------------------------------------------------- |
| Entrega      | O responsável (assignee) pela issue quando ela foi concluída         |
| Revisão      | Quem tirou a issue de um status que a equipe marcou como **Revisão** |
| Teste        | Quem tirou a issue de um status que a equipe marcou como **Teste**   |

Cada time nomeia os status de um jeito ("Code Review", "Em revisão", "QA", "Homologação"…). Por isso o mapeamento é feito por equipe, na tela do Notado. O Notado sugere a marcação pelos nomes, e o administrador confirma.

Algumas regras:

- O próprio responsável não recebe revisão nem teste da própria issue.
- Pessoas que não estão vinculadas a uma conta do Jira são ignoradas.
- Reimportar uma issue não duplica nada.
- Ajuda entre colegas não existe no Jira e não é importada.

## 1. Criar o token de API

1. Entre em <https://id.atlassian.com/manage-profile/security/api-tokens> com a conta que o Notado vai usar. O ideal é uma conta de serviço com permissão de **Navegar projetos** nos projetos das equipes.
2. Clique em **Criar token de API**, dê um nome (ex.: `Notado`) e escolha a validade.
3. Copie o token. Ele não é mostrado de novo. Anote a data de expiração para renovar antes dela.

## 2. Configurar o `.env`

```dotenv
JIRA_URL=https://suaempresa.atlassian.net
JIRA_EMAIL=conta-do-token@suaempresa.com
JIRA_API_TOKEN=cole-o-token-aqui
```

Depois rode `php artisan config:clear`.

Não envie o `.env` para o git. Ele já está no `.gitignore`.

## 3. Ligar a equipe ao projeto

1. No Notado, abra **Administração › Equipes**.
2. Crie ou edite a equipe e preencha **Projeto no Jira** com a chave do projeto (o prefixo das issues, ex.: `PROD` em `PROD-142`).
3. Clique em **Jira** na linha da equipe. A tela deve mostrar **Conectado ao Jira**. Se aparecer um erro, veja [Problemas comuns](#problemas-comuns).

## 4. Confirmar o que cada status significa

Na mesma tela, em **O que cada status significa**:

1. Confira a sugestão para cada status do fluxo: **Revisão**, **Teste** ou **Nada especial**.
2. Clique em **Salvar mapeamento**.

Enquanto o mapeamento não é salvo, o Notado usa a sugestão automática. Se o time renomear ou criar status no Jira, volte aqui e salve de novo.

## 5. Vincular as pessoas

Em **Pessoas no Jira**:

1. Clique em **Vincular pelo e-mail**. O Notado vincula quem tem o mesmo e-mail nos dois sistemas.
2. Quem sobrar sem vínculo é porque o Jira não mostra o e-mail daquela pessoa (depende da visibilidade do perfil Atlassian). Escolha a conta na lista ao lado do nome.

Quem ainda não está em nenhuma equipe deve ser incluído antes, em **Administração › Pessoas**.

## 6. Importar

Clique em **Sincronizar agora**. A primeira leitura busca os últimos 30 dias. Para reler outro período:

```bash
php artisan notado:jira-sync --days=90
```

As contribuições aparecem no perfil de cada pessoa, em **Contribuições registradas**.

## 7. Manter a importação rodando

O Notado relê as issues concluídas **a cada 10 minutos** pelo agendador do Laravel:

- **Desenvolvimento:** deixe `php artisan schedule:work` rodando.
- **Produção:** configure o cron padrão do Laravel:

    ```cron
    * * * * * cd /caminho/do/notado && php artisan schedule:run >> /dev/null 2>&1
    ```

Esse modo não precisa de URL pública e funciona até em `localhost`.

## 8. Webhook (opcional, para atualizações em segundos)

Só vale a pena com o Notado publicado numa URL acessível pela internet. Com o webhook, uma issue concluída aparece em segundos em vez de até 10 minutos.

1. Gere um segredo e coloque no `.env`:

    ```bash
    php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
    ```

    ```dotenv
    JIRA_WEBHOOK_SECRET=o-valor-gerado
    ```

2. No Jira, como administrador do site: **Configurações › Sistema › WebHooks › Criar um WebHook**.
    - **URL:** `https://seu-notado.com/webhooks/jira/o-valor-gerado`
    - **Eventos:** _Issue › atualizada_
    - **JQL (opcional):** `project in (PROD, OPS)` para limitar aos projetos das equipes
3. Mantenha um worker da fila rodando: `php artisan queue:work`.

O webhook não confia no conteúdo que recebe. Ele só avisa o Notado para reler aquela issue pela API, então uma chamada forjada causa no máximo uma leitura extra. Webhooks criados pela interface do Jira não são assinados: quem protege é o segredo na URL. Se o Jira enviar o cabeçalho `X-Hub-Signature`, o Notado também confere a assinatura.

Para testar o webhook em `localhost`, use um túnel como `cloudflared tunnel` ou `ngrok`. Ou simplesmente dispense o webhook: a sincronização periódica já cobre.

## Problemas comuns

| Mensagem                             | O que fazer                                                                                                                     |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------- |
| O Jira ainda não está configurado    | Preencha as três variáveis do passo 2 e rode `php artisan config:clear`.                                                        |
| O Jira recusou as credenciais        | O e-mail precisa ser o da conta que criou o token. Verifique se o token não expirou.                                            |
| Recurso não encontrado no Jira       | A chave do projeto está errada, ou a conta do token não tem acesso ao projeto.                                                  |
| Não foi possível conectar            | Confira o `JIRA_URL` (com `https://` e sem barra no final).                                                                     |
| Ninguém recebe revisão ou teste      | Salve o mapeamento de status e confira se as pessoas estão vinculadas.                                                          |
| Contribuições de alguém não aparecem | A pessoa precisa estar vinculada **antes** da sincronização. Depois de vincular, rode `php artisan notado:jira-sync --days=30`. |
