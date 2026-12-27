# Verificação da Etapa 3 e da Etapa 4

## Execuções locais concluídas

- Sintaxe dos doze arquivos PHP com PHP 8.4.29 e WordPress-Core nos arquivos distribuídos com PHP_CodeSniffer 3.13.5 e WPCS 3.3.0.
- WordPress Playground, SQLite, WordPress 7.2 oficial servido localmente, PHP 8.2.36 com Kanso 1.0.5 na alpha.5. O ciclo com PHP 8.3.37 e Twenty Twenty-One 2.9 também foi verificado na alpha.4.
- Instalação e ativação pelo Playground, registro do shortcode sem a classe administrativa no carregamento público, diagnóstico, recusa de visitante e nonce inválido, desativação e exclusão com limpeza da opção. Os testes chamam as rotinas administrativas em PHP e não automatizam o navegador.

## Diagnósticos da alpha.5

O teste administrativo simula retorno do Google solicitando login, HTTP 403, HTML com HTTP 200, resposta denied, destino inesperado, tempo esgotado no POST e erro de DNS no GET. Verifica que informações privadas incluídas no erro simulado não chegam ao aviso. O teste com o Apps Script no editor do administrador abriu os 18 itens do formulário e confirmou a resposta assinada interna. Essa execução não atravessa a URL /exec nem verifica a chave no servidor WordPress.

## Fronteira da simulação

O teste em Node executa o próprio Code.gs em um contexto de testes. FormApp, propriedades, cache, bloqueio, ContentService e utilitários Google são simulados. O filtro pre_http_request do WordPress encaminha os corpos HTTP por arquivos temporários ao processo Node. Nenhum servidor Google recebe essas requisições. As assinaturas PHP e JavaScript usam implementações independentes. Os redirecionamentos de conteúdo são simulados.

Foram verificados os seis tipos de pergunta, acentos, escala iniciando em zero, estrutura inválida, itens GRID e DATE, opção Outro, preservação da última importação, prévia com escape de HTML e ausência do segredo no painel, nas opções e no envio. Também foram verificados assinatura incorreta, prazo expirado, destino indevido, repetição, mudança de revisão, teste sem autorização, formulário fechado, amostra inválida e bloqueio ocupado.

Na simulação isolada, o envio normal devolveu o recibo e uma segunda chamada o reutilizou. Uma exceção após a gravação e antes do recibo deixou a operação pendente e impediu nova gravação. Na integração com WordPress foram rejeitados HTML com status 200, redirecionamento externo, recibo adulterado e releitura sem registro. Ao perder a resposta HTTP após a gravação, uma repetição reconfirmou receipt-1. O teste simples produziu apenas uma gravação simulada por instalação.

## Evidência de navegação

O registro fornecido pelo administrador após executar diagnosticarSecoesNFG no Google mostrou seis seções, com 0, 2, 2, 4, 1 e 4 perguntas, respectivamente. A pergunta 9 na quinta seção oferece destinos 6 e SUBMIT. O diagnóstico indicou zero incompatibilidades. O script privado de homologação executado pelo administrador preparou os dois percursos, gravou as duas respostas no Forms e as releu. A segunda execução retornou os mesmos recibos e horários. O Sheets vinculado permaneceu com duas respostas. Isso valida o roteiro direto no Google. A nova rota pública do WordPress ainda precisa da homologação externa.

O teste automatizado reproduz a distribuição acima e exige todas as perguntas para verificar a omissão de campos obrigatórios. Confere destino inexistente, salto de seção, ciclo, obrigatória ativa ausente, seleção alterada sem prévia, rejeição de um valor injetado na seção pulada e descarte de valores antigos. O painel deve mostrar 13 ou 9 valores. Os dois envios precisam retornar recibos distintos e cada repetição deve recuperar o anterior. O contador final esperado é de seis gravações simuladas por instalação. São três administrativas e três públicas, incluindo duas pessoas com respostas iguais e identificadores independentes.

## Testes da interface e REST

As chamadas usam rest_do_request como visitante, dados fictícios e o próprio Code.gs com transporte local. O roteiro verifica habilitação, limpeza da autorização em mudança de esquema, vários IDs de instância, recursos condicionais, token inválido, origem, armadilha, limite, campos fora do percurso, alteração indevida da operação, sucesso e redirecionamento local.

Os testes de DOM usam jsdom 26.1.0 com o HTML real do shortcode. Exercitam associação de labels, mensagens, foco, escala zero, seis tipos, avanço e retorno, alteração de rota, bloqueio de duplo clique, falha e nova tentativa com corpo idêntico, sucesso e agendamento de destino local. Não testam layout renderizado, rolagem real, acessibilidade assistiva ou a navegação final do navegador.

## Reprodução em ambiente descartável

Use Node 24, zip e unzip. O WordPress da hospedagem não precisa dessas ferramentas. Comece com dist nova e execute na raiz do projeto de desenvolvimento. O Playground baixa o WordPress e componentes de teste.

```sh
sh build.sh
cp tests/*.php tests/playground.json dist/
node tests/google.mjs npx --yes @wp-playground/cli@3.1.72 run-blueprint --php=8.2 \
  --blueprint=dist/playground.json --blueprint-may-read-adjacent-files \
  --mount="$PWD/dist:/checks"
cat dist/result.txt
npm install --no-save --no-package-lock --ignore-scripts jsdom@26.1.0
node tests/interface.mjs
```

Para repetir a variação por tema, baixe [Kanso](https://downloads.wordpress.org/theme/kanso.1.0.5.zip) ou [Twenty Twenty-One](https://downloads.wordpress.org/theme/twentytwentyone.2.9.zip) para dist como tema.zip e acrescente este primeiro passo à lista steps da cópia local de playground.json.

```json
{"step":"installTheme","themeData":{"resource":"bundled","path":"tema.zip"},"options":{"activate":true}}
```

Para o teste isolado sem WordPress use `node tests/google.mjs`. O workflow automatiza o ciclo com o tema padrão, a sintaxe e o padrão de código. O GitHub Actions ainda não foi executado remotamente.

## Pendências de homologação

- Upload pelo painel, versão mínima WordPress 6.5 e ambiente Hostinger.
- Implantação autorizada do aplicativo da Web, redirecionamento HTTPS real, importação pelo WordPress, gravação, releitura e conferência independente da planilha conforme o [guia](integracao.md). Nenhuma implantação, credencial configurada pelo assistente ou gravação real nesta entrega.
- Conferir teclado, leitor de tela, celulares, zoom, contraste claro e escuro, páginas sem shortcode, redirecionamento e proteção contra abuso em hospedagem real.

## Interface alpha.6

WordPress Playground 7.2, PHP 8.2.36 e Kanso 1.0.5 com serviços Google simulados. O teste de interface em jsdom verifica também o contêiner oculto do campo antispam e um cartão por pergunta.

Verificação local no Chromium com HTML gerado pelo Playground, textos de exemplo, CSS do Kanso carregado após o plugin e cores claras e escuras simuladas. Em 320, 390 e 1024 px, verificar ausência de rolagem horizontal, ocultação de website, controles de seleção compactos e botões de pelo menos 44 px. Repetir no Safari e na instalação real após limpar o cache.

## Conexão na alpha.7

Em WordPress Playground 7.2 com PHP 8.2, a substituição do pacote alpha.5 pela alpha.6 com sobrescrita preservou a opção nfg_connection preenchida com uma configuração fictícia. O teste é independente da hospedagem real. A suíte da alpha.7 cobre o ID isolado, o link de edição, os links com seleção de conta e fragmento, além de rejeitar links de resposta, /dev, parâmetros na implantação e domínio diferente do permitido.

## Estilos da alpha.8

A integração imprime a folha pelo WordPress e verifica o marcador uma única vez. No Chromium local, o HTML gerado com essa folha e o CSS do Kanso carregado depois passou nos testes de largura, controles e botões em 320, 390 e 1024 px, com cores claras e escuras simuladas e requisições externas bloqueadas. Em outro cenário, sem a folha incorporada, o navegador recuperou uma única cópia do CSS com transporte local simulado. Safari, LiteSpeed e a hospedagem real ainda dependem de homologação.

## Introdução da alpha.9

No Playground com Kanso, foram conferidas quebras CR, LF, CRLF, linha vazia, escape de HTML do Google, gravação de ênfase local, remoção de atributos inseguros e restauração do original. Serviços Google simulados. No Chromium, a amostra formatada com CSS do Kanso em modo escuro simulado foi conferida em 320, 390 e 600 px, sem rolagem horizontal. A edição visual no painel da hospedagem e o Safari real ainda exigem homologação.

## Indicador de envio na alpha.10

Em jsdom, o primeiro envio e a tentativa após falha devem deixar somente o botão com “Enviando…”. O cartão de status fica vazio até a resposta. Cliques repetidos e novos eventos de envio enquanto a conexão está pendente não aumentam a contagem de requisições. No Chromium local, os dois percursos foram testados com resposta simulada e uma chamada por percurso, inclusive com clique adicional e requestSubmit. Não houve envio ao Google nesse teste.

## Etapa 4 · beta.1

Os ciclos de instalação, operação administrativa, shortcode, REST e remoção passaram no Playground WordPress 7.2, PHP 8.2.36 com Kanso 1.0.5 e Twenty Twenty-One. Cada ciclo verificou três registros administrativos e três públicos no simulador. As suítes incluem prazo do token, limites de texto, inicialização dupla, timeout do navegador e recuperação de confirmação. O bloqueio ocupado foi simulado sem carga simultânea real. Ver [auditoria](auditoria-beta-1.md).

## Beta.2 · Vários formulários

Executado em Playground WordPress 7.2, PHP 8.2.36, com Kanso e Twenty Twenty-One. Cada ciclo instalou e ativou o plugin, simulou a configuração legada da beta.1 no banco, verificou a continuidade antes da migração e repetiu a migração. Verificou dois cadastros, bloqueio de duplicado, token cruzado rejeitado, mensagem formatada filtrada, desativação isolada e remoção dos dois registros na desinstalação. Três gravações administrativas e quatro públicas por ciclo nos serviços Google simulados. O JavaScript foi testado em jsdom com os dois shortcodes na mesma página, recuperação de envios e redirecionamento. Sintaxe PHP e JS e WordPress-Core passaram.

Pendente em homologação externa da beta.2 — substituir o ZIP sobre uma cópia da instalação real, verificar o editor visual, os dois destinos reais e planilhas, o cache, os links de confirmação, o teclado e o celular conforme o [guia](multiplos.md). Os testes locais não usam credenciais Google nem gravam respostas reais.

## Beta.3 · Confirmação e latência

Ambiente real da beta.2, por relato do professor — dois formulários usados pelo celular em páginas independentes, respostas nas respectivas planilhas e confirmação após nova tentativa. Sem medição das etapas ou contagem independente de duplicatas.

Beta.3 local — WordPress Playground 7.2 e PHP 8.2.36 com Kanso e Twenty Twenty-One. A ponte descarta o retorno do primeiro POST de gravação do segundo formulário após o processamento. O WordPress recupera o registro com verify e devolve Server-Timing. Permanecem três gravações administrativas e quatro públicas por ciclo simulado. A suíte Node verifica consulta sem recibo, assinatura divergente, reserva pendente e recuperação sem nova leitura de perguntas. jsdom verifica o texto após seis segundos, bloqueio, recuperação manual após timeout e confirmações simultâneas em ordem inversa. Sintaxe e WordPress-Core passaram. Sem tráfego Google real. Para medir, consulte [o roteiro](confirmacao-beta-3.md).

## Versão 0.1.0

O ZIP estável passou no ciclo de instalação, operação e remoção em WordPress Playground 7.2, PHP 8.2.36 e Kanso. O Google foi simulado. Passaram também os testes de interface em jsdom, a sintaxe PHP e o WordPress-Core. Comparação dos arquivos do ZIP com a beta.3 confirmou mudanças somente na identificação da versão e readme.txt. O script do Google permaneceu idêntico. O teste com Twenty Twenty-One foi executado na beta.3. Evidências reais relatadas pelo professor e limites em [versão 0.1.0](versao-0.1.0.md).
