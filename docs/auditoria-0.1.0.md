# Revisão interna de segurança e confiabilidade da versão 0.1.0

A revisão interna não identificou impedimento para distribuir o pacote. O escopo inclui o plugin, o código do Apps Script e os testes locais. A configuração de produção, as cotas da conta e os controles de acesso às planilhas dependem de cada instalação.

## Evidências da revisão

- O ZIP passou no teste de integridade. Cada arquivo do pacote corresponde ao fonte local. Em relação à beta.3, mudaram apenas o arquivo principal do plugin e o readme. A implantação Google continua na beta.3.
- A verificação dos arquivos preparados para publicação procurou chaves privadas, tokens do GitHub, identificadores dos formulários usados na homologação e URLs reais de implantação. Nenhum desses dados foi identificado.
- A análise de sintaxe PHP e a verificação WordPress-Core do plugin passaram. As suítes locais verificaram assinaturas, validade temporal, lista de formulários, separação das operações, recibos e falhas após gravação com serviços simulados.
- Os testes de interface cobriram tempo esgotado, nova tentativa na mesma página e confirmações em ordem inversa. Os testes em WordPress descartável e a homologação relatada pelo responsável estão descritos em [testes](testes.md) e [versão estável](versao-0.1.0.md).

## Limites e operação

O controle de frequência é aproximado. A recuperação por recibo depende de manter a operação original. Recarregar a página pode iniciar outra operação. Consulte o Forms antes de repetir um envio incerto. A confirmação não garante o prazo de sincronização com o Sheets.

Mantenha o segredo fora do repositório, limite os editores e IDs autorizados e desative os envios administrativos de teste após a homologação. Confira as [orientações de integração](integracao.md) e a [recuperação por recibo](confirmacao-beta-3.md).

A revisão não incluiu certificação externa nem teste de carga. Dois formulários na mesma página foram testados apenas por simulação. Na homologação real cada formulário tinha sua própria página.
