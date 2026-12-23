<?php

include dirname(__DIR__, 4) . '/inc/includes.php';

use GlpiPlugin\Compras\ApiException;
use GlpiPlugin\Compras\Authenticator;
use GlpiPlugin\Compras\RequestParameters;
use GlpiPlugin\Compras\TicketSearchService;

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

/** @return never */
function plugin_compras_api_error(string $message, int $status, string $code): void
{
    http_response_code($status);
    echo json_encode([
        'error' => ['code' => $code, 'message' => $message],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET');
        plugin_compras_api_error('Utilize o método GET.', 405, 'METHOD_NOT_ALLOWED');
    }

    Authenticator::authenticate();
    $parameters = RequestParameters::fromQuery($_GET);
    $tickets = (new TicketSearchService($DB))->search($parameters);

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    echo json_encode(['tickets' => $tickets], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} catch (ApiException $exception) {
    plugin_compras_api_error($exception->getMessage(), $exception->status, $exception->errorCode);
} catch (Throwable $exception) {
    Toolbox::logError('Plugin Compras: ' . $exception->getMessage());
    plugin_compras_api_error('Não foi possível consultar os chamados de compras.', 500, 'INTERNAL_ERROR');
}
