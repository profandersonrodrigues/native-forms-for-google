# Histórico de versões

## 0.1.0

- Primeira distribuição estável do plugin. Mantém o comportamento homologado na beta.3, os cadastros e o Apps Script 0.1.0-beta.3.
- [Atualização, homologação e limites operacionais](docs/versao-0.1.0.md).

## 0.1.0-beta.3

- Consulta automática de recibo após retorno incerto do Google e releitura direta em tentativas repetidas.
- Indicação de espera após 6 segundos no mesmo botão e medição Server-Timing em confirmações públicas.
- Teste de conexão indica versão do script e orientação de recusa aponta para a lista NFG_FORM_IDS.
- [Como atualizar os dois componentes e medir o envio](docs/confirmacao-beta-3.md).

## 0.1.0-beta.2

- Cadastro privado com migração do formulário 1, lista, edição e desativação individual.
- Uma implantação Google com lista de IDs autorizados e recibos separados por formulário.
- Mensagem de sucesso com editor visual, filtragem no servidor e no navegador.
- [Atualização e homologação](docs/multiplos.md).

## 0.1.0-beta.1

- Impede inicialização duplicada do formulário e mantém a operação em situações de confirmação incerta.
- Aplica os limites de texto do HTML no WordPress e rejeita chaves inesperadas no corpo da resposta.
- Amplia os testes de indisponibilidade, expiração e recuperação. Consulte docs/auditoria-beta-1.md.

## 0.1.0-alpha.10

- Mostra “Enviando…” somente no botão. Limpa avisos anteriores durante a nova tentativa e preserva a confirmação final.

## 0.1.0-alpha.9

- Separa a descrição inicial em parágrafos e preserva linhas vazias internas.
- Permite formatar localmente a apresentação com o editor do WordPress e voltar ao texto importado.

## 0.1.0-alpha.8

- Incorpora os estilos do formulário pelo WordPress e recupera a folha local quando o marcador de CSS está ausente.
- Destaca o título da seção ativa abaixo do título do formulário.

## 0.1.0-alpha.7

- Aceita o ID ou link de edição no primeiro campo e indica erros de preenchimento por campo antes de consultar o Google. Mantém o destino restrito à implantação oficial.

## 0.1.0-alpha.6

- Organiza as perguntas em cartões com opções verticais e botões de navegação consistentes.
- Isola os controles das regras do tema e protege a ocultação do campo antispam.
- Antecipa o CSS quando a página contém o shortcode habilitado. Preserva o carregamento sob demanda em outros contextos.

## 0.1.0-alpha.5

- Diferencia falhas do POST e da consulta do resultado no Google sem mostrar corpos HTTP ou URLs temporárias.
- Aceita códigos HTTP numéricos devolvidos como texto pelo transporte. Mantém a verificação de assinatura e dos dados da operação.
- Indica no painel por que o shortcode ainda está indisponível. A implantação da alpha.4 continua compatível.

## 0.1.0-alpha.4

- Shortcode, HTML semântico, estilos locais, navegação e mensagens em pt-BR.
- Envio assíncrono via REST, validação por percurso e controle de tentativas.
- Ativação explícita no WordPress e no Apps Script. Mensagem e destino local configuráveis.
- Atualize o Code.gs junto com o ZIP. A opção pública começa desativada.

## 0.1.0-alpha.3

- Leitura das seções, incluindo a inicial vazia, e saídas por alternativa.
- Prévia administrativa do percurso com seleção local e bloqueio de ciclos.
- Validação independente no WordPress e no Apps Script. Recibos por amostra ativa e revisão.
- Atualização conjunta do plugin e do Code.gs com reimportação obrigatória.

## 0.1.0-alpha.2

- Conexão administrativa assinada com Apps Script e teste de acesso.
- Importação e revisão de seis tipos de pergunta. Bloqueio de itens incompatíveis.
- Gravação de amostra mediante autorização, com reserva, recibo e releitura.
- Remoção da configuração local na desinstalação e testes com serviços simulados.

## 0.1.0-alpha.1

- Inicialização do plugin e diagnóstico administrativo com controle de acesso.
- Documentação de viabilidade, empacotamento e testes de ciclo de vida.
