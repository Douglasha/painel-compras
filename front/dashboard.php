<?php

include '../../../inc/includes.php';

use GlpiPlugin\Compras\ApiException;
use GlpiPlugin\Compras\Dashboard;
use GlpiPlugin\Compras\DestinationUnitParser;
use GlpiPlugin\Compras\Menu;
use GlpiPlugin\Compras\Rights;

Session::checkLoginUser();
if (!Rights::canView()) {
    Html::displayErrorAndDie('Você precisa de permissão para visualizar o Painel de Compras.');
}

$usesHub = Plugin::isPluginActive('unimedhub');
Html::header(
    'Painel de Compras',
    $_SERVER['PHP_SELF'],
    $usesHub ? 'unimedapps' : 'tools',
    $usesHub ? 'GlpiPlugin\\Unimedhub\\Menu' : Menu::class,
    $usesHub ? 'compras' : ''
);

$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currency = static fn(mixed $value): string => 'R$ ' . number_format((float) $value, 2, ',', '.');
$date = static function (mixed $value, bool $withTime = false): string {
    $raw = trim((string) $value);
    if ($raw === '') {
        return '—';
    }
    $timestamp = strtotime($raw);
    return $timestamp === false ? $raw : date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
};
$query = $_GET;
if (empty($query)) {
    $query['competencia'] = date('Y-m');
} elseif (!empty($query['data_aprovacao_inicio']) || !empty($query['data_aprovacao_fim'])) {
    if (empty($query['data_inicio']) && empty($query['data_fim'])) {
        $query['competencia'] = '';
    }
}

$error = null;
$tickets = [];
try {
    $tickets = Dashboard::query($query);
} catch (ApiException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    Toolbox::logError('Plugin Compras dashboard: ' . $exception->getMessage());
    $error = 'Não foi possível carregar os chamados. Verifique se o plugin Fields e o bloco Informações da compra estão ativos.';
}
$totals = Dashboard::totals($tickets);
$queryString = http_build_query(array_filter($query, static fn(mixed $value): bool => !is_array($value) && $value !== ''));

echo '<link rel="stylesheet" href="../public/css/dashboard.css">';
echo '<div class="container-xl compras-dashboard">';
echo '<div class="page-header d-print-none"><div class="row align-items-center"><div class="col">';
echo '<h2 class="page-title"><i class="ti ti-shopping-cart me-2 text-primary"></i>Painel de Compras</h2>';
echo '<div class="text-secondary mt-1">Acompanhamento consolidado das solicitações da categoria de Compras.</div>';
echo '</div><div class="col-auto"><a class="btn btn-outline-primary" href="export.php?' . $e($queryString) . '">';
echo '<i class="ti ti-file-spreadsheet me-1"></i>Exportar CSV</a></div></div></div>';

$availableDestinationUnits = Dashboard::destinationUnits();
$selectedDestinationUnit = isset($query['unidade_destino']) && !is_array($query['unidade_destino'])
    ? (DestinationUnitParser::resolveUnitName((string) $query['unidade_destino']) ?? trim((string) $query['unidade_destino']))
    : '';
$availableLocations = Dashboard::locations($tickets);
if (!empty($query['local']) && !in_array($query['local'], $availableLocations, true)) {
    $availableLocations[] = (string) $query['local'];
    natcasesort($availableLocations);
}

echo '<div class="card mt-3 d-print-none"><div class="card-body"><form method="get" class="row g-3 align-items-end" id="compras-filters">';
echo '<div class="col-12 col-md-2"><label class="form-label">Competência</label><input class="form-control" type="month" name="competencia" value="' . $e($query['competencia'] ?? '') . '"></div>';
echo '<div class="col-6 col-md-2"><label class="form-label">Abertura inicial</label><input class="form-control" type="date" name="data_inicio" value="' . $e($query['data_inicio'] ?? '') . '"></div>';
echo '<div class="col-6 col-md-2"><label class="form-label">Abertura final</label><input class="form-control" type="date" name="data_fim" value="' . $e($query['data_fim'] ?? '') . '"></div>';
echo '<div class="col-6 col-md-2"><label class="form-label">Aprovação inicial</label><input class="form-control" type="date" name="data_aprovacao_inicio" value="' . $e($query['data_aprovacao_inicio'] ?? '') . '"></div>';
echo '<div class="col-6 col-md-2"><label class="form-label">Aprovação final</label><input class="form-control" type="date" name="data_aprovacao_fim" value="' . $e($query['data_aprovacao_fim'] ?? '') . '"></div>';
echo '<div class="col-6 col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">Todos</option>';
foreach ([1 => 'Novo', 2 => 'Processando (Atribuído)', 3 => 'Processando (Planejado)', 4 => 'Pendente', 5 => 'Solucionado', 6 => 'Fechado'] as $id => $label) {
    echo '<option value="' . $id . '"' . ((string) ($query['status'] ?? '') === (string) $id ? ' selected' : '') . '>' . $e($label) . '</option>';
}
echo '</select></div>';
echo '<div class="col-12 col-sm-6 col-md-2"><label class="form-label">Unidade de destino</label><select class="form-select" name="unidade_destino"><option value="">Todas</option>';
foreach ($availableDestinationUnits as $unitOption) {
    $selected = ($selectedDestinationUnit === $unitOption) ? ' selected' : '';
    echo '<option value="' . $e($unitOption) . '"' . $selected . '>' . $e($unitOption) . '</option>';
}
echo '</select></div>';
echo '<div class="col-12 col-sm-6 col-md-2"><label class="form-label">Local</label><select class="form-select" name="local"><option value="">Todos</option>';
foreach ($availableLocations as $locOption) {
    $selected = ((string) ($query['local'] ?? '') === (string) $locOption) ? ' selected' : '';
    echo '<option value="' . $e($locOption) . '"' . $selected . '>' . $e($locOption) . '</option>';
}
echo '</select></div>';
echo '<div class="col-12 col-sm-6 col-md-3"><label class="form-label">Fornecedor</label><input class="form-control" name="fornecedor" value="' . $e($query['fornecedor'] ?? '') . '" placeholder="Nome do fornecedor"></div>';
echo '<div class="col-12 col-sm-6 col-md-3"><label class="form-label">Busca rápida na tabela</label><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span><input id="compras-search" class="form-control" type="search" placeholder="Chamado, item, unidade, local..."></div></div>';
echo '<div class="col-auto d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-filter me-1"></i>Aplicar</button><a class="btn btn-ghost-secondary" href="dashboard.php"><i class="ti ti-x me-1"></i>Limpar</a></div>';
echo '</form><div class="form-hint mt-2">Filtre por competência, período de abertura, período de aprovação, status, unidade de destino (abertura do formulário), local ou fornecedor conforme necessário.</div></div></div>';

if ($error !== null) {
    echo '<div class="alert alert-danger mt-3"><i class="ti ti-alert-circle me-2"></i>' . $e($error) . '</div>';
}

echo '<div class="row row-cards mt-1">';
foreach ([
    [$totals['count'], 'Solicitações', 'ti ti-ticket', 'blue', 'Registros no período'],
    [$currency($totals['initial']), 'Valor inicial', 'ti ti-currency-real', 'azure', 'Total antes da negociação'],
    [$currency($totals['negotiated']), 'Valor negociado', 'ti ti-receipt', 'indigo', 'Total após negociação'],
    [$currency($totals['discount']), 'Economia obtida', 'ti ti-trending-down', 'green', 'Diferença negociada'],
    [$totals['approved'], 'Aprovadas', 'ti ti-circle-check', 'teal', 'Com data de aprovação'],
] as [$value, $label, $icon, $color, $hint]) {
    echo '<div class="col-12 col-sm-6 col-xl"><div class="card h-100"><div class="card-body d-flex align-items-center">';
    echo '<span class="avatar bg-' . $color . '-lt me-3"><i class="' . $icon . '"></i></span><div class="min-w-0">';
    echo '<div class="h2 mb-0 text-truncate">' . $e($value) . '</div><div class="fw-medium">' . $e($label) . '</div><div class="text-secondary small">' . $e($hint) . '</div>';
    echo '</div></div></div></div>';
}
echo '</div>';

echo '<div class="card mt-3 compras-grid-card"><div class="card-header"><div><h3 class="card-title">Solicitações de compras</h3><div class="text-secondary small"><span id="compras-visible-count">' . count($tickets) . '</span> registro(s)</div></div>';
echo '<div class="ms-auto text-secondary small d-none d-md-flex align-items-center"><i class="ti ti-arrows-move-horizontal me-1"></i>Role para visualizar todas as colunas</div></div>';
echo '<div class="table-responsive compras-grid-scroll"><table class="table table-vcenter card-table table-hover" id="compras-table"><thead><tr>';
foreach (['Chamado', 'Abertura', 'Status', 'Item', 'Tipo', 'Unidade de destino', 'Local de uso', 'Fornecedor', 'Compra', 'Aprovação', 'Inicial', 'Negociado', 'Economia'] as $heading) {
    echo '<th>' . $e($heading) . '</th>';
}
echo '</tr></thead><tbody>';
if ($tickets === [] && $error === null) {
    echo '<tr class="compras-empty"><td colspan="13" class="text-center text-secondary py-5"><i class="ti ti-shopping-cart-off fs-1 d-block mb-2"></i>Nenhuma solicitação encontrada para os filtros informados.</td></tr>';
}
$statusBadges = [1 => 'bg-blue-lt', 2 => 'bg-azure-lt', 3 => 'bg-indigo-lt', 4 => 'bg-yellow-lt', 5 => 'bg-green-lt', 6 => 'bg-secondary-lt'];
foreach ($tickets as $ticket) {
    $value = static fn(array $keys, mixed $default = ''): mixed => Dashboard::purchaseValue($ticket, $keys, $default);
    $initial = Dashboard::money($value(['valorinicialfield']));
    $negotiated = Dashboard::money($value(['valornegociadofield']));
    $discount = (float) $value(['descontorecebidofield'], 0);
    $ticketUrl = Ticket::getFormURLWithID((int) $ticket['id'], false);
    echo '<tr class="compras-row"><td><a class="fw-bold" href="' . $e($ticketUrl) . '">#' . (int) $ticket['id'] . '</a><div class="text-secondary small compras-ticket-name">' . $e($ticket['name']) . '</div></td>';
    echo '<td class="text-nowrap">' . $e($date($ticket['date_creation'], true)) . '</td>';
    echo '<td><span class="badge ' . $e($statusBadges[(int) $ticket['status']] ?? 'bg-secondary-lt') . '">' . $e($ticket['status_name'] ?? '—') . '</span></td>';
    echo '<td>' . $e($value(['itenfield'], '—')) . '</td><td>' . $e($value(['tipo_descricao'], '—')) . '</td>';
    echo '<td>' . $e(Dashboard::destinationUnitLabel($ticket, '—')) . '</td>';
    echo '<td>' . $e($value(['local_de_uso_descricao', 'setordeusofield', 'location_name'], '—')) . '</td><td>' . $e($value(['fornecedor_descricao', 'fornecedorfield', 'fornecedoresfield', 'fornecedor', 'fornecedores', 'nomefornecedorfield'], '—')) . '</td>';
    echo '<td class="text-nowrap">' . $e($date($value(['datadacomprafield']))) . '</td><td class="text-nowrap">' . $e($date($value(['dataaprovaofield']))) . '</td>';
    echo '<td class="text-nowrap">' . $e($currency($initial)) . '</td><td class="text-nowrap fw-medium">' . $e($currency($negotiated)) . '</td>';
    echo '<td class="text-nowrap text-success fw-bold">' . $e($currency($discount)) . '</td></tr>';
}
echo '<tr id="compras-no-search" hidden><td colspan="13" class="text-center text-secondary py-5">Nenhum registro corresponde à busca rápida.</td></tr>';
echo '</tbody></table></div></div></div>';
echo '<script src="../public/js/dashboard.js"></script>';

Html::footer();
