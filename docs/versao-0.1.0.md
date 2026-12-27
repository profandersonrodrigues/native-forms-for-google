# Native Forms for Google 0.1.0

## Atualização a partir da beta.3

O pacote estável mantém o código de envio e as configurações homologados. O teste de conexão continua mostrando **Apps Script 0.1.0-beta.3**. Essa é a versão esperada do componente Google.

1. Faça backup do banco e dos arquivos e guarde o ZIP anterior.
2. Em Plugins → Adicionar plugin → Enviar plugin, escolha native-forms-for-google-0.1.0.zip. Confirme a substituição. **Não exclua o plugin**, pois a desinstalação remove os cadastros locais.
3. Mantenha a implantação atual, a URL /exec e as propriedades do Apps Script. Os dois formulários podem permanecer ativos. Os shortcodes e as mensagens continuam válidos.
4. Limpe o cache do LiteSpeed e confira em Formulários Google → Todos os formulários a versão 0.1.0, os dois cadastros e seus estados. Use Editar → Testar conexão em cada um. Esse teste não envia respostas.
5. Abra as páginas em janela privada e confira a apresentação e a navegação. Se houver regressão, substitua pelo ZIP beta.3 e limpe o cache. A atualização da beta.3 não exige migração de dados.

## Evidências e limites

O professor relatou uso no celular com dois formulários ativos, em páginas separadas, e registros nas respectivas planilhas. Na rodada da beta.3, o intervalo estimado foi de 6 a 12 segundos, com confirmação automática e uma linha por envio. Esses tempos descrevem os testes relatados. O número de amostras e a latência em períodos de pico são desconhecidos.

Aos seis segundos, o botão indica que aguarda confirmação. Se houver dúvida, mantenha a página aberta. Uma nova tentativa na mesma aba pode recuperar a operação. Antes de reiniciar em outra aba, confira o registro no Forms. As cotas do Google e a hospedagem podem afetar a duração. A confirmação do plugin corresponde ao Forms. A atualização do Sheets é gerenciada pelo Google.

A homologação real abrange um formulário por página. A combinação de dois na mesma página foi simulada localmente. Redirecionar uma página inteira pode interromper outro preenchimento. O redirecionamento automático foi testado localmente com destino simulado. A versão não inclui teste de carga nem certificação externa de segurança.

## Operação

Mantenha NFG_ALLOW_TEST desativado fora dos testes administrativos, NFG_SECRET restrito ao servidor e ao projeto e NFG_FORM_IDS limitado aos formulários autorizados. Use HTTPS, deixe o POST da REST fora do cache e mantenha o cache de HTML abaixo de 24 horas. Revise a finalidade da coleta, o acesso às planilhas e os prazos de retenção. Não compartilhe respostas, chaves ou capturas de configurações sensíveis para diagnóstico.
