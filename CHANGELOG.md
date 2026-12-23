# Changelog

## 1.2.1 - 2026-12-23

- padroniza o bootstrap, permissões, perfil e integração com o **Unimed Hub** no mesmo modelo dos plugins `tecmonitor` e `smartfilters`;
- adiciona classe `Rights` (acesso automático para Super-Admin), hook `change_profile` (`Profile::initProfile`) e template Twig `templates/profile.html.twig`;
- corrige registro de menu `menu_toadd` e cabeçalho `Html::header` no `unimedhub`;
- amplia metadados em `setup.php`, `compras.xml` e `composer.json` com URL do repositório GitHub e compatibilidade GLPI `>=10.0.0 <12.0.0`.

## 1.2.0 - 2026-12-23

- adiciona filtro e coluna **Unidade de destino** no painel, na API e na exportação CSV, lidos da abertura do chamado pelo formulário de compras (`Unimed`, `Hospital`, `NAS Passos`, `NAS Piumhi`, `Laboratório`, `Fisioterapia`);
- mapeia automaticamente `Matriz` (além de `Unimed` e `Sede`) para a unidade `Unimed`;
- suporta solicitações com entrega em múltiplas unidades, considerando todas as unidades com quantidade informada maior ou igual a 1 (`Qtd. <Unidade> >= 1`) e exibindo as quantidades por unidade;
- adiciona leitura complementar das respostas nativas de formulários do GLPI 11 (`glpi_forms_answerssets`) quando a descrição do chamado não contiver o resumo;
- inicializa o versionamento Git do projeto e registra contribuição de Douglas Amaral mantendo Moisés Contes como autor original.

## 1.1.2 - 2026-08-19

- grade dimensionada para ocupar a altura disponível da tela;
- rolagens vertical e horizontal dentro da tabela;
- cabeçalho e coluna do chamado fixos durante a navegação.

## 1.1.1 - 2026-08-19

- corrige o critério `field=7` da integração original para categoria de chamado 37.

## 1.1.0 - 2026-08-19

- dashboard integrado ao menu do GLPI e ao Unimed Hub;
- permissão própria por perfil;
- indicadores financeiros, filtros, busca rápida e exportação CSV segura para Excel.

## 1.0.0 - 2026-08-19

- primeira versão da API nativa de consulta de chamados de compras;
- filtros por competência, abertura e aprovação;
- autenticação por sessão legada e OAuth2 do GLPI;
- enriquecimento dos dados do plugin Fields e cálculo do desconto recebido.
