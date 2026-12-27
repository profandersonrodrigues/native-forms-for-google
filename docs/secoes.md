# Etapa 2B · Seções e lógica condicional

## Referência da homologação

Os dois registros do Apps Script fornecidos pelo administrador mostram 18 elementos. As cinco quebras nas posições 1, 4, 7, 12 e 14 delimitam seis seções. O item 13 da lista original é a nona pergunta. Os dados de teste no repositório reproduzem as posições e os destinos observados, com nomes e alternativas fictícios. Nenhum identificador do formulário real é necessário no código distribuído.

| Seção | Perguntas | Saída |
|---|---|---|
| 1 | Nenhuma | Seguir para 2 |
| 2 | 1 e 2 | Seguir para 3 |
| 3 | 3 e 4 | Seguir para 4 |
| 4 | 5 a 8 | Seguir para 5 |
| 5 | 9 | Primeira alternativa abre 6. Segunda encerra |
| 6 | 10 a 13 | Enviar |

A primeira alternativa produz 13 valores. A segunda produz 9. A posição das alternativas pertence à revisão importada. O código consulta os destinos reais do Google em cada importação, sem fixar perguntas ou números de seção no plugin.

## Atualização e uso

1. Suspenda os testes removendo NFG_ALLOW_TEST. Confira recibos e eventuais operações pendentes antes de atualizar. A nova revisão e o novo formato de reserva não reutilizam recibos da alpha.2. Não repita testes antigos para recuperar um envio incerto.
2. Substitua o código da implantação de homologação pelo Code.gs da alpha.4 e publique uma nova versão na mesma implantação. Para a primeira instalação siga o [guia](integracao.md). Mantenha os scripts privados de diagnóstico fora do projeto implantado.
3. Atualize o ZIP do WordPress. Em **Configurações → Native Forms for Google**, teste a conexão e importe novamente. Estruturas da versão anterior precisam ser reimportadas. A importação redefine as escolhas de prévia para a primeira alternativa.
4. No painel, localize a pergunta condicional e selecione uma alternativa. Clique em **Atualizar percurso sem enviar**. A seleção de teste é compartilhada pelos administradores da conexão. Essa operação é local e dispensa permissão de gravação no Google.
5. Confira as seções marcadas como incluídas e os valores de teste. O painel mantém as seções omitidas visíveis para auditoria, sem valores de envio. Ao mudar uma alternativa, atualize a prévia antes de confirmar. O plugin recusa a gravação de uma seleção diferente da revisada.
6. Somente em uma cópia descartável, habilite NFG_ALLOW_TEST e confirme cada amostra desejada. Cada amostra distinta da revisão pode gerar um registro real. Para o caso de referência, espere dois registros se testar os dois percursos. Confira as colunas das quatro perguntas finais em branco no percurso curto. Repetir a mesma amostra deve consultar o mesmo ID. Remova a autorização ao terminar.

## Regras e limites

- A seção inicial existe mesmo sem perguntas. Um PAGE_BREAK abre uma seção com título e descrição e informa a saída padrão da seção anterior.
- O Forms Service usa getGoToPage() para a quebra e getGotoPage() para a alternativa. A importação resolve IDs em duas passagens, inclusive para destinos posteriores. Os índices internos começam em zero. O painel apresenta a numeração a partir de um.
- Na página atual, a última instrução de navegação selecionada prevalece. CONTINUE avança uma seção, GO_TO_PAGE vai ao destino, SUBMIT encerra e RESTART volta ao início. A última página encerra independentemente de instruções. A prévia bloqueia um percurso que revisita uma seção, evitando laços e envios parciais. Escolha outra alternativa para simular uma saída. Percursos sem perguntas também não gravam.
- A lógica por alternativa usa os metadados expostos por Choice para múltipla escolha. O Google não expõe os mesmos destinos para listas suspensas nessa interface. Use listas simples e confira manualmente se não há desvios nelas.
- O WordPress calcula a ordem das seções visitadas para a futura navegação Anterior, Próximo e Enviar. Valida os valores apenas nas seções alcançadas. Os demais índices são nulos no protocolo. O script recalcula o percurso, rejeita dados fora dele e só cria respostas para os índices ativos.
- O teste administrativo usa valores fictícios predefinidos e permite escolher as alternativas condicionais. Consulte o [guia público](interface.md) para a navegação de visitantes.

Referências oficiais do Google para [quebras](https://developers.google.com/apps-script/reference/forms/page-break-item), [alternativas](https://developers.google.com/apps-script/reference/forms/choice) e [navegação](https://developers.google.com/apps-script/reference/forms/page-navigation-type).
