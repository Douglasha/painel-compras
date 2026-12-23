<?php

use GlpiPlugin\Compras\Menu;
use GlpiPlugin\Compras\Profile as ComprasProfile;
use GlpiPlugin\Compras\Rights;

define('PLUGIN_COMPRAS_VERSION', '1.2.1');
define('PLUGIN_COMPRAS_MIN_GLPI_VERSION', '10.0.0');
define('PLUGIN_COMPRAS_MAX_GLPI_VERSION', '12.0.0');

function plugin_init_compras(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['compras'] = true;
    $PLUGIN_HOOKS['change_profile']['compras'] = [ComprasProfile::class, 'initProfile'];

    Plugin::registerClass(ComprasProfile::class, [
        'addtabon' => Profile::class,
    ]);

    $usesHub = Plugin::isPluginActive('unimedhub');
    if ($usesHub) {
        $PLUGIN_HOOKS['unimedhub_modules']['compras'] = [
            'class' => Menu::class,
            'order' => 30,
        ];
    }

    if (Rights::canView()) {
        $menuSection = $usesHub ? 'unimedapps' : 'tools';
        $PLUGIN_HOOKS['menu_toadd']['compras'] = [
            $menuSection => Menu::class,
        ];
    }

    // A API autentica cada chamada por cabeçalho e não utiliza CSRF de páginas web.
    if (
        class_exists(\Glpi\Http\SessionManager::class)
        && method_exists(\Glpi\Http\SessionManager::class, 'registerPluginStatelessPath')
    ) {
        \Glpi\Http\SessionManager::registerPluginStatelessPath(
            'compras',
            '#^/front/filter-tickets\.php(?:/|$)#'
        );
    }
}

function plugin_version_compras(): array
{
    return [
        'name'         => 'Painel de Compras',
        'version'      => PLUGIN_COMPRAS_VERSION,
        'author'       => 'Moisés Contes (contribuição: Douglas Amaral)',
        'license'      => 'GPLv3+',
        'homepage'     => 'https://github.com/Douglasha/painel-compras',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_COMPRAS_MIN_GLPI_VERSION,
                'max' => PLUGIN_COMPRAS_MAX_GLPI_VERSION,
            ],
            'php' => [
                'min' => '8.2.0',
            ],
        ],
    ];
}

function plugin_compras_check_prerequisites(): bool
{
    if (version_compare(PHP_VERSION, '8.2.0', '<')) {
        echo 'O plugin Painel de Compras requer PHP 8.2 ou superior.';
        return false;
    }

    return true;
}

function plugin_compras_check_config(bool $verbose = false): bool
{
    return true;
}
