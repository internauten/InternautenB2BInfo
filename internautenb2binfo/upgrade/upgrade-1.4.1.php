<?php
declare(strict_types=1);

// Moves the stock info to the price block hook and removes the unused additional info hook.
// Copyright (c) 2026 die.internauten.ch GmbH
// License: MIT

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_1(InternautenB2BInfo $module): bool
{
    // Succeeds also if the hook was never registered.
    $module->unregisterHook('displayProductAdditionalInfo');

    return true;
}
