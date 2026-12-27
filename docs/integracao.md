# Conectar e conferir o Google Forms

Este guia cobre a configuração e o teste administrativo. Para visitantes siga depois o [guia do shortcode](interface.md). Use um WordPress de testes com HTTPS e uma cópia descartável do formulário. A última operação grava uma resposta real e pode alimentar uma planilha. Não use dados de alunos. O teste não exige acesso ao terminal, projeto Google Cloud próprio ou cliente OAuth separado.

## 1. Preparar o formulário

1. Abra o Forms como editor e crie uma cópia. Para um teste completo, crie uma pergunta de cada tipo da tabela. Inclua ao menos uma obrigatória e uma opcional. Use títulos e alternativas fictícios.
2. Desative questionário avaliativo, coleta de e-mail, ordem aleatória e limite de uma resposta por pessoa. Remova restrições de domínio e login. Revise as permissões de respondentes manualmente. Publique a cópia para quem tiver o link e habilite respostas somente se ela puder ser pública.
3. Para testar desvios, use múltipla escolha e consulte [o guia de seções](secoes.md). Não use validação personalizada, alternativas “Outro”, imagens, vídeos, grades ou arquivos. Itens incompatíveis detectados bloqueiam a importação e aparecem com posição, título e tipo. A API não expõe todas as regras da interface Google.
4. Em **Respostas**, vincule uma planilha de testes nova. Registre a quantidade inicial de respostas e linhas. O vínculo é opcional.
5. Na barra do navegador, copie somente o trecho entre `/forms/d/` e `/edit`. O link encurtado e o endereço de preenchimento `/d/e/…/viewform` não servem.

| Pergunta | Valor enviado |
|---|---|
| Resposta curta e parágrafo | TESTE NFG |
| Múltipla escolha e lista | Primeira alternativa |
| Caixas de seleção | Primeira alternativa em uma lista |
| Escala linear | Limite inferior, inclusive zero |

Somente as perguntas no percurso recebem valor no teste. A escolha condicional pode ser alterada na prévia. O painel mostra os valores antes de gravar.

## 2. Configurar o Apps Script

1. Acesse [Apps Script](https://script.google.com/), escolha **Novo projeto** e cole o conteúdo completo de [Code.gs](../google-apps-script/Code.gs) no arquivo de código, removendo a função de exemplo. Salve. Use um projeto independente e dedicado à cópia.
2. Gere no seu gerenciador de senhas uma sequência aleatória exclusiva de 64 caracteres, usando letras e números. Não use frases, dados pessoais, a senha da conta nem chaves de outros serviços. Guarde-a fora do código e do chat.
3. Em **Configurações do projeto → Propriedades do script**, adicione e salve os valores abaixo. Não use propriedades do usuário.

| Nome | Valor |
|---|---|
| NFG_FORM_IDS | Lista completa de IDs de edição separados por vírgula. Veja o [guia de atualização](multiplos.md). |
| NFG_SECRET | Sequência privada gerada |
| NFG_ALLOW_TEST | Deixe ausente até autorizar uma gravação |

4. No editor, selecione **verificarConfiguracao** e clique em **Executar**. A função abre o formulário e lê os itens. Não execute doPost pelo editor. Confira a identidade do projeto e a solicitação de acesso antes de autorizar. Se houver aviso de aplicativo não verificado, confirme a origem e as políticas da organização antes de prosseguir.
5. A autorização do Forms Service permite ler e alterar formulários acessíveis à conta que implanta o projeto. O código restringe as chamadas aos IDs definidos. Prefira uma conta dedicada, limite os editores do projeto e não conceda acesso ao script a visitantes. Não há chamada direta à API do Sheets.
6. Em **Implantar → Nova implantação → Aplicativo da Web**, execute como proprietário e escolha **Qualquer pessoa** para aceitar a comunicação sem sessão Google. A URL é pública e o script verifica a assinatura das solicitações. Se a organização impedir acesso anônimo, interrompa a homologação nesse ambiente. Não reduza as políticas da organização.
7. Copie a URL HTTPS fornecida, no formato `https://script.google.com/macros/s/ID_DA_IMPLANTACAO/exec`. Não use a URL de desenvolvimento /dev. Ao mudar o código, use **Gerenciar implantações → Editar → Nova versão** e implante novamente.

## 3. Configurar o WordPress de testes

1. Faça backup do wp-config.php. No gerenciador de arquivos da Hostinger, abra o wp-config.php da instalação de testes. Antes da linha que encerra a edição, adicione a definição abaixo substituindo o texto entre aspas pelo segredo do passo 2. Não copie o segredo para o plugin, Git, capturas de tela ou tickets.

```php
define( 'NFG_SECRET', 'SUBSTITUA_PELO_SEGREDO_GERADO' );
```

2. Salve sem alterar as demais definições. O exemplo literal é recusado. São aceitos de 43 a 128 caracteres entre letras ASCII, números, hífen e sublinhado. O painel não recebe nem exibe o segredo.
3. Instale o ZIP do plugin e abra **Formulários Google → Adicionar novo** com permissão de gerenciar opções. Informe o ID do formulário e a URL /exec, salve e clique em **Testar conexão**. O teste de conexão somente confirma leitura.
4. Clique em **Importar ou atualizar estrutura**. Confira título, descrição, ordem, obrigatoriedade, textos de ajuda, opções e rótulos de escala. Uma importação inválida preserva a última estrutura válida. Mudar o destino salvo apaga a estrutura anterior no WordPress.

## 4. Demonstrar um registro

1. Somente quando puder gravar na cópia, defina a propriedade do script **NFG_ALLOW_TEST** com o valor **YES**. Não é necessário alterar o código.
2. Confira os dados exibidos, marque a confirmação e clique em **Enviar ou verificar resposta de teste**. O script exige a estrutura atual e os valores exatos de homologação.
3. Aguarde o ID confirmado no painel. A confirmação exige a assinatura da resposta, o ID retornado por submit e a releitura do registro pelo ID com data de envio.
4. Em **Forms → Respostas → Individual**, confira o aumento de uma resposta, o horário e os seis valores. Na planilha vinculada, confira separadamente a nova linha com os mesmos valores. Pode haver atraso. Não reenvie para forçar a sincronização.
5. Remova **NFG_ALLOW_TEST**. Ao repetir a confirmação com a mesma estrutura e a mesma amostra, o script deve reconfirmar o mesmo ID. Confira que as contagens permanecem iguais. Não há escrita paralela na planilha.

A reserva usa o ID do formulário, a revisão da estrutura e a amostra ativa. Editar a descrição, as perguntas ou outras partes importadas pode habilitar um novo teste. Não faça isso para contornar uma falha de comunicação. Se aparecer “registro não confirmado”, preserve o projeto e suas propriedades e confira os dois destinos. O estado pending impede reenvio após falha entre a gravação e o salvamento do recibo. Se o recibo tiver sido salvo, repetir a mesma operação consulta o registro. Não há garantia de transação atômica entre os serviços.

## 5. Diagnóstico

| Sintoma | Verificação |
|---|---|
| Botões indisponíveis | Constante privada válida, conexão salva e usuário administrador |
| Falha de comunicação ou tela de login | URL /exec, implantação atual, acesso anônimo, IDs, segredo nos dois lados, relógio do servidor com diferença inferior a 180 segundos |
| Erro de transporte | HTTPS de saída para script.google.com e script.googleusercontent.com, firewall, limite de 20 segundos por chamada e resposta de até 1 MiB |
| Importação bloqueada | Confira a lista de itens e as opções do Forms. São aceitos de 1 a 300 itens compatíveis |
| Teste desativado ou formulário fechado | NFG_ALLOW_TEST, publicação e recebimento de respostas |
| Estrutura modificada | Confira se houve gravação antes de reimportar |
| Recibo sem nova linha | Confirme o vínculo da cópia com a planilha correta, aguarde e confira o horário. Não há confirmação automática do Sheets |
| Registro incerto | Confira Forms e Sheets. Não apague a reserva. Se persistir, interrompa o teste e investigue as execuções no Apps Script |

No Apps Script, consulte **Execuções**. Não ative logs de corpos HTTP, respostas ou segredos. A URL pública continua sujeita a consumo de cotas por tráfego indesejado. O script serializa as operações com espera máxima de três segundos. A documentação do Google informa 6 minutos por execução, 500 KB por armazenamento de propriedades e 50 mil leituras ou gravações diárias de propriedades em contas pessoais, com limites diferentes no Workspace. Consulte [cotas vigentes](https://developers.google.com/apps-script/guides/services/quotas).

## 6. Revogar, substituir e limpar

- Para suspender gravações, remova NFG_ALLOW_TEST e NFG_ALLOW_PUBLIC e desative o shortcode. Para interromper o acesso, arquive a implantação em **Gerenciar implantações**. Revogue a autorização do projeto nas configurações de segurança da conta Google se necessário.
- Para rotacionar o segredo, suspenda o teste, gere outro segredo, substitua NFG_SECRET nas propriedades e no wp-config.php, teste a conexão e preserve os recibos. Se houver suspeita de comprometimento, arquive a implantação antiga e revise os editores e permissões.
- O WordPress mantém a implantação e o índice em uma opção sem carregamento automático e as configurações em metadados de posts privados. Um aviso por administrador pode conter o recibo ou itens incompatíveis por até dois minutos. O script mantém uma reserva ou ID por revisão e amostra em propriedades nfg.test.* até limpeza manual. O cache de identificadores de requisição expira em 370 segundos e pode ser descartado antes. Não há histórico local de respostas.
- Ao encerrar, arquive a implantação, confira pendências e remova as propriedades do projeto descartável. Apague a constante do wp-config.php se não for mais necessária. Desinstalar o plugin remove a opção local do site, sem remover o projeto Google, a constante ou dados de Forms e Sheets. Elimine as cópias e backups de teste conforme sua política de retenção.
