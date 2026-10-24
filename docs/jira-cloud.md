# Conectar o Notado ao Jira Cloud

Este guia liga o Notado a um site do Jira Cloud para que entregas, revisões e testes virem contribuições registradas, sem exigir nenhuma configuração especial no Jira. Ele funciona com qualquer fluxo de trabalho.

Tempo estimado: 20 minutos.

## Quem faz o quê

| Quem                                     | O que faz                                                                       | Quando                                 |
| ---------------------------------------- | ------------------------------------------------------------------------------- | -------------------------------------- |
| **Fornecedor do Notado** (quem implanta) | Cria o app OAuth no console da Atlassian e coloca as credenciais no `.env`      | Uma vez por implantação (passos 1 e 2) |
| **Admin do Jira da empresa cliente**     | Entra no Notado como administrador, clica em **Conectar com o Jira** e autoriza | Uma vez (passo 3)                      |
| **Admin do Notado**                      | Liga equipes aos projetos, confirma os status e vincula as pessoas              | Por equipe (passos 4 a 6)              |

O Notado lê o Jira **com as permissões de quem autorizou**: vê só os projetos que essa conta vê e nunca altera nada (os escopos são apenas de leitura). Por isso, o ideal é que a empresa autorize com uma conta dedicada à integração (ex.: `notado@empresa.com.br`) com permissão de **Navegar projetos** nos projetos das equipes. Assim, a integração não para se alguém sair da empresa.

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

## 1. Criar o app OAuth (fornecedor)

1. Entre em <https://developer.atlassian.com/console/myapps/> e clique em **Create › OAuth 2.0 integration**. Dê o nome `Notado`.
2. Em **Permissions**, adicione **Jira API** e, em **Configure**, marque só os escopos de leitura:
    - `read:jira-work`: projetos, issues, status e histórico
    - `read:jira-user`: pessoas do projeto, para o vínculo
3. Em **Authorization › OAuth 2.0 (3LO)**, cadastre a **Callback URL**. A tela **Administração › Jira** do Notado mostra a URL exata, que segue o formato `https://seu-notado.com/admin/jira/callback`.
    - Para desenvolvimento, crie um app separado com a callback `http://localhost:8000/admin/jira/callback`, assim as credenciais do cliente não ficam na sua máquina.
4. Em **Distribution**, ative **Sharing** e preencha os dados pedidos (fornecedor e política de privacidade). Sem isso, só a sua própria conta consegue autorizar o app. Até a Atlassian revisar o app, quem autoriza vê um aviso de "app não aprovado", o que é normal para uma POC.
5. Em **Settings**, copie o **Client ID** e o **Secret**.

## 2. Configurar o `.env` (fornecedor)

```dotenv
JIRA_CLIENT_ID=cole-o-client-id
JIRA_CLIENT_SECRET=cole-o-secret
```

Depois rode `php artisan config:clear`.

Não envie o `.env` para o git (ele já está no `.gitignore`). Os tokens de acesso que o Notado recebe da Atlassian ficam no banco, criptografados com a `APP_KEY`: se a `APP_KEY` mudar, será preciso reconectar.

## 3. Conectar com o Jira (admin da empresa)

1. No Notado, abra **Administração › Jira** e clique em **Conectar com o Jira**.
2. Na tela da Atlassian, entre com a conta que vai autorizar, escolha o site do Jira da empresa e clique em **Aceitar**.
3. De volta ao Notado, a tela mostra **Conectado a …** e a conta usada. Se a conta tiver acesso a mais de um site, escolha qual o Notado deve usar.

O Notado renova o acesso sozinho. A autorização só precisa ser refeita se alguém a revogar, se a conta perder acesso ou se o Notado ficar mais de 90 dias sem sincronizar. Nesses casos a tela pede para reconectar.

Para desconectar, use **Desconectar** no Notado. Para revogar também na Atlassian, a conta que autorizou remove o app em <https://id.atlassian.com/manage-profile/apps>.

## 4. Ligar a equipe ao projeto

1. No Notado, abra **Administração › Equipes**.
2. Crie ou edite a equipe e preencha **Projeto no Jira** com a chave do projeto (o prefixo das issues, ex.: `PROD` em `PROD-142`).
3. Clique em **Jira** na linha da equipe (ou em **Configurar**, na tela Administração › Jira). A tela deve mostrar **Conectado ao Jira**. Se aparecer um erro, veja [Problemas comuns](#problemas-comuns).

## 5. Confirmar o que cada status significa

Na mesma tela, em **O que cada status significa**:

1. Confira a sugestão para cada status do fluxo: **Revisão**, **Teste** ou **Nada especial**.
2. Clique em **Salvar mapeamento**.

Enquanto o mapeamento não é salvo, o Notado usa a sugestão automática. Se o time renomear ou criar status no Jira, volte aqui e salve de novo.

## 6. Vincular as pessoas

Em **Pessoas no Jira**:

1. Clique em **Vincular pelo e-mail**. O Notado vincula quem tem o mesmo e-mail nos dois sistemas.
2. Quem sobrar sem vínculo é porque o Jira não mostra o e-mail daquela pessoa (depende da visibilidade do perfil Atlassian). Escolha a conta na lista ao lado do nome.

Quem ainda não está em nenhuma equipe deve ser incluído antes, em **Administração › Pessoas**.

## 7. Importar

Clique em **Sincronizar agora**. A primeira leitura busca os últimos 30 dias. Para reler outro período:

```bash
php artisan notado:jira-sync --days=90
```

As contribuições aparecem no perfil de cada pessoa, em **Contribuições registradas**.

## 8. Manter a importação rodando

O Notado relê as issues concluídas **a cada 10 minutos** pelo agendador do Laravel:

- **Desenvolvimento:** deixe `php artisan schedule:work` rodando.
- **Produção:** configure o cron padrão do Laravel:

    ```cron
    * * * * * cd /caminho/do/notado && php artisan schedule:run >> /dev/null 2>&1
    ```

Esse modo não precisa de URL pública e funciona até em `localhost`.

## 9. Webhook (opcional, para atualizações em segundos)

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

| Mensagem                                      | O que fazer                                                                                                                     |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Falta configurar o app do Jira                | Faça os passos 1 e 2 e rode `php artisan config:clear`.                                                                         |
| A autorização expirou ou não começou por aqui | A tela da Atlassian ficou aberta tempo demais, ou o retorno veio de outra sessão. Clique em **Conectar** de novo.               |
| A Atlassian recusou a autorização             | Confira o Client ID e o Secret. A Callback URL cadastrada no console precisa ser exatamente a mostrada pelo Notado.             |
| Só a minha conta consegue autorizar           | Ative **Sharing** em **Distribution** no console da Atlassian (passo 1.4).                                                      |
| A autorização do Jira expirou ou foi revogada | Clique em **Reconectar com o Jira** em Administração › Jira.                                                                    |
| Recurso não encontrado no Jira                | A chave do projeto está errada, ou quem conectou não tem acesso ao projeto.                                                     |
| Ninguém recebe revisão ou teste               | Salve o mapeamento de status e confira se as pessoas estão vinculadas.                                                          |
| Contribuições de alguém não aparecem          | A pessoa precisa estar vinculada **antes** da sincronização. Depois de vincular, rode `php artisan notado:jira-sync --days=30`. |
