<?php

namespace GlpiPlugin\Compras;

use CommonGLPI;
use Glpi\Application\View\TemplateRenderer;
use ProfileRight;

final class Profile extends \Profile
{
    public const RIGHT_DASHBOARD = Rights::RIGHT_NAME;

    public static $rightname = 'profile';

    public static function getTypeName($nb = 0): string
    {
        return 'Painel de Compras';
    }

    public static function getIcon(): string
    {
        return 'ti ti-shopping-cart';
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if (
            $item instanceof \Profile
            && (int) $item->getID() > 0
            && $item->getField('interface') === 'central'
        ) {
            return self::createTabEntry(self::getTypeName());
        }

        return '';
    }

    public static function displayTabContentForItem(
        CommonGLPI $item,
        $tabnum = 1,
        $withtemplate = 0
    ): bool {
        if (!$item instanceof \Profile || !self::canView()) {
            return false;
        }

        $profile = new \Profile();
        if (!$profile->getFromDB($item->getID())) {
            return false;
        }

        self::ensureRight((int) $item->getID());

        TemplateRenderer::getInstance()->display('@compras/profile.html.twig', [
            'id'      => $item->getID(),
            'profile' => $profile,
            'title'   => self::getTypeName(),
            'rights'  => self::getAllRights(),
        ]);

        return true;
    }

    /** @return list<array{itemtype: class-string, label: string, field: string, rights: array<int, string>}> */
    public static function getAllRights(): array
    {
        return [[
            'itemtype' => Menu::class,
            'label'    => 'Visualizar o painel e exportar os dados',
            'field'    => Rights::RIGHT_NAME,
            'rights'   => [
                READ => 'Visualizar',
            ],
        ]];
    }

    public static function install(): void
    {
        self::installRights();
    }

    public static function installRights(): void
    {
        global $DB;

        foreach ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_profiles']) as $profile) {
            self::ensureRight((int) $profile['id'], self::ticketReadRight((int) $profile['id']));
        }

        $profileId = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        if ($profileId > 0) {
            $DB->update(
                ProfileRight::getTable(),
                ['rights' => READ],
                ['profiles_id' => $profileId, 'name' => Rights::RIGHT_NAME]
            );
            $_SESSION['glpiactiveprofile'][Rights::RIGHT_NAME] = READ;
        }
    }

    public static function uninstall(): void
    {
        self::uninstallRights();
    }

    public static function uninstallRights(): void
    {
        ProfileRight::deleteProfileRights([Rights::RIGHT_NAME]);
        unset($_SESSION['glpiactiveprofile'][Rights::RIGHT_NAME]);
    }

    public static function initProfile(): void
    {
        $profileId = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        if ($profileId <= 0) {
            return;
        }

        $rights = ProfileRight::getProfileRights($profileId, [Rights::RIGHT_NAME]);
        $_SESSION['glpiactiveprofile'][Rights::RIGHT_NAME]
            = (int) ($rights[Rights::RIGHT_NAME] ?? 0);
    }

    private static function ensureRight(int $profileId, int $default = 0): void
    {
        if (countElementsInTable('glpi_profilerights', [
            'profiles_id' => $profileId,
            'name'        => Rights::RIGHT_NAME,
        ]) > 0) {
            return;
        }

        (new ProfileRight())->add([
            'profiles_id' => $profileId,
            'name'        => Rights::RIGHT_NAME,
            'rights'      => $default & READ,
        ]);
    }

    private static function ticketReadRight(int $profileId): int
    {
        global $DB;

        $iterator = $DB->request([
            'SELECT' => ['rights'],
            'FROM'   => 'glpi_profilerights',
            'WHERE'  => ['profiles_id' => $profileId, 'name' => 'ticket'],
            'LIMIT'  => 1,
        ]);

        return count($iterator) > 0 ? (int) $iterator->current()['rights'] : 0;
    }
}
