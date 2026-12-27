# Revisão interna de segurança e confiabilidade · 0.1.0-beta.2

## Parecer

Prosseguir com homologação controlada. O responsável confirmou a ativação conjunta e o funcionamento do segundo formulário após corrigir a implantação. A captura do primeiro mostrou parágrafos, negrito, itálico e marcador no Kanso. Ainda falta confirmar a correspondência exata dos dois envios com os registros reais e o comportamento conjunto na mesma página.

## Verificações

- O ZIP distribuído corresponde aos arquivos locais incluídos e o Code.gs coincide com o texto entregue. A verificação WordPress-Core passou.
- O teste adicional em jsdom inicia duas submissões com textos distintos, confirma a segunda primeiro e verifica os destinos, tokens, identificadores de operação, preservação do texto pendente e mensagens independentes. Usa HTML gerado anteriormente no Playground e transporte simulado, sem redirecionamento.
- A suíte local de Code.gs passou com serviços simulados, incluindo lista de IDs, reutilização de recibos, concorrência, falhas e submissões por caminhos diferentes. O ciclo anterior de instalação e remoção em Kanso e Twenty Twenty-One está em docs/testes.md.
- O WordPress confere a assinatura, o formulário, a operação pública, a revisão e o recibo para confirmar o envio. O script restringe os IDs, reserva a operação e relê a resposta no Forms. O recebimento no Sheets deve ser conferido separadamente.
- A troca de URL exige desativação prévia no painel. O aviso de recusa ainda menciona o nome singular. Conferir NFG_FORM_IDS e a URL completa da implantação. Controlar os editores, preservar a chave em local privado e manter NFG_ALLOW_TEST desabilitada após testes.

## Cuidados para liberação

1. Na mesma página, deixar os dois redirecionamentos vazios. A navegação automática após cerca de 1,2 s afeta a página toda e pode interromper o preenchimento ou a exibição da outra confirmação. Se precisar redirecionar, usar páginas separadas.
2. Conferir os registros já feitos. Cada amostra deve aparecer uma única vez no Forms correspondente e na respectiva planilha vinculada, sem aparecer no outro destino. Em caso de dúvida, consultar os registros antes de reenviar.
3. Validar no celular e em janela privada a preservação dos campos do segundo formulário após enviar o primeiro. Usar apenas amostras fictícias. Verificar cache inferior a 24 horas e POST fora do cache.
4. O limite de dez requisições por formulário e IP por minuto é aproximado. A proteção contra duplicidade depende da operação original. A conta Google compartilha cotas entre formulários. A revisão não incluiu teste de carga, acesso às respostas reais ou alterações na hospedagem.
