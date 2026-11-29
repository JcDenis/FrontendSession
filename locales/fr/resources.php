<?php

declare(strict_types=1);

/**
 * @file
 * @brief       The module backend helper resource
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
\Dotclear\App::backend()->resources()
    ->set('help', 'FrontendSession', __DIR__ . '/help/help.html');
