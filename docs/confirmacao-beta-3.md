# Atualização e teste de confirmação · 0.1.0-beta.3

Na beta.2, o professor confirmou o uso no celular com um formulário por página e respostas nas duas planilhas. Houve demora e a confirmação só apareceu na segunda tentativa. A captura não identifica se a primeira operação já tinha gravado, nem em qual trecho a comunicação falhou. Antes de testar de novo, confira a quantidade de linhas correspondentes às tentativas anteriores e os horários no Forms e no Sheets.

## Atualizar sem perder os dois cadastros

1. Em homologação, guarde o ZIP anterior, faça backup do banco e anote o número da versão atual da implantação. Mantenha as propriedades, inclusive NFG_SECRET e NFG_FORM_IDS.
2. No WordPress, abra Formulários Google → Configurações. Localize no Apps Script, em Implantar → Gerenciar implantações, a implantação com **exatamente a mesma URL /exec**. Se não encontrar, confira o projeto antes de prosseguir.
3. No projeto correspondente, substitua o conteúdo de Code.gs pelo arquivo da beta.3. Salve e execute verificarConfiguracao. Edite a implantação encontrada pelo lápis, escolha Nova versão e implante. A URL permanece igual. Preserve a execução como proprietário e o acesso já configurado. Não é preciso desativar os formulários para manter a URL.
4. No WordPress, envie o ZIP instalável e escolha substituir a versão atual. **Não exclua o plugin.** Limpe o cache do LiteSpeed, inclusive o JavaScript otimizado. Não é necessário reimportar as perguntas.
5. Em cada cadastro, clique em Testar conexão. Procure a indicação Apps Script 0.1.0-beta.3. Se aparecer aviso de atualização, confira a versão da implantação que atende à URL salva. O número interno do Google é independente da versão do plugin.

## O que mudou

- Depois de 6 segundos, o mesmo botão indica que aguarda confirmação. O navegador mantém o limite de 45 segundos.
- No envio público, o WordPress aguarda até 20 segundos no POST ao Google e até 7 no GET do resultado. Quando o retorno é incerto e a chamada levou menos de 28 segundos, faz uma única consulta assinada de recuperação. A consulta tem limites de 6 e 3 segundos, respectivamente. São limites por chamada, sujeitos à rede e aos limites da hospedagem.
- Essa consulta reencaminha os mesmos valores ao script autorizado para conferir a assinatura do recibo. Nunca cria uma resposta. Um recibo correspondente permite reler o registro pelo ID e conferir a data sem reconstruir o formulário. Uma reserva pendente ou uma resposta sem confirmação mantém o envio incerto. A consulta pode acrescentar espera em caso de falha e consome cota do script.
- Se a conexão do navegador cair, o WordPress pode não conseguir entregar a confirmação. Mantenha a aba aberta e use Tentar novamente na mesma página. O botão reutiliza a operação por até 24 horas e pode gravar caso nenhuma reserva exista. Uma nova aba ou recarga gera outra operação. Se a dúvida persistir, confira o Forms antes de recomeçar.
- A versão evita releituras no caminho de recuperação. No primeiro envio, ainda verifica a estrutura atual, valida a rota e relê o registro. Não há garantia de tempo de resposta. As planilhas recebem os dados pela integração do próprio Google.

## Como medir

Use uma amostra fictícia diferente por formulário, cada um em sua página. Comece por um de cada vez, no celular, em janela privada. Anote horário, segundos até a confirmação e se precisou tocar de novo. Verifique uma resposta nova por amostra, apenas no destino correspondente.

Em Apps Script → Execuções, compare a duração e o estado das chamadas doPost no mesmo horário. Uma segunda execução pode ser a consulta de recibo. O estado Concluído sozinho não prova gravação. Em um computador, o cabeçalho Server-Timing da resposta REST de sucesso informa nfg_submit e, quando houve recuperação, nfg_verify em milissegundos. Os tempos incluem a comunicação entre WordPress e Google. Não compartilhe corpos das requisições, dados pessoais, chaves ou URLs temporárias.

Se precisar reverter, restaure o ZIP beta.2 por substituição e selecione a versão anterior da mesma implantação. Limpe o cache. Não apague propriedades de recibo durante a reversão.
