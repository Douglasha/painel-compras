# Compras - Consulta de Chamados para GLPI 11

Plugin que leva para o próprio GLPI o painel e a consulta de chamados de compras antes mantidos na intranet. O projeto da intranet não é uma dependência do plugin.

## Painel no GLPI

Após ativar o plugin e conceder a permissão **Visualizar o painel e exportar os dados** ao perfil, acesse **Plugins > Painel de Compras**. Quando o Unimed Hub estiver ativo, o painel aparece em **Aplicações Unimed**.

O painel oferece:

- indicadores de solicitações, valores inicial e negociado, economia e aprovações;
- filtros por competência, intervalo de abertura, intervalo de aprovação, status e fornecedor;
- busca rápida nos resultados;
- tabela detalhada com acesso direto ao chamado;
- exportação CSV compatível com Excel, preservando os filtros aplicados.

## Requisitos

- GLPI 11.x e PHP 8.2 ou superior;
- plugin **Fields** com o bloco `Informações da compra` ativo;
- categoria de chamado de ID 37 configurada para Compras, mantendo exatamente o critério `field=7` da integração substituída.

## Instalação

Copie a pasta `compras` para `plugins/` do GLPI e instale/ative **Painel de Compras** em **Configurar > Plugins**. Depois, revise a nova permissão na aba **Painel de Compras** dos perfis. Na instalação inicial, perfis que já podem ler chamados recebem acesso ao painel. O plugin não cria nem altera tabelas de negócio.

## Endpoint

```text
GET /plugins/compras/front/filter-tickets.php
```

A autenticação aceita um `Session-Token` retornado pela API legada do GLPI ou um token OAuth2 com escopo `api`:

```bash
curl 'https://glpi.exemplo/plugins/compras/front/filter-tickets.php?competencia=2026-08' \
  -H 'Session-Token: SEU_SESSION_TOKEN' \
  -H 'Accept: application/json'
```

Também são aceitos `Authorization: Bearer TOKEN` e o cabeçalho alternativo `Access-Token: TOKEN`.

### Parâmetros

- `competencia`: trecho pesquisado na data de abertura, normalmente `AAAA-MM` (opcional);
- `data_inicio` e `data_fim`: intervalo de abertura (opcional);
- `data_aprovacao_inicio` e `data_aprovacao_fim`: intervalo de aprovação (opcional);
- `local`: trecho para filtragem por local de uso (ex.: `sede`, `hospital`, `núcleos`) (opcional);
- `fornecedor`: nome ou trecho do fornecedor (opcional);
- `status`: código numérico do status do chamado (1 a 6) (opcional).

As datas aceitam `DD/MM/AAAA`, `AAAA-MM-DD`, `AAAA-MM-DD HH:mm` ou `AAAA-MM-DD HH:mm:ss`. Todos os parâmetros de filtro são opcionais e combináveis.

Resposta de sucesso:

```json
{
  "tickets": [
    {
      "id": 123,
      "name": "Aquisição de equipamento",
      "status": 2,
      "status_name": "Processando (Atribuído)",
      "date_creation": "2026-08-10 09:00:00",
      "informacoesCompra": {}
    }
  ]
}
```

Somente chamados visíveis ao usuário autenticado são retornados. A consulta está limitada aos 5.000 registros mais recentes, como na integração anterior.
