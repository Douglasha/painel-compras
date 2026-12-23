<?php

namespace GlpiPlugin\Compras;

final class Dashboard
{
    public static function query(array $query): array
    {
        $parameters = RequestParameters::fromQuery($query);
        global $DB;
        $tickets = (new TicketSearchService($DB))->search($parameters);

        $status = isset($query['status']) && !is_array($query['status']) ? trim((string) $query['status']) : '';
        $supplier = isset($query['fornecedor']) && !is_array($query['fornecedor'])
            ? trim((string) $query['fornecedor'])
            : '';
        $local = isset($query['local']) && !is_array($query['local'])
            ? trim((string) $query['local'])
            : (isset($query['local_de_uso']) && !is_array($query['local_de_uso']) ? trim((string) $query['local_de_uso']) : '');

        if ($status !== '') {
            $tickets = array_values(array_filter(
                $tickets,
                static fn(array $ticket): bool => (string) $ticket['status'] === $status
            ));
        }
        if ($supplier !== '') {
            $needle = self::lower($supplier);
            $tickets = array_values(array_filter($tickets, static function (array $ticket) use ($needle): bool {
                $supplierVal = (string) self::purchaseValue($ticket, [
                    'fornecedor_descricao',
                    'fornecedorfield',
                    'fornecedoresfield',
                    'fornecedor',
                    'fornecedores',
                    'nomefornecedorfield',
                ]);
                return str_contains(self::lower($supplierVal), $needle);
            }));
        }
        if ($local !== '') {
            $needle = self::normalize($local);
            $tickets = array_values(array_filter($tickets, static function (array $ticket) use ($needle): bool {
                $localVal = (string) self::purchaseValue($ticket, [
                    'local_de_uso_descricao',
                    'setordeusofield',
                    'localdeusofield',
                    'local',
                    'setor',
                    'unidade',
                    'location_name',
                ]);
                $haystack = self::normalize($localVal);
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
            }));
        }
        return $tickets;
    }

    public static function totals(array $tickets): array
    {
        $initial = $negotiated = $discount = 0.0;
        $approved = 0;
        foreach ($tickets as $ticket) {
            $initial += self::money(self::purchaseValue($ticket, ['valorinicialfield']));
            $negotiated += self::money(self::purchaseValue($ticket, ['valornegociadofield']));
            $discount += (float) self::purchaseValue($ticket, ['descontorecebidofield'], 0);
            if ((string) self::purchaseValue($ticket, ['dataaprovaofield']) !== '') {
                $approved++;
            }
        }
        return compact('initial', 'negotiated', 'discount', 'approved') + ['count' => count($tickets)];
    }

    public static function purchaseValue(array $ticket, array $keys, mixed $default = ''): mixed
    {
        $purchase = is_array($ticket['informacoesCompra'] ?? null) ? $ticket['informacoesCompra'] : [];
        foreach ($keys as $key) {
            if (isset($purchase[$key]) && trim((string) $purchase[$key]) !== '') {
                return $purchase[$key];
            }
        }
        if (in_array('fornecedor_descricao', $keys, true) && !empty($ticket['supplier_name'])) {
            return $ticket['supplier_name'];
        }
        if ((in_array('local_de_uso_descricao', $keys, true) || in_array('location_name', $keys, true)) && !empty($ticket['location_name'])) {
            return $ticket['location_name'];
        }
        return $default;
    }

    public static function money(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        $normalized = preg_replace('/[^\d,.-]/', '', (string) $value) ?? '';
        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
        }
        $normalized = str_replace(',', '.', $normalized);
        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    public static function normalize(string $value): string
    {
        $val = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
        return strtr($val, [
            'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
            'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o',
            'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n',
            'Á'=>'a','À'=>'a','Ã'=>'a','Â'=>'a','Ä'=>'a','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e',
            'Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i','Ó'=>'o','Ò'=>'o','Õ'=>'o','Ô'=>'o','Ö'=>'o',
            'Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u','Ç'=>'c','Ñ'=>'n',
        ]);
    }

    private static function lower(string $value): string
    {
        return self::normalize($value);
    }

    /**
     * @return list<string>
     */
    public static function destinationUnits(): array
    {
        return DestinationUnitParser::availableUnits();
    }

    public static function destinationUnitLabel(array $ticket, string $default = ''): string
    {
        $label = trim((string) ($ticket['unidade_destino'] ?? ''));
        if ($label !== '') {
            return $label;
        }
        $units = is_array($ticket['unidades_destino'] ?? null) ? $ticket['unidades_destino'] : [];
        if ($units !== []) {
            return implode(', ', $units);
        }
        return $default;
    }

    public static function locations(array $tickets = []): array
    {
        global $DB;
        $locations = [];

        if (isset($DB) && is_object($DB) && method_exists($DB, 'tableExists') && $DB->tableExists('glpi_locations')) {
            try {
                $rows = $DB->request([
                    'SELECT' => ['name', 'completename'],
                    'FROM' => 'glpi_locations',
                    'WHERE' => ['is_deleted' => 0],
                    'ORDER' => ['completename ASC', 'name ASC'],
                ]);
                foreach ($rows as $row) {
                    $name = trim((string) (($row['completename'] ?? '') ?: ($row['name'] ?? '')));
                    if ($name !== '') {
                        $locations[$name] = $name;
                    }
                }
            } catch (\Throwable) {}
        }

        if (isset($DB) && is_object($DB) && method_exists($DB, 'tableExists')) {
            foreach ([
                'glpi_plugin_fields_localdeusofielddropdowns',
                'glpi_plugin_fields_localfielddropdowns',
                'glpi_plugin_fields_locaisfielddropdowns',
                'glpi_plugin_fields_locaisdropdowns',
                'glpi_plugin_fields_localdropdowns',
                'glpi_plugin_fields_setordeusofielddropdowns',
                'glpi_plugin_fields_setorfielddropdowns',
                'glpi_plugin_fields_unidadefielddropdowns',
            ] as $table) {
                if ($DB->tableExists($table)) {
                    try {
                        $rows = $DB->request([
                            'SELECT' => ['name', 'completename'],
                            'FROM' => $table,
                        ]);
                        foreach ($rows as $row) {
                            $name = trim((string) (($row['completename'] ?? '') ?: ($row['name'] ?? '')));
                            if ($name !== '') {
                                $locations[$name] = $name;
                            }
                        }
                    } catch (\Throwable) {}
                }
            }
        }

        foreach ($tickets as $ticket) {
            $loc = trim((string) self::purchaseValue($ticket, ['local_de_uso_descricao', 'setordeusofield', 'location_name']));
            if ($loc !== '' && $loc !== '—') {
                $locations[$loc] = $loc;
            }
        }

        foreach (['Sede', 'Hospital', 'Núcleos'] as $base) {
            $locations[$base] = $base;
        }

        natcasesort($locations);
        return array_values($locations);
    }
}
