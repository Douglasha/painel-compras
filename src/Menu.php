<?php

namespace GlpiPlugin\Compras;

use CommonGLPI;
use Session;

final class Menu extends CommonGLPI
{
    public static $rightname = Profile::RIGHT_DASHBOARD;

    public static function getTypeName($nb = 0): string
    {
        return 'Painel de Compras';
    }

    public static function canView(): bool
    {
        return Session::haveRight(self::$rightname, READ);
    }

    public static function getMenuContent(): array|false
    {
        if (!self::canView()) {
            return false;
        }

        return [
            'title' => self::getTypeName(),
            'page' => '/plugins/compras/front/dashboard.php',
            'icon' => 'ti ti-shopping-cart',
            'options' => [
                'dashboard' => [
                    'title' => 'Visão geral',
                    'page' => '/plugins/compras/front/dashboard.php',
                    'icon' => 'ti ti-layout-dashboard',
                ],
            ],
        ];
    }
}
