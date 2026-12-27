# Native Forms for Google

**0.1.0 · Confirmação de envios e recuperação por recibo**

[Atualização da beta.3 para a versão estável](docs/versao-0.1.0.md) · [Revisão de segurança da versão estável](docs/auditoria-0.1.0.md)

Importe um Google Forms e use o shortcode `[native_google_form id="1"]` para apresentar perguntas em HTML no tema ativo. O WordPress valida o percurso e chama o Forms Service via Apps Script. O Google gerencia as respostas e a planilha vinculada.

**Quem já usa a beta.3 mantém a implantação Google existente.**

**[Guia de atualização e configuração de vários formulários](docs/multiplos.md)**. Se a implantação ainda usa a versão de formulário único, atualize também o Apps Script. Preserve o shortcode existente substituindo o plugin sem excluí-lo.

## Instalação e atualização

1. Use um WordPress de testes com HTTPS, WordPress 6.5 ou posterior e PHP 8.2 ou posterior. Verifique se a hospedagem permite conexões HTTPS de saída. Não é necessário terminal na hospedagem.
2. Faça backup. Em **Plugins → Adicionar plugin → Enviar plugin**, selecione o arquivo `native-forms-for-google-0.1.0.zip` da seção Releases do GitHub. O arquivo automático “Source code” contém o projeto completo e tem outra estrutura. Instale e ative. Para atualizar a prévia anterior, confirme a substituição do plugin.
3. Abra **Formulários Google → Todos os formulários**. Confira as versões e o tema. A permissão necessária é gerenciar opções.
4. Siga o [guia de integração](docs/integracao.md) com o [código do Apps Script](google-apps-script/Code.gs). Use o gerenciador de arquivos para definir o segredo no wp-config.php e o painel do WordPress para salvar o ID e a URL.
5. Teste o acesso antes de importar. Revise a prévia e só autorize gravações em uma cópia de testes. Confira separadamente a resposta no Forms e a linha no Sheets.

6. Configure NFG_ALLOW_PUBLIC no script, habilite o shortcode e ajuste a mensagem e o destino local. Insira o shortcode em uma página de testes. Limpe o cache e confira os dois percursos.

## Estado do projeto

O diagnóstico real identificou seis seções e dois percursos sem incompatibilidades detectadas. O plugin e o Apps Script foram executados em conjunto localmente com serviços Google simulados. O responsável confirmou na beta.3 os envios em páginas separadas, com confirmação automática em cerca de 6 a 12 segundos e uma linha por envio na planilha correspondente. A configuração contempla vários formulários por site com uma implantação central. Não há suporte à ativação em rede ou histórico local de envios.

- [Decisões técnicas e referências](docs/arquitetura.md)
- [Testes locais e verificações pendentes](docs/testes.md)
- [Permissões, segurança, privacidade, diagnóstico e remoção](docs/integracao.md)
- [Histórico](CHANGELOG.md)

Para gerar o instalável a partir dos fontes, use `sh build.sh` com zip e unzip. O ZIP em dist contém os módulos do WordPress, CSS, JavaScript, readme, licença e rotina de desinstalação. O arquivo Code.gs fica separado para instalação no Google. Nunca salve segredos no projeto.

Licença [GPL-2.0-or-later](LICENSE). Projeto independente, sem vínculo oficial com o Google.
