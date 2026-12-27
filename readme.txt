=== Native Forms for Google ===
Requires at least: 6.5
Requires PHP: 8.2
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Formulários nativos com seis tipos de perguntas, seções e navegação condicional.

== Installation ==
1. Instale o ZIP em homologação. Substitua a versão anterior sem excluir.
2. Configure NFG_SECRET no wp-config.php e NFG_FORM_IDS com todos os IDs separados por vírgula no Apps Script da beta.3.
3. Em Formulários Google > Adicionar novo, salve o ID e a URL /exec compartilhada, teste e importe.
4. Para o teste público, defina NFG_ALLOW_PUBLIC como YES no script e habilite o shortcode no painel.
5. Insira [native_google_form id="1"] em uma página de homologação. Use HTTPS e JavaScript.

== External services ==
O WordPress envia a estrutura solicitada e as operações administrativas ao Apps Script do proprietário.
Ao confirmar, o visitante envia suas respostas ao site, que valida e repassa ao Google Forms pelo script.
Pode haver registro no Sheets vinculado. Informe a finalidade e a retenção ao visitante.
Política https://policies.google.com/privacy
Termos https://policies.google.com/terms

== Changelog ==
= 0.1.0 =
Versão estável para formulários em páginas separadas. Mantém o Apps Script 0.1.0-beta.3 e as configurações existentes.
= 0.1.0-beta.3 =
Consulta automática de recibo após falha de confirmação, identificação da versão e indicação de espera.
= 0.1.0-beta.2 =
Vários formulários, migração do shortcode 1 e editor de mensagem de sucesso por formulário.
= 0.1.0-beta.1 =
Limites de texto alinhados ao navegador, proteção contra inicialização dupla e recuperação de envios incertos.
= 0.1.0-alpha.10 =
Indicação de envio apenas no botão, inclusive ao tentar novamente.
= 0.1.0-alpha.9 =
Parágrafos na apresentação e editor opcional de formatação no WordPress.
= 0.1.0-alpha.8 =
Estilos incorporados à página e recuperação automática do CSS ausente.
= 0.1.0-alpha.7 =
Aceita o link de edição do Forms e indica qual campo corrigir.
= 0.1.0-alpha.6 =
Cartões por pergunta, controles isolados e correção da visibilidade do campo antispam.
= 0.1.0-alpha.5 =
Diagnóstico de comunicação e indicação das etapas pendentes no painel. Compatível com Code.gs da alpha.4.
= 0.1.0-alpha.4 =
Shortcode, controles acessíveis, envio pela REST API e confirmação com redirecionamento opcional.
= 0.1.0-alpha.3 =
Seções, navegação condicional e prévia de cada percurso.
= 0.1.0-alpha.2 =
Comunicação autenticada, seis tipos de pergunta e teste de gravação com releitura.
= 0.1.0-alpha.1 =
Diagnóstico administrativo local.
