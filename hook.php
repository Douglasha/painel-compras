<?php

use GlpiPlugin\Compras\Profile as ComprasProfile;

function plugin_compras_install(): bool
{
    ComprasProfile::installRights();
    return true;
}

function plugin_compras_uninstall(): bool
{
    ComprasProfile::uninstallRights();
    return true;
}
