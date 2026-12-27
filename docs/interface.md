# Etapa 3 · Publicar um formulário em homologação

## Primeiro acesso e atualização

1. Use um site de testes com HTTPS e um formulário descartável. Não reutilize o script privado que gravou os dois testes. Para a configuração inicial siga o [guia de integração](integracao.md).
2. Siga o [guia da beta.3](confirmacao-beta-3.md) para atualizar o plugin e a implantação compartilhada.
3. Abra **Formulários Google → Todos os formulários → Editar**. Teste a conexão e importe novamente. Confira as regras e os percursos. Uma alteração de estrutura na importação desativa o formulário público até nova confirmação.
4. Só quando o formulário puder receber respostas de visitantes, defina a propriedade de script **NFG_ALLOW_PUBLIC** com valor **YES**. A propriedade NFG_ALLOW_TEST controla exclusivamente os testes administrativos. Remova-a ao terminar esses testes.
5. Na área **Formulário no site**, escreva a mensagem de sucesso ou deixe em branco para usar o texto padrão. Para redirecionar após o registro, informe um caminho a partir da raiz do domínio, como `/obrigado/`. São aceitas letras ASCII, números, hífen, barra e sublinhado. Não use domínio, parâmetros ou fragmentos. Marque a opção de habilitação e salve.
6. Crie uma página ou publicação de teste. No editor de blocos use o bloco **Shortcode**. No editor clássico cole a linha a seguir no conteúdo.

```text
[native_google_form id="1"]
```

7. Confira a página no site. O bloco no editor pode mostrar apenas o código. O ID 1 é local. Nenhum identificador Google é necessário na página. Em áreas de widgets use um componente que processe shortcodes. O tema precisa chamar wp_head e wp_footer.
8. Limpe o cache do site após alterações. Exclua o POST da REST API do cache e configure o cache do HTML por menos de 24 horas. O navegador precisa de JavaScript. Não use uma origem diferente para a REST API.

O formulário é público quando habilitado. Uma página privada não restringe a rota a usuários autenticados. Não use para avaliações, áreas restritas ou formulários com exigência de login. Para suspender, desmarque a opção no painel, remova NFG_ALLOW_PUBLIC e limpe o cache.

## Experiência do visitante

O título e a descrição vêm da importação. O formulário mantém a primeira seção mesmo quando é uma introdução. **Próximo** valida a seção atual. **Anterior** retorna pela ordem visitada e mantém as escolhas. Uma resposta que abrevia o percurso troca o botão para **Enviar**. Valores fora do caminho ficam excluídos da solicitação como respostas, com posições nulas no protocolo.

Campos obrigatórios têm indicação textual, erro associado e foco no primeiro problema. A escala aceita zero quando previsto no Google. O navegador limita respostas curtas a 500 unidades de texto e parágrafos a 5.000. O servidor limita o corpo JSON a 64 KiB, aplica sanitização de texto simples e confere alternativas, limites, tipos e obrigatoriedade nas seções ativas. Não há reprodução de validações personalizadas do Forms.

A confirmação só aparece após o script submeter, obter o ID e reler o registro no Forms. O redirecionamento local opcional é agendado 1,2 segundo após o sucesso. A sincronização do Sheets é independente.

Durante o envio, o botão mostra **Enviando…** e os controles permanecem bloqueados. O cartão abaixo dos botões exibe apenas o resultado ou uma orientação ao visitante.

Se houver falha de comunicação, use **Tentar novamente** na mesma página. Os campos ficam preservados e bloqueados quando o resultado é incerto. A nova tentativa usa o mesmo conteúdo e a mesma operação. Fechar ou recarregar a página perde essa referência e pode gerar outro envio. Não há repetição automática. Se persistir, confira o Forms antes de reenviar. Em caso de falha anterior à confirmação com estado pending, a reserva não comprova que a resposta foi gravada.

## Integração visual

Na atualização da alpha.5 para a alpha.6, substitua apenas o ZIP e limpe o cache da página e dos estilos otimizados. A importação atual continua válida. O título da página é controlado pelo tema.

A largura acompanha o contêiner até 40rem. Cartões, títulos e alternativas herdam a fonte e a cor do texto. Os controles têm dimensões próprias para evitar conflitos com estilos de campos de texto. O asterisco indica obrigatoriedade e mantém a indicação textual para leitores de tela. Para mudar a cor de destaque e o botão, use o CSS adicional e escolha um fundo com contraste adequado para texto branco.

```css
form.nfg-form {
    --nfg-gap: 1rem;
    --nfg-accent: #5373cc;
    --nfg-button: #294692;
}
```

O estilo final depende do tema e das configurações globais. Confira foco, contraste, zoom e controles em telas pequenas.

## Segurança, privacidade e limites

O POST público usa /native-forms-for-google/v1/forms/{id}/responses na REST API. O WordPress valida um token de página com o dia atual ou anterior, origem quando disponível e campo armadilha. O limite básico de dez tentativas por minuto por endereço é aproximado, via transients e hash com chave do WordPress. Redes compartilhadas e proxies podem dividir o limite. Esses mecanismos não substituem controles adicionais de abuso de uma instalação exposta.

O navegador cria uma operação aleatória de 128 bits e mantém o corpo em memória por até 24 horas para novas tentativas. Os dados não são persistidos pelo plugin no navegador. O Apps Script exige assinatura e faz uma reserva por operação sob bloqueio. Ele guarda por 48 horas um código de verificação autenticado, prazo e recibo ou pendência nas propriedades. A limpeza ocorre sob demanda em envios públicos, no máximo uma vez por hora. Sem tráfego as propriedades podem permanecer até a próxima limpeza ou remoção manual. Não altere essas reservas durante a recuperação de falhas. Observe cotas de armazenamento, concorrência e tempo do Google.

Informe ao visitante finalidade, base legal, dados enviados ao Google, prazo de retenção e contato do responsável. Revise logs de infraestrutura e extensões de depuração, política de privacidade, permissões dos editores e backups. Esta versão é para homologação.
## Estilos da alpha.8

O WordPress incorpora o conteúdo de assets/css/form.css no HTML uma vez por página com o shortcode habilitado. Se a propriedade CSS --nfg-loaded estiver ausente ao iniciar o formulário, o JavaScript solicita a cópia versionada do plugin quando hospedada na mesma origem. Sites com CDN em domínio separado dependem da folha incorporada.

Ao substituir o ZIP, limpe o cache da página e do CSS otimizado. Se aparecerem simultaneamente o asterisco e o texto “(obrigatória)”, confira se o HTML inclui nfg-form-inline-css e se o navegador aplicou as regras. Verifique bloqueios de segurança e exclusões de CSS por otimizadores. Não desative proteções globais. O título da página acima do formulário continua sob controle do tema.

## Apresentação do formulário na alpha.9

A primeira tela usa as quebras explícitas da descrição importada para separar parágrafos e conserva as linhas vazias entre eles. A quebra automática por largura da tela continua a cargo do navegador. O [Apps Script](https://developers.google.com/apps-script/reference/forms/form#getDescription()) e a [API do Forms](https://developers.google.com/workspace/forms/api/reference/rest/v1/forms#Info) expõem a descrição como texto sem os intervalos de estilo do editor.

Para personalizar a apresentação, abra **Formulários Google → Todos os formulários → Editar → Formulário no site**, marque **Usar a apresentação formatada abaixo no site** e edite o texto no editor do WordPress. A guia visual permite negrito, itálico, listas e links. Enter cria um parágrafo e Shift + Enter inicia outra linha no mesmo parágrafo. Mantenha a habilitação do shortcode como desejado e clique em **Salvar configuração do shortcode**. Limpe o cache da página.

A versão local substitui apenas a descrição inicial no site e permanece mesmo após importar mudanças do mesmo formulário. Revise-a se o Google Forms mudar. Desmarcar a opção e salvar descarta o texto personalizado e restaura a descrição importada. Trocar de destino também descarta a personalização. Nenhum texto é enviado ao Google por esse editor.
