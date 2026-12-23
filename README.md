# Compras - Consulta de Chamados para GLPI 11

Plugin que leva para o próprio GLPI o painel e a consulta de chamados de compras antes mantidos na intranet. O projeto da intranet não é uma dependência do plugin.

## Painel no GLPI

Após ativar o plugin e conceder a permissão **Visualizar o painel e exportar os dados** ao perfil, acesse **Plugins > Painel de Compras**. Quando o Unimed Hub estiver ativo, o painel aparece em **Aplicações Unimed**.

O painel oferece:

- indicadores de solicitações, valores inicial e negociado, economia e aprovações;
- filtros por competência, intervalo de abertura, intervalo de aprovação, status, unidade de destino (formulário de abertura), local (aba Informações da compra) e fornecedor;
- busca rápida nos resultados;
- tabela detalhada com acesso direto ao chamado e exibição das unidades de destino;
- exportação CSV compatível com Excel, preservando os filtros aplicados (incluindo a coluna **Unidade de destino**).

## Requisitos

- GLPI 11.x e PHP 8.2 ou superior;
- plugin **Fields** com o bloco `Informações da compra` ativo;
- categoria de chamado de ID 37 configurada para Compras, mantendo exatamente o critério `field=7` da integração substituída.

## Instalação

> **Importante:** no GLPI, a pasta do plugin dentro de `plugins/` **precisa se chamar exatamente `compras`** (`plugins/compras`), acompanhando a chave `<key>compras</key>` de `compras.xml` e as funções `plugin_*_compras()` em `setup.php`. Ao clonar do GitHub, informe o diretório de destino `compras`:
>
> ```bash
> git clone https://github.com/Douglasha/painel-compras.git compras
> ```

1. Copie a pasta **`compras`** para o diretório `plugins/` do GLPI (`plugins/compras`).
2. Acesse o GLPI como **Super-Admin** e vá em **Configurar > Plugins**.
3. Instale/ative (ou atualize) **Painel de Compras**.
4. Revise a permissão na aba **Painel de Compras** em **Administração > Perfis**. Na instalação inicial, perfis que já podem ler chamados e o perfil ativo recebem acesso ao painel. O plugin não cria nem altera tabelas de negócio.
5. Acesse **Aplicações Unimed > Painel de Compras** (quando `unimedhub` estiver ativo) ou **Ferramentas > Painel de Compras**.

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
- `unidade_destino` (ou `unidade`): filtra pela unidade de destino informada na abertura do formulário (`Unimed`, `Hospital`, `NAS Passos`, `NAS Piumhi`, `Laboratório`, `Fisioterapia`). Para entregas em uma unidade lê `Local de Uso > Unidade de Destino` (mapeando `Matriz` para `Unimed`); para entregas em várias unidades considera todas as unidades com `Qtd. <Unidade> >= 1` (opcional);
- `local`: trecho para filtragem por local de uso da aba *Informações da compra* (ex.: `sede`, `hospital`, `núcleos`) (opcional);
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
      "unidade_destino": "Unimed (2), Hospital (1)",
      "unidades_destino": ["Unimed", "Hospital"],
      "unidades_destino_quantidades": {
        "Unimed": 2,
        "Hospital": 1
      },
      "informacoesCompra": {}
    }
  ]
}
```

Somente chamados visíveis ao usuário autenticado são retornados. A consulta está limitada aos 5.000 registros mais recentes, como na integração anterior.

## Autoria e contribuições

- **Autor original:** Moisés Contes
- **Contribuinte:** Douglas Amaral
