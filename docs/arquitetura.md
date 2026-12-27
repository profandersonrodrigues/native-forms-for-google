# Arquitetura e limites

## Viabilidade

A arquitetura é viável para formulários públicos simples cujo responsável possa implantar um Web App. A versão 0.1.0-alpha.5 implementa o shortcode, a rota de envio e a administração. A integração foi validada localmente com serviços Google simulados. A conferência externa permanece pendente.

## Implementação

A navegação condicional e a validação por percurso estão descritas no [guia de seções](secoes.md).

O painel usa admin-post.php. A permissão e o nonce vinculado à configuração são verificados antes da operação. Os módulos de configuração são exclusivos do contexto administrativo. O registro do shortcode e da rota REST também ocorre em contexto público. A prévia escapa os campos importados e preserva os valores exatos das opções no servidor.

O protocolo transporta duas strings, body e mac. A assinatura HMAC-SHA256 cobre o prefixo request: ou response: e o JSON UTF-8 original, sem reserialização. O servidor compara a ação, o formulário e o identificador aleatório de 128 bits da solicitação. O Apps Script confere o horário, a assinatura e o formulário antes de acessar o Forms. O cache de curta duração é uma proteção adicional contra repetição. A reserva persistente sob bloqueio protege a gravação mesmo se houver descarte de cache.

A versão administrativa limita a gravação a uma gravação por combinação de revisão e amostra ativa. A validação atual compara exatamente a amostra e a estrutura antes de gravar. O fluxo público usa uma chave por operação e valida os valores permitidos de cada campo. Consulte os [limites de repetição e retenção](interface.md). O gerenciamento de reservas de teste e a limpeza manual constam no [guia](integracao.md).

## Fluxo de dados

1. Um administrador com `manage_options` configura uma conexão e importa manualmente a estrutura. Alterações por POST com nonce e verificação de capacidade. O ID vem da URL de edição do Forms. Cada número local aponta para um post privado nfg_form por meio de nfg_registry. O primeiro preserva o shortcode da beta.1. A implantação é compartilhada. A estrutura, habilitação, introdução, confirmação e destino ficam nos metadados de cada post.
2. O WordPress chama um único Web App. O Forms Service atende leitura e escrita com a autorização do implantador. Isso dispensa um segundo cliente OAuth para a API REST do Google, que só oferece get e list em forms.responses. A conta deve ter acesso de edição. A autorização do serviço Forms pode alcançar outros formulários dessa conta. Preferir conta dedicada e fixar a lista de IDs permitidos também no script.
3. FormApp.openById e getItems fornecem os itens em ordem. Mapear TEXT, PARAGRAPH_TEXT, MULTIPLE_CHOICE, CHECKBOX, LIST e SCALE por ID estável, com títulos, ajuda, opções, limites, rótulos e obrigatoriedade. Preservar título e descrição do formulário. Armazenar localmente apenas a estrutura validada e a configuração. Em caso de tipos desconhecidos, informar posição, nome e tipo e bloquear a substituição. Conferir a versão da estrutura antes de enviar.
4. O shortcode `[native_google_form id="1"]` usa HTML semântico gerado no servidor. O bloco Shortcode já existe. Carregar CSS e JS somente onde houver renderização. Usar labels, fieldset e legend, erros vinculados por aria-describedby, região de estado e foco no primeiro erro. Usar herança, classe wp-element-button e variáveis de espaçamento com fallback em em. Encapsular seletores em .nfg-form. Variáveis, bordas e aparência escura dependem do tema.
5. O navegador envia por POST para uma rota REST pública local registrada em rest_api_init com permission_callback explícito. Validar formato, tamanho, tipo, obrigatoriedade, alternativas e limites no servidor e conferir novamente no script. Manter valores em erro recuperável e bloquear duplo clique. Não aceitar IDs Google, URLs ou regras vindas do visitante.
6. Construir FormResponse via createResponse e withItemResponse, chamar submit uma vez e verificar getId e form.getResponse(id). Só aceitar confirmação autenticada vinculada à operação e ao formulário. HTTP 200, HTML de login, ID ausente ou timeout não confirmam sucesso. Só então permitir redirecionamento local validado. A planilha vinculada continua sob gestão do Forms. Conferir a linha separadamente, sem escrita paralela no Sheets.

## Segurança e falhas previstas

- Implantação como proprietário com acesso anônimo, quando permitido pela organização. O endereço público pode receber tráfego indevido e consumir cotas mesmo com autenticação interna. Se a política exigir login do visitante, essa implantação não atende ao fluxo.
- HTTPS com wp_safe_remote_post, origem exata script.google.com e caminho de implantação /macros/s/…/exec. Validar o redirecionamento do Content Service para script.googleusercontent.com e buscar o resultado por GET sem reenviar corpo ou segredo.
- HMAC-SHA256 sobre bytes bem definidos do corpo com ação, data, identificador aleatório e ID autorizado. Usar e.postData.contents, pois o evento documentado não expõe cabeçalhos arbitrários. Verificar validade temporal e repetição. Segredo aleatório fora do código em Script Properties e configuração privada do servidor. Restringir editores, trocar nos dois lados e revogar a implantação comprometida.
- Separar proteção contra repetição da assinatura e deduplicação da resposta. Reutilizar a chave de operação numa tentativa de recuperação. Sob LockService, reservar a chave antes de submit e guardar estado e recibo mínimos com expiração e limpeza. Se a gravação ocorrer antes de salvar o recibo, manter pendência para conferência manual. Não repetir automaticamente. Não há transação atômica entre Forms e Properties nem garantia absoluta de envio único.
- Limitar frequência e tamanho antes de chamar o Google, combinar campo armadilha com verificação de origem quando disponível. Nonce público não identifica um visitante. Evitar histórico e logs de respostas, credenciais ou identificadores pessoais. Definir retenção curta dos controles temporários. O operador deve informar finalidade, base legal, destinatários e retenção, inclusive no Forms, Sheets e backups.

## Limites a homologar

Excluir quizzes, uploads, opção aberta “Outro”, coleta automática de e-mail e restrições por conta. Não prometer equivalência de validações personalizadas da interface Google. Revisar manualmente recursos que o serviço não expõe. O envio por script não dispara automaticamente gatilhos instaláveis de envio. Verificar cotas por conta, execução simultânea, duração e armazenamento de propriedades, além do timeout e HTTPS de saída da Hostinger.

## Referências oficiais consultadas

- [Plugin Developer Handbook](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/), [REST API](https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/), [Block Editor](https://developer.wordpress.org/block-editor/reference-guides/core-blocks/#shortcode) e [Global Styles e theme.json](https://developer.wordpress.org/themes/global-settings-and-styles/styles/).
- [Google Forms API](https://developers.google.com/workspace/forms/api/reference/rest), [Form](https://developers.google.com/apps-script/reference/forms/form) e [FormResponse](https://developers.google.com/apps-script/reference/forms/form-response).
- [Web Apps](https://developers.google.com/apps-script/guides/web), [Content Service](https://developers.google.com/apps-script/guides/content), [gatilhos](https://developers.google.com/apps-script/guides/triggers/installable) e [cotas vigentes](https://developers.google.com/apps-script/guides/services/quotas).
