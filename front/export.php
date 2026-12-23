<?php

include '../../../inc/includes.php';

use GlpiPlugin\Compras\Dashboard;
use GlpiPlugin\Compras\Rights;

Session::checkLoginUser();
if (!Rights::canView()) {
    Html::displayErrorAndDie('Você precisa de permissão para exportar os dados do Painel de Compras.');
}

try {
    $tickets = Dashboard::query($_GET);
} catch (Throwable $exception) {
    Session::addMessageAfterRedirect($exception->getMessage(), true, ERROR);
    Html::redirect('dashboard.php');
}

$filename = 'compras-' . date('Y-m-d-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$output = fopen('php://output', 'wb');
if ($output === false) {
    exit;
}
fwrite($output, "\xEF\xBB\xBF");
$safeCell = static function (mixed $value): mixed {
    if (!is_string($value)) {
        return $value;
    }
    return preg_match('/^[=+\-@]/', $value) === 1 ? "'" . $value : $value;
};
$writeRow = static function (array $row) use ($output, $safeCell): void {
    fputcsv($output, array_map($safeCell, $row), ';', '"', '');
};
$writeRow([
    'Chamado', 'Título', 'Abertura', 'Status', 'Item', 'Tipo', 'Unidade de destino', 'Local de uso',
    'Fornecedor', 'Data da compra', 'Data da aprovação', 'Forma de pagamento',
    'Valor inicial', 'Valor negociado', 'Economia', 'Aprovado', 'Aprovado por',
    'Nota fiscal', 'Envio financeiro', 'Entregue', 'Avaliação aquisição/recebimento',
    'Custo-benefício', 'Resultado final',
]);

foreach ($tickets as $ticket) {
    $value = static fn(array $keys, mixed $default = ''): mixed => Dashboard::purchaseValue($ticket, $keys, $default);
    $writeRow([
        $ticket['id'], $ticket['name'], $ticket['date_creation'], $ticket['status_name'] ?? '',
        $value(['itenfield']), $value(['tipo_descricao']), Dashboard::destinationUnitLabel($ticket), $value(['local_de_uso_descricao', 'setordeusofield', 'location_name']),
        $value(['fornecedor_descricao', 'fornecedorfield', 'fornecedoresfield', 'fornecedor', 'fornecedores', 'nomefornecedorfield']), $value(['datadacomprafield']), $value(['dataaprovaofield']),
        $value(['formadepgtofield']), Dashboard::money($value(['valorinicialfield'])),
        Dashboard::money($value(['valornegociadofield'])), (float) $value(['descontorecebidofield'], 0),
        $value(['aprovado_descricao']), $value(['aprovado_por_descricao']), $value(['nota_fiscal_descricao']),
        $value(['envio_financeiro_descricao']), $value(['entregue_descricao']),
        $value(['avaliar_aquisicao_recebimento_descricao']), $value(['custo_beneficio_descricao']),
        $value(['avaliar_resultado_final_descricao']),
    ]);
}
fclose($output);
exit;
