<?php

namespace GlpiPlugin\Compras;

use CommonGLPI;

final class Menu extends CommonGLPI
{
    public static $rightname = Rights::RIGHT_NAME;

    public static function getTypeName($nb = 0): string
    {
        return 'Painel de Compras';
    }

    public static function canView(): bool
    {
        return Rights::canView();
    }

    public static function getMenuContent(): array|false
    {
        if (!self::canView()) {
            return false;
        }

        return [
            'title'   => self::getTypeName(),
            'page'    => '/plugins/compras/front/dashboard.php',
            'icon'    => 'ti ti-shopping-cart',
            'options' => [
                'dashboard' => [
                    'title' => 'Visão geral',
                    'page'  => '/plugins/compras/front/dashboard.php',
                    'icon'  => 'ti ti-layout-dashboard',
                ],
            ],
        ];
    }
}
