<?php

namespace GlpiPlugin\Compras;

use DBmysql;
use RuntimeException;
use Ticket;

final class TicketSearchService
{
    /** Categoria usada pela rota original: search/Ticket field 7 = Categoria. */
    private const PURCHASE_CATEGORY_ID = 37;
    private const LIMIT = 5000;

    private const STATUS_NAMES = [
        1 => 'Novo',
        2 => 'Processando (Atribuído)',
        3 => 'Processando (Planejado)',
        4 => 'Pendente',
        5 => 'Solucionado',
        6 => 'Fechado',
    ];

    private const DESCRIPTION_FIELDS = [
        'tipo_descricao' => [
            ['plugin_fields_tipofielddropdowns_id' => 'PluginFieldsTipofielddropdown'],
            ['plugin_fields_tiposfielddropdowns_id' => 'PluginFieldsTiposfielddropdown'],
        ],
        'local_de_uso_descricao' => [
            ['locations_id' => 'Location'],
            ['plugin_fields_localdeusofielddropdowns_id' => 'PluginFieldsLocaldeusofielddropdown'],
            ['plugin_fields_localdeusofields_id' => 'PluginFieldsLocaldeusofielddropdown'],
            ['plugin_fields_locaisfielddropdowns_id' => 'PluginFieldsLocaisfielddropdown'],
            ['plugin_fields_localfielddropdowns_id' => 'PluginFieldsLocalfielddropdown'],
            ['plugin_fields_locaisdropdowns_id' => 'PluginFieldsLocaisdropdown'],
            ['plugin_fields_localdropdowns_id' => 'PluginFieldsLocaldropdown'],
            ['plugin_fields_setordeusofielddropdowns_id' => 'PluginFieldsSetordeusofielddropdown'],
            ['plugin_fields_setorfielddropdowns_id' => 'PluginFieldsSetorfielddropdown'],
            ['plugin_fields_unidadefielddropdowns_id' => 'PluginFieldsUnidadefielddropdown'],
        ],
        'fornecedor_descricao' => [
            ['suppliers_id' => 'Supplier'],
            ['plugin_fields_suppliers_id' => 'Supplier'],
            ['plugin_fields_suppliersfielddropdowns_id' => 'Supplier'],
            ['plugin_fields_supplierfielddropdowns_id' => 'Supplier'],
            ['suppliers_id_fornecedor' => 'Supplier'],
            ['plugin_fields_fornecedorfielddropdowns_id' => 'PluginFieldsFornecedorfielddropdown'],
            ['plugin_fields_fornecedoresfielddropdowns_id' => 'PluginFieldsFornecedoresfielddropdown'],
            ['plugin_fields_fornecedordropdowns_id' => 'PluginFieldsFornecedordropdown'],
        ],
        'aprovado_descricao' => [
            ['plugin_fields_aprovadofielddropdowns_id' => 'PluginFieldsAprovadofielddropdown'],
        ],
        'aprovado_por_descricao' => [
            ['plugin_fields_aprovadoporfielddropdowns_id' => 'PluginFieldsAprovadoporfielddropdown'],
        ],
        'nota_fiscal_descricao' => [
            ['plugin_fields_notafiscalfielddropdowns_id' => 'PluginFieldsNotafiscalfielddropdown'],
        ],
        'envio_financeiro_descricao' => [
            ['plugin_fields_enviopfinanceirofielddropdowns_id' => 'PluginFieldsEnviopfinanceirofielddropdown'],
        ],
        'entregue_descricao' => [
            ['plugin_fields_entreguefielddropdowns_id' => 'PluginFieldsEntreguefielddropdown'],
        ],
        'avaliar_aquisicao_recebimento_descricao' => [
            ['plugin_fields_avaliaraquisioerecebimentofielddropdowns_id' => 'PluginFieldsAvaliaraquisioerecebimentofielddropdown'],
        ],
        'custo_beneficio_descricao' => [
            ['plugin_fields_custobenefciofielddropdowns_id' => 'PluginFieldsCustobenefciofielddropdown'],
        ],
        'avaliar_resultado_final_descricao' => [
            ['plugin_fields_avaliarresultadofinaldaaquisiofielddropdowns_id' => 'PluginFieldsAvaliarresultadofinaldaaquisiofielddropdown'],
        ],
    ];

    public function __construct(private readonly DBmysql $db)
    {
    }

    public function search(RequestParameters $parameters): array
    {
        $where = [
            'itilcategories_id' => self::PURCHASE_CATEGORY_ID,
            'is_deleted' => 0,
        ];
        if ($parameters->dataInicio !== null && $parameters->dataFim !== null) {
            $where[] = ['date' => ['>=', $parameters->dataInicio]];
            $where[] = ['date' => ['<=', $parameters->dataFim]];
        } elseif ($parameters->dataInicio !== null) {
            $where['date'] = ['>=', $parameters->dataInicio];
        } elseif ($parameters->dataFim !== null) {
            $where['date'] = ['<=', $parameters->dataFim];
        } elseif ($parameters->competencia !== null) {
            $where['date'] = ['LIKE', '%' . $parameters->competencia . '%'];
        }

        $rows = $this->db->request([
            'SELECT' => ['id', 'name', 'content', 'status', 'date', 'entities_id'],
            'FROM' => 'glpi_tickets',
            'WHERE' => $where,
            'ORDER' => ['date DESC'],
            'LIMIT' => self::LIMIT,
        ]);

        $tickets = [];
        $ticketContents = [];
        $ticketModel = new Ticket();
        foreach ($rows as $row) {
            if (!$ticketModel->getFromDB((int) $row['id']) || !$ticketModel->canViewItem()) {
                continue;
            }
            $ticketId = (int) $row['id'];
            $ticketContents[$ticketId] = (string) ($row['content'] ?? '');
            $tickets[$ticketId] = [
                'id' => $ticketId,
                'name' => (string) $row['name'],
                'status' => (int) $row['status'],
                'status_name' => self::STATUS_NAMES[(int) $row['status']] ?? null,
                'date_creation' => (string) $row['date'],
                'locations_id' => (int) ($ticketModel->fields['locations_id'] ?? 0),
                'unidade_destino' => null,
                'unidades_destino' => [],
                'unidades_destino_quantidades' => [],
                'informacoesCompra' => null,
            ];
        }

        $this->addPurchaseInformation($tickets);
        $this->addNativeSuppliers($tickets);
        $this->addNativeLocations($tickets);
        $this->addDestinationUnits($tickets, $ticketContents);

        if ($parameters->unidadeDestino !== null && $parameters->unidadeDestino !== '') {
            $unitFilter = $parameters->unidadeDestino;
            $tickets = array_filter($tickets, static function (array $ticket) use ($unitFilter): bool {
                $units = is_array($ticket['unidades_destino'] ?? null) ? $ticket['unidades_destino'] : [];
                return DestinationUnitParser::matchesFilter($units, $unitFilter);
            });
        }

        if ($parameters->local !== null && $parameters->local !== '') {
            $needle = Dashboard::normalize($parameters->local);
            $tickets = array_filter($tickets, static function (array $ticket) use ($needle): bool {
                $localVal = (string) Dashboard::purchaseValue($ticket, [
                    'local_de_uso_descricao',
                    'setordeusofield',
                    'localdeusofield',
                    'local',
                    'setor',
                    'unidade',
                    'location_name',
                ]);
                $haystack = Dashboard::normalize($localVal);
                if (str_contains($haystack, $needle)) {
                    return true;
                }
                if (str_ends_with($needle, 's') && strlen($needle) > 3) {
                    $singular = substr($needle, 0, -1);
                    if (str_contains($haystack, $singular)) {
                        return true;
                    }
                }
                return false;
            });
        }

        if ($parameters->dataAprovacaoInicio !== null || $parameters->dataAprovacaoFim !== null) {
            $inicioTs = self::parseTimestamp($parameters->dataAprovacaoInicio, false);
            $fimTs = self::parseTimestamp($parameters->dataAprovacaoFim, true);

            $tickets = array_filter($tickets, static function (array $ticket) use ($inicioTs, $fimTs): bool {
                $dateRaw = (string) ($ticket['informacoesCompra']['dataaprovaofield'] ?? '');
                if ($dateRaw === '') {
                    return false;
                }
                $ts = self::parseTimestamp($dateRaw, false);
                if ($ts === null) {
                    return false;
                }
                if ($inicioTs !== null && $ts < $inicioTs) {
                    return false;
                }
                if ($fimTs !== null && $ts > $fimTs) {
                    return false;
                }
                return true;
            });
        }

        return array_values($tickets);
    }

    private function addPurchaseInformation(array &$tickets): void
    {
        if ($tickets === []) {
            return;
        }
        $class = 'PluginFieldsTicketinformaesdacompra';
        if (!class_exists($class)) {
            throw new ApiException(
                'O bloco de campos “Informações da compra” não está disponível no GLPI.',
                503,
                'PURCHASE_FIELDS_UNAVAILABLE'
            );
        }
        $table = $class::getTable();
        if (!$this->db->tableExists($table)) {
            throw new RuntimeException('Tabela de informações da compra não encontrada.');
        }

        $cache = [];
        foreach ($this->db->request([
            'SELECT' => ['*'],
            'FROM' => $table,
            'WHERE' => ['items_id' => array_keys($tickets)],
        ]) as $purchase) {
            $ticketId = (int) ($purchase['items_id'] ?? 0);
            if (!isset($tickets[$ticketId])) {
                continue;
            }
            foreach (self::DESCRIPTION_FIELDS as $output => $mappings) {
                $desc = null;
                foreach ($mappings as $mapping) {
                    foreach ($mapping as $foreignKey => $itemtype) {
                        $id = (int) ($purchase[$foreignKey] ?? 0);
                        if ($id > 0) {
                            $desc = $this->description($itemtype, $id, $cache);
                            if ($desc !== null && $desc !== '') {
                                break 2;
                            }
                        }
                    }
                }
                $purchase[$output] = $desc;
            }

            // Resolução detalhada de fornecedor caso ainda não tenha sido identificado
            if (empty($purchase['fornecedor_descricao'])) {
                // 1. Inspeciona colunas com nomes contendo forneced ou supplier
                foreach ($purchase as $colKey => $colVal) {
                    $k = strtolower((string) $colKey);
                    if (!str_contains($k, 'forneced') && !str_contains($k, 'supplier')) {
                        continue;
                    }
                    if (is_numeric($colVal) && (int) $colVal > 0) {
                        $fId = (int) $colVal;
                        $desc = $this->description('Supplier', $fId, $cache);
                        if ($desc !== null && $desc !== '') {
                            $purchase['fornecedor_descricao'] = $desc;
                            break;
                        }
                        try {
                            $sRow = $this->db->request([
                                'SELECT' => ['name', 'completename'],
                                'FROM' => 'glpi_suppliers',
                                'WHERE' => ['id' => $fId],
                            ])->current();
                            if ($sRow) {
                                $sName = trim((string) (($sRow['completename'] ?? '') ?: ($sRow['name'] ?? '')));
                                if ($sName !== '') {
                                    $purchase['fornecedor_descricao'] = $sName;
                                    break;
                                }
                            }
                        } catch (\Throwable) {}

                        foreach ([
                            'PluginFieldsFornecedorfielddropdown',
                            'PluginFieldsFornecedoresfielddropdown',
                            'PluginFieldsFornecedordropdown',
                            'PluginFieldsSupplierfielddropdown',
                            'PluginFieldsSuppliersfielddropdown',
                        ] as $ddClass) {
                            $desc = $this->description($ddClass, $fId, $cache);
                            if ($desc !== null && $desc !== '') {
                                $purchase['fornecedor_descricao'] = $desc;
                                break 2;
                            }
                        }
                    } elseif (is_string($colVal) && trim($colVal) !== '') {
                        $purchase['fornecedor_descricao'] = trim($colVal);
                        break;
                    }
                }
            }

            // 2. Inspeciona qualquer coluna de ID não mapeada
            if (empty($purchase['fornecedor_descricao'])) {
                foreach ($purchase as $colKey => $colVal) {
                    if (str_ends_with($colKey, '_id') || str_ends_with($colKey, 'dropdowns_id') || str_ends_with($colKey, 's_id')) {
                        if (in_array($colKey, ['id', 'items_id', 'entities_id', 'plugin_fields_tipofielddropdowns_id', 'plugin_fields_tiposfielddropdowns_id', 'locations_id', 'plugin_fields_localdeusofielddropdowns_id', 'plugin_fields_localdeusofields_id', 'plugin_fields_aprovadofielddropdowns_id', 'plugin_fields_aprovadoporfielddropdowns_id', 'plugin_fields_notafiscalfielddropdowns_id', 'plugin_fields_enviopfinanceirofielddropdowns_id', 'plugin_fields_entreguefielddropdowns_id', 'plugin_fields_avaliaraquisioerecebimentofielddropdowns_id', 'plugin_fields_custobenefciofielddropdowns_id', 'plugin_fields_avaliarresultadofinaldaaquisiofielddropdowns_id'], true)) {
                            continue;
                        }
                        $fId = (int) $colVal;
                        if ($fId > 0) {
                            $desc = $this->description('Supplier', $fId, $cache);
                            if ($desc !== null && $desc !== '') {
                                $purchase['fornecedor_descricao'] = $desc;
                                break;
                            }
                            try {
                                $sRow = $this->db->request([
                                    'SELECT' => ['name', 'completename'],
                                    'FROM' => 'glpi_suppliers',
                                    'WHERE' => ['id' => $fId],
                                ])->current();
                                if ($sRow) {
                                    $sName = trim((string) (($sRow['completename'] ?? '') ?: ($sRow['name'] ?? '')));
                                    if ($sName !== '') {
                                        $purchase['fornecedor_descricao'] = $sName;
                                        break;
                                    }
                                }
                            } catch (\Throwable) {}
                        }
                    }
                }
            }

            // Resolução detalhada de local de uso caso ainda não tenha sido identificado
            if (empty($purchase['local_de_uso_descricao'])) {
                foreach ($purchase as $colKey => $colVal) {
                    $k = strtolower((string) $colKey);
                    if (!str_contains($k, 'local') && !str_contains($k, 'setor') && !str_contains($k, 'unidade')) {
                        continue;
                    }
                    if (is_numeric($colVal) && (int) $colVal > 0) {
                        $lId = (int) $colVal;
                        $desc = $this->description('Location', $lId, $cache);
                        if ($desc !== null && $desc !== '') {
                            $purchase['local_de_uso_descricao'] = $desc;
                            break;
                        }
                        try {
                            $lRow = $this->db->request([
                                'SELECT' => ['name', 'completename'],
                                'FROM' => 'glpi_locations',
                                'WHERE' => ['id' => $lId],
                            ])->current();
                            if ($lRow) {
                                $lName = trim((string) (($lRow['completename'] ?? '') ?: ($lRow['name'] ?? '')));
                                if ($lName !== '') {
                                    $purchase['local_de_uso_descricao'] = $lName;
                                    break;
                                }
                            }
                        } catch (\Throwable) {}

                        foreach ([
                            'PluginFieldsLocaldeusofielddropdown',
                            'PluginFieldsLocaisfielddropdown',
                            'PluginFieldsLocalfielddropdown',
                            'PluginFieldsLocaisdropdown',
                            'PluginFieldsLocaldropdown',
                            'PluginFieldsSetordeusofielddropdown',
                            'PluginFieldsSetorfielddropdown',
                            'PluginFieldsUnidadefielddropdown',
                        ] as $ddClass) {
                            $desc = $this->description($ddClass, $lId, $cache);
                            if ($desc !== null && $desc !== '') {
                                $purchase['local_de_uso_descricao'] = $desc;
                                break 2;
                            }
                        }
                    } elseif (is_string($colVal) && trim($colVal) !== '') {
                        $purchase['local_de_uso_descricao'] = trim($colVal);
                        break;
                    }
                }
            }

            $purchase['descontorecebidofield'] = $this->money($purchase['valorinicialfield'] ?? null)
                - $this->money($purchase['valornegociadofield'] ?? null);
            $tickets[$ticketId]['informacoesCompra'] = $purchase;
        }
    }

    /**
     * Popula as unidades de destino informadas na abertura do chamado pelo formulário de compras.
     *
     * @param array<int, array<string, mixed>> $tickets
     * @param array<int, string> $ticketContents
     */
    private function addDestinationUnits(array &$tickets, array $ticketContents): void
    {
        if ($tickets === []) {
            return;
        }

        $unresolvedIds = [];
        foreach ($tickets as $ticketId => &$ticket) {
            $parsed = DestinationUnitParser::parseFromContent($ticketContents[$ticketId] ?? '');
            if ($parsed['units'] !== []) {
                $ticket['unidade_destino'] = $parsed['label'];
                $ticket['unidades_destino'] = $parsed['units'];
                $ticket['unidades_destino_quantidades'] = $parsed['quantities'];
            } else {
                $unresolvedIds[] = (int) $ticketId;
            }
        }
        unset($ticket);

        if ($unresolvedIds === []) {
            return;
        }

        $this->addDestinationUnitsFromFormAnswers($tickets, $unresolvedIds);
    }

    /**
     * Complementa a leitura via tabela nativa de respostas de formulários do GLPI 11, quando existir.
     *
     * @param array<int, array<string, mixed>> $tickets
     * @param list<int> $ticketIds
     */
    private function addDestinationUnitsFromFormAnswers(array &$tickets, array $ticketIds): void
    {
        if ($ticketIds === [] || !$this->db->tableExists('glpi_forms_answerssets')) {
            return;
        }

        try {
            $ticketToAnswerSet = [];

            if (
                $this->db->tableExists('glpi_forms_destinations_answerssets_formdestinationitems')
                && $this->db->fieldExists('glpi_forms_destinations_answerssets_formdestinationitems', 'forms_answerssets_id')
            ) {
                $rows = $this->db->request([
                    'SELECT' => ['items_id', 'forms_answerssets_id'],
                    'FROM' => 'glpi_forms_destinations_answerssets_formdestinationitems',
                    'WHERE' => [
                        'itemtype' => 'Ticket',
                        'items_id' => $ticketIds,
                    ],
                ]);
                foreach ($rows as $row) {
                    $tId = (int) ($row['items_id'] ?? 0);
                    $asId = (int) ($row['forms_answerssets_id'] ?? 0);
                    if ($tId > 0 && $asId > 0 && !isset($ticketToAnswerSet[$tId])) {
                        $ticketToAnswerSet[$tId] = $asId;
                    }
                }
            }

            $remainingIds = array_values(array_diff($ticketIds, array_keys($ticketToAnswerSet)));
            if ($remainingIds !== [] && $this->db->tableExists('glpi_items_tickets')) {
                $rows = $this->db->request([
                    'SELECT' => ['tickets_id', 'items_id'],
                    'FROM' => 'glpi_items_tickets',
                    'WHERE' => [
                        'itemtype' => 'Glpi\\Form\\AnswersSet',
                        'tickets_id' => $remainingIds,
                    ],
                ]);
                foreach ($rows as $row) {
                    $tId = (int) ($row['tickets_id'] ?? 0);
                    $asId = (int) ($row['items_id'] ?? 0);
                    if ($tId > 0 && $asId > 0 && !isset($ticketToAnswerSet[$tId])) {
                        $ticketToAnswerSet[$tId] = $asId;
                    }
                }
            }

            if ($ticketToAnswerSet === []) {
                return;
            }

            $answerSetIds = array_values(array_unique(array_values($ticketToAnswerSet)));
            $decodedByAnswerSet = [];
            $questionIds = [];

            foreach ($this->db->request([
                'SELECT' => ['id', 'answers'],
                'FROM' => 'glpi_forms_answerssets',
                'WHERE' => ['id' => $answerSetIds],
            ]) as $row) {
                $asId = (int) ($row['id'] ?? 0);
                $decoded = json_decode((string) ($row['answers'] ?? ''), true);
                if ($asId <= 0 || !is_array($decoded)) {
                    continue;
                }
                $decodedByAnswerSet[$asId] = $decoded;
                foreach ($decoded as $entry) {
                    if (is_array($entry) && isset($entry['question_id']) && is_numeric($entry['question_id'])) {
                        $qId = (int) $entry['question_id'];
                        if ($qId > 0) {
                            $questionIds[$qId] = $qId;
                        }
                    }
                }
            }

            if ($decodedByAnswerSet === []) {
                return;
            }

            $questionOptions = [];
            $questionNames = [];
            if ($questionIds !== [] && $this->db->tableExists('glpi_forms_questions')) {
                $selectCols = ['id', 'name'];
                $hasExtraData = $this->db->fieldExists('glpi_forms_questions', 'extra_data');
                if ($hasExtraData) {
                    $selectCols[] = 'extra_data';
                }
                foreach ($this->db->request([
                    'SELECT' => $selectCols,
                    'FROM' => 'glpi_forms_questions',
                    'WHERE' => ['id' => array_values($questionIds)],
                ]) as $qRow) {
                    $qId = (int) ($qRow['id'] ?? 0);
                    if ($qId <= 0) {
                        continue;
                    }
                    $questionNames[$qId] = trim((string) ($qRow['name'] ?? ''));
                    if ($hasExtraData && !empty($qRow['extra_data'])) {
                        $extra = json_decode((string) $qRow['extra_data'], true);
                        if (is_array($extra) && isset($extra['options']) && is_array($extra['options'])) {
                            $opts = [];
                            foreach ($extra['options'] as $optKey => $optVal) {
                                if (is_scalar($optVal)) {
                                    $opts[(string) $optKey] = (string) $optVal;
                                }
                            }
                            if ($opts !== []) {
                                $questionOptions[$qId] = $opts;
                            }
                        }
                    }
                }
            }

            foreach ($ticketToAnswerSet as $tId => $asId) {
                if (!isset($tickets[$tId], $decodedByAnswerSet[$asId])) {
                    continue;
                }
                $entries = $decodedByAnswerSet[$asId];
                foreach ($entries as &$entry) {
                    if (is_array($entry)) {
                        $qId = (int) ($entry['question_id'] ?? 0);
                        if (empty($entry['question_label']) && $qId > 0 && !empty($questionNames[$qId])) {
                            $entry['question_label'] = $questionNames[$qId];
                        }
                    }
                }
                unset($entry);

                $parsed = DestinationUnitParser::parseFromAnswers($entries, $questionOptions);
                if ($parsed['units'] !== []) {
                    $tickets[$tId]['unidade_destino'] = $parsed['label'];
                    $tickets[$tId]['unidades_destino'] = $parsed['units'];
                    $tickets[$tId]['unidades_destino_quantidades'] = $parsed['quantities'];
                }
            }
        } catch (\Throwable) {
            // Ignora silenciosamente caso a instalação utilize estrutura customizada de formulários.
        }
    }

    private function addNativeLocations(array &$tickets): void
    {
        if ($tickets === []) {
            return;
        }
        $cache = [];
        foreach ($tickets as $tId => &$ticket) {
            $locId = (int) ($ticket['locations_id'] ?? 0);
            if ($locId > 0) {
                $name = $this->description('Location', $locId, $cache);
                if ($name === null || $name === '') {
                    try {
                        $lRow = $this->db->request([
                            'SELECT' => ['name', 'completename'],
                            'FROM' => 'glpi_locations',
                            'WHERE' => ['id' => $locId],
                        ])->current();
                        if ($lRow) {
                            $name = trim((string) (($lRow['completename'] ?? '') ?: ($lRow['name'] ?? '')));
                        }
                    } catch (\Throwable) {}
                }
                if ($name !== null && $name !== '') {
                    $ticket['location_name'] = $name;
                    if (!isset($ticket['informacoesCompra']['local_de_uso_descricao'])
                        || trim((string) $ticket['informacoesCompra']['local_de_uso_descricao']) === '') {
                        if (!is_array($ticket['informacoesCompra'])) {
                            $ticket['informacoesCompra'] = [];
                        }
                        $ticket['informacoesCompra']['local_de_uso_descricao'] = $name;
                    }
                }
            }
        }
    }

    private function addNativeSuppliers(array &$tickets): void
    {
        if ($tickets === []) {
            return;
        }
        if (!$this->db->tableExists('glpi_suppliers_tickets') || !$this->db->tableExists('glpi_suppliers')) {
            return;
        }

        $ticketIds = array_map('intval', array_keys($tickets));
        if ($ticketIds === []) {
            return;
        }
        $ticketIdsList = implode(',', $ticketIds);
        $sql = "SELECT st.tickets_id, s.name, s.completename
            FROM glpi_suppliers_tickets st
            INNER JOIN glpi_suppliers s ON s.id = st.suppliers_id
            WHERE st.tickets_id IN ({$ticketIdsList})";

        try {
            $result = $this->db->doQuery($sql);
            if ($result !== false) {
                $ticketSuppliers = [];
                while ($row = $this->db->fetchAssoc($result)) {
                    $tId = (int) ($row['tickets_id'] ?? 0);
                    $name = trim((string) (($row['completename'] ?? '') !== '' ? $row['completename'] : ($row['name'] ?? '')));
                    if ($name !== '' && $tId > 0) {
                        $ticketSuppliers[$tId][] = $name;
                    }
                }

                foreach ($ticketSuppliers as $tId => $names) {
                    if (isset($tickets[$tId])) {
                        $supplierNames = implode(', ', array_unique($names));
                        $tickets[$tId]['supplier_name'] = $supplierNames;
                        if (!isset($tickets[$tId]['informacoesCompra']['fornecedor_descricao'])
                            || trim((string) $tickets[$tId]['informacoesCompra']['fornecedor_descricao']) === '') {
                            if (!is_array($tickets[$tId]['informacoesCompra'])) {
                                $tickets[$tId]['informacoesCompra'] = [];
                            }
                            $tickets[$tId]['informacoesCompra']['fornecedor_descricao'] = $supplierNames;
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Silenciosamente ignora caso a tabela tenha estrutura customizada
        }
    }

    private function description(string $itemtype, int $id, array &$cache): ?string
    {
        if ($id <= 0 || !class_exists($itemtype)) {
            return null;
        }
        $key = $itemtype . ':' . $id;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $item = new $itemtype();
            if (!$item->getFromDB($id)) {
                return $cache[$key] = null;
            }
            $fieldOrder = $itemtype === 'Location'
                ? ['completename', 'name', 'comment', 'label', 'title']
                : ['name', 'completename', 'comment', 'realname', 'firstname', 'label', 'title'];
            foreach ($fieldOrder as $field) {
                $value = trim((string) ($item->fields[$field] ?? ''));
                if ($value !== '') {
                    return $cache[$key] = $value;
                }
            }
        } catch (\Throwable) {
            return $cache[$key] = null;
        }
        return $cache[$key] = null;
    }

    private function money(mixed $value): float
    {
        $normalized = preg_replace('/[^\d,.-]/', '', (string) $value) ?? '';
        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
        }
        $normalized = str_replace(',', '.', $normalized);
        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    public static function parseTimestamp(?string $value, bool $end = false): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $raw = trim($value);
        foreach (['!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d', '!d/m/Y', '!d-m-Y', '!d/m/Y H:i:s', '!d/m/Y H:i', '!d-m-Y H:i:s', '!d-m-Y H:i'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $raw);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $hasTime = str_contains($format, 'H:i');
                if (!$hasTime) {
                    $date = $end ? $date->setTime(23, 59, 59) : $date->setTime(0, 0, 0);
                }
                return $date->getTimestamp();
            }
        }
        $ts = strtotime($raw);
        if ($ts !== false) {
            return $ts;
        }
        return null;
    }
}
