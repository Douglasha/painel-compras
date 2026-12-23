<?php

namespace GlpiPlugin\Compras;

use CommonGLPI;
use Html;
use ProfileRight;
use Session;

final class Profile extends \Profile
{
    public const RIGHT_DASHBOARD = 'plugin_compras_dashboard';

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        return $item instanceof \Profile
            ? self::createTabEntry('Painel de Compras', 0, $item::getType(), 'ti ti-shopping-cart')
            : '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if ($item instanceof \Profile) {
            self::ensureRight($item->getID());
            (new self())->showRightsForm($item);
        }
        return true;
    }

    public static function getAllRights(): array
    {
        return [[
            'itemtype' => Menu::class,
            'label' => 'Visualizar o painel e exportar os dados',
            'field' => self::RIGHT_DASHBOARD,
            'rights' => [READ => 'Visualizar'],
        ]];
    }

    public static function install(): void
    {
        global $DB;
        foreach ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_profiles']) as $profile) {
            self::ensureRight((int) $profile['id'], self::ticketReadRight((int) $profile['id']));
        }
    }

    public static function uninstall(): void
    {
        ProfileRight::deleteProfileRights([self::RIGHT_DASHBOARD]);
        unset($_SESSION['glpiactiveprofile'][self::RIGHT_DASHBOARD]);
    }

    private static function ensureRight(int $profileId, int $default = 0): void
    {
        if (countElementsInTable('glpi_profilerights', [
            'profiles_id' => $profileId,
            'name' => self::RIGHT_DASHBOARD,
        ]) > 0) {
            return;
        }
        (new ProfileRight())->add([
            'profiles_id' => $profileId,
            'name' => self::RIGHT_DASHBOARD,
            'rights' => $default & READ,
        ]);
    }

    private static function ticketReadRight(int $profileId): int
    {
        global $DB;
        $iterator = $DB->request([
            'SELECT' => ['rights'],
            'FROM' => 'glpi_profilerights',
            'WHERE' => ['profiles_id' => $profileId, 'name' => 'ticket'],
            'LIMIT' => 1,
        ]);
        return count($iterator) > 0 ? (int) $iterator->current()['rights'] : 0;
    }

    private function showRightsForm(\Profile $profile): void
    {
        $canEdit = Session::haveRightsOr(self::$rightname, [CREATE, UPDATE, PURGE]);
        if ($canEdit) {
            echo '<form method="post" action="' . $profile->getFormURL() . '">';
        }
        $profile->displayRightsChoiceMatrix(self::getAllRights(), [
            'canedit' => $canEdit,
            'title' => 'Permissões do Painel de Compras',
        ]);
        if ($canEdit) {
            echo '<div class="center">';
            echo Html::hidden('id', ['value' => $profile->getID()]);
            echo Html::submit(_sx('button', 'Save'), ['name' => 'update']);
            echo '</div>';
            Html::closeForm();
        }
    }
}
