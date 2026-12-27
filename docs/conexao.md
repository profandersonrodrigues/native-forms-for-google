# Diagnóstico do teste de conexão

## Campos vazios após a instalação

Na alpha.7, cole o link de edição do Forms ou apenas o identificador no primeiro campo. Na alpha.6 use apenas o identificador. Em ambos os casos copie a URL do aplicativo da Web da implantação ativa em **Implantar → Gerenciar implantações**. Um aviso sobre formato ao salvar ocorre antes da chamada ao Google. A tela volta a mostrar o último par salvo, que pode estar vazio.

Use **Salvar conexão**, **Testar conexão** e **Importar ou atualizar estrutura**. Revise os campos, mensagem e redirecionamento antes de habilitar o shortcode. A substituição do ZIP preserva a opção existente. Excluir o plugin pelo painel remove a opção local. Atualizar não recupera configurações já removidas.

## Testar o acesso

Para atualizar, siga o [guia da beta.3](confirmacao-beta-3.md). A exclusão do plugin remove todas as configurações locais.

1. Em Formulários Google → Configurações, confira a URL salva. Para alterar o aplicativo, desative os formulários primeiro.
2. Clique em **Testar conexão** uma vez. O teste pede leitura do formulário e não grava respostas.
3. Em Apps Script → Execuções, procure **doPost** no horário do clique. A execução de uma função pelo editor testa o código salvo. A URL /exec usa a versão implantada. Abrir a URL no navegador faz uma requisição GET e não reproduz o teste.
4. Se o painel confirmar o acesso, importe a estrutura, revise-a e habilite o shortcode. Confira a prévia da página com o cache limpo.

| Indicação | O que conferir |
|---|---|
| POST script.google.com | Primeira chamada da hospedagem ao aplicativo da Web. Confira URL ativa e HTTPS de saída. |
| GET script.googleusercontent.com | O Google indicou o endereço temporário do resultado. Confira DNS, certificados e acesso de saída a esse domínio. Não copie a URL temporária para a configuração. |
| Login, 401 ou 403 | Em Gerenciar implantações, confira a identidade de execução e a disponibilidade sem login. Respeite as políticas da organização. |
| HTML ou resposta inválida | Confira se a implantação corresponde ao projeto e à versão que contém doPost. O editor pode estar mais atualizado que a implantação. |
| Recusa sem assinatura | Confira a lista NFG_FORM_IDS e NFG_SECRET localmente nos dois lados. Verifique o horário do servidor, não o fuso horário visual. A tolerância é de 180 segundos. A recusa isolada não comprova qual verificação falhou. |
| Falha de leitura autenticada | A chamada foi reconhecida pelo script. Confira a autorização da conta que executa a implantação e o acesso ao formulário. |

Para suporte envie somente o aviso do painel, o horário e o estado da execução. Não envie o segredo, o wp-config.php, as propriedades do projeto ou o conteúdo HTTP. Os detalhes de diagnóstico são exclusivos de operações administrativas de leitura. Um envio com registro incerto continua exigindo conferência antes de outra tentativa.
