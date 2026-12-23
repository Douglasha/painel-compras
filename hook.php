<?php

function plugin_compras_install(): bool
{
    \GlpiPlugin\Compras\Profile::install();
    return true;
}

function plugin_compras_uninstall(): bool
{
    \GlpiPlugin\Compras\Profile::uninstall();
    return true;
}
