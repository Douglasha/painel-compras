<?php

use GlpiPlugin\Compras\Menu;
use GlpiPlugin\Compras\Profile as ComprasProfile;

define('PLUGIN_COMPRAS_VERSION', '1.2.0');
define('PLUGIN_COMPRAS_MIN_GLPI_VERSION', '11.0.0');
define('PLUGIN_COMPRAS_MAX_GLPI_VERSION', '12.0.0');

function plugin_init_compras(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['compras'] = true;
    \Plugin::registerClass(ComprasProfile::class, ['addtabon' => \Profile::class]);

    if (\Plugin::isPluginActive('unimedhub')) {
        $PLUGIN_HOOKS['unimedhub_modules']['compras'] = [
            'class' => Menu::class,
            'order' => 30,
        ];
        if (Menu::canView()) {
            $PLUGIN_HOOKS['menu_toadd']['compras'] = ['unimedapps' => [Menu::class]];
        }
    } elseif (Menu::canView()) {
        $PLUGIN_HOOKS['menu_toadd']['compras'] = ['plugins' => Menu::class];
    }

    // A API autentica cada chamada por cabeçalho e não utiliza CSRF de páginas web.
    \Glpi\Http\SessionManager::registerPluginStatelessPath(
        'compras',
        '#^/front/filter-tickets\.php(?:/|$)#'
    );
}

function plugin_version_compras(): array
{
    return [
        'name'         => 'Painel de Compras',
        'version'      => PLUGIN_COMPRAS_VERSION,
        'author'       => 'Moisés Contes (contribuição: Douglas Amaral)',
        'license'      => 'GPLv3+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_COMPRAS_MIN_GLPI_VERSION,
                'max' => PLUGIN_COMPRAS_MAX_GLPI_VERSION,
            ],
            'php' => ['min' => '8.2.0'],
        ],
    ];
}

function plugin_compras_check_prerequisites(): bool
{
    if (version_compare(PHP_VERSION, '8.2.0', '<')) {
        echo 'O plugin Compras requer PHP 8.2 ou superior.';
        return false;
    }

    return true;
}

function plugin_compras_check_config(bool $verbose = false): bool
{
    return true;
}
