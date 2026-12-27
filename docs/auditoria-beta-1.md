# Auditoria de segurança e confiabilidade · 0.1.0-beta.1

**Parecer** — Prosseguir com homologação controlada. A revisão do código e os testes locais abaixo não identificaram bloqueio para esse uso. A liberação geral depende de validação na hospedagem e da revisão dos controles operacionais. Esta é uma revisão interna do MVP, sem teste de carga ou certificação independente.

## Evidências e limites

O responsável relatou confirmação pelo WordPress nos percursos de 13 e 9 perguntas e linhas na planilha em todos os testes da versão anterior. No último percurso abreviado a confirmação levou alguns segundos. Não houve leitura independente do Forms ou da planilha nesta auditoria. Quantidade exata de registros por operação, conteúdo das colunas e latência real permanecem sem medição independente.

O shortcode recebe o formulário já importado. No envio, a hospedagem chama o aplicativo Web, que abre o formulário, lê sua estrutura, confere a revisão, recalcula o percurso, reserva a operação, grava e relê o ID e a data. Há também uma consulta ao endereço temporário do resultado quando o Google redireciona. O percurso curto ainda exige essas etapas. O tempo de cada uma é desconhecido. Para investigar lentidão, comparar apenas horário, duração e estado de doPost em Execuções com o tempo percebido. Evitar compartilhar corpos de requisições, dados pessoais, segredos e URLs temporárias.

## Correções verificadas

| Risco | Tratamento na beta.1 | Evidência |
|---|---|---|
| Dois manipuladores no mesmo formulário poderiam gerar operações independentes | Inicialização única por elemento | Duas execuções do script, cliques extras e requestSubmit no Chromium com transporte simulado. Uma chamada por percurso |
| Recarregar após perder a confirmação descartaria o identificador | Na reconfirmação, uma recusa por estrutura desatualizada, indisponível ou inválida preserva a operação e pede conferência | jsdom simulou as três recusas e comparou os corpos enviados |
| Limites de texto no servidor divergiam dos campos HTML | WordPress mede 500 e 5.000 unidades UTF-16 e rejeita campos adicionais no JSON | Testes REST com excesso de caracteres simples, caracteres suplementares, tipo inválido e chave inesperada |
| Falha após a gravação poderia motivar uma nova submissão | Mantida a reserva anterior. Sem nova tentativa automática | Testes do Code.gs com resposta temporariamente ausente, interrupção após gravar e bloqueio ocupado. Um recibo recuperável foi reutilizado e uma reserva pendente continuou sem nova gravação |

O Apps Script permanece o da alpha.4, com seus limites internos mais amplos. A validação estrita fica no WordPress antes da assinatura. A beta.1 não altera a implantação nem os dados existentes.

## Controles revisados

- **Administração.** Operações por POST, capacidade manage_options e nonce vinculado à configuração. Verificação de destino, escape no painel e lista restrita de HTML para a introdução. O navegador do visitante não recebe a chave, o ID de implantação nem o recibo.
- **Transporte.** HTTPS, destino fixo do Apps Script e apenas um redirecionamento permitido para o resultado no Google. Verificação HMAC nos dois sentidos, vínculo com requisição, formulário, revisão e operação. A confirmação exige recibo assinado após releitura no Forms. A sincronização do Sheets é independente.
- **Recebimento.** Formulário habilitado, token diário com tolerância ao dia anterior, origem quando presente, campo antispam, limite de 64 KiB, validação das alternativas e rejeição de dados fora da rota. O redirecionamento final aceita caminho local restrito. Um token público não autentica o visitante.
- **Privacidade.** Sem rotinas próprias de log de respostas no código revisado. O serviço mantém identificador, assinatura e validade da reserva pública, sem cópia dos campos. O WordPress guarda estrutura, opções e contadores temporários por hash. O painel pode manter aviso temporário com recibo administrativo. A exclusão do plugin apaga a opção local, não o Google, backups ou a constante da hospedagem.

## Limites operacionais e critérios de liberação

1. **Concorrência.** O projeto usa um bloqueio global com até três segundos de espera. Enviar em paralelo pode devolver indisponibilidade. O limite de dez tentativas por IP por minuto é aproximado, usa leitura e gravação separadas e pode afetar redes compartilhadas. O cache de nonces do Google também pode expirar antes do previsto. Sem garantia de capacidade para picos de inscrições. Medir com tráfego autorizado em homologação e acompanhar as [cotas do Google](https://developers.google.com/apps-script/guides/services/quotas).
2. **Falhas.** O WordPress permite 20 segundos por chamada HTTP e o navegador cancela após 45 segundos. Cancelar no navegador não interrompe necessariamente a gravação. Manter a aba aberta e usar a tentativa manual com a mesma operação por até 24 horas. Fechar a página ou enviar em outra aba cria outra operação. As reservas públicas expiram em 48 horas e a limpeza ocorre sob demanda, no máximo uma vez por hora. Uma reserva pendente exige conferência no Forms antes de reiniciar. O plugin não garante unicidade por pessoa.
3. **Configuração real.** Usar somente um formulário destinado ao público. O proprietário executa o aplicativo Web com as próprias permissões. Uma página privada não fecha a rota. Confirmar as permissões no Google, restringir editores, desabilitar NFG_ALLOW_TEST após os testes, manter NFG_SECRET fora do repositório e usar HTTPS. Conferir logs do provedor, extensões, consentimento, retenção e acesso à planilha. As validações personalizadas do Forms não são reproduzidas automaticamente.
4. **Aceite.** Substituir o ZIP sem excluir, limpar cache de página e arquivos otimizados, manter cache de HTML inferior a 24 horas e excluir o POST da REST do cache. Em homologação, conferir os dois percursos com dados fictícios, uma linha nova por envio confirmado e as últimas quatro colunas de respostas vazias no percurso curto. Conferir o redirecionamento local após sucesso, Safari e celular. Não repetir envios reais já confirmados para medir latência.
5. **Suspensão e retorno.** Se houver divergência, desabilitar o shortcode e a permissão pública no script, limpar o cache e preservar os recibos. Revisar pendências antes de reabrir. Para voltar à versão anterior, substituir pelo ZIP arquivado sem excluir o plugin e repetir a verificação da configuração.

## Reprodutibilidade

Ver docs/testes.md, tests/integration.php, tests/google.mjs, tests/interface.mjs e o fluxo de CI. A execução local utilizou WordPress Playground 7.2, PHP 8.2.36 e SQLite. Os serviços Google, propriedades, bloqueio, cache e transporte foram simulados. A verificação de timeout usa relógio controlado. O teste adicional do Chromium ocorreu localmente, sem conexão com o site. Não foram feitos envios ao Google, mudanças em produção ou publicação da versão no GitHub.
