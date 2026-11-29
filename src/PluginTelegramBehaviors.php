<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use Dotclear\App;
use Dotclear\Database\Cursor;
use Dotclear\Plugin\TelegramNotifier\Telegram;
use Dotclear\Plugin\TelegramNotifier\TelegramAction;

/**
 * @brief       FrontendSession plugin TelegramNotifier behaviors.
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class PluginTelegramBehaviors
{
    /**
     * Add telegram action for new frontend registration.
     */
    public static function TelegramNotifierAddActions(Telegram $telegram): void
    {
        $telegram->addActions([
            // On frontend user registration
            new TelegramAction(
                id: My::id() . 'AfterSignup',
                type: 'message',
                name: __('New frontend registration'),
                description: __('Send message on new user frontend registration'),
                permissions: App::auth()->makePermissions([App::auth()::PERMISSION_ADMIN])
            ),
            // On frontend user profile change request
            new TelegramAction(
                id: My::id() . 'AfterProfilChange',
                type: 'message',
                name: __('New profile change request'),
                description: __('Send message on new user profile change request from frontend'),
                permissions: App::auth()->makePermissions([App::auth()::PERMISSION_ADMIN])
            ),
        ]);
    }

    /**
     * Telegram notification.
     */
    public static function FrontendSessionAfterSignup(Cursor $cur): void
    {
        if (!App::plugins()->moduleExists('TelegramNotifier')) {
            return;
        }

        $user_id    = $cur->strField('user_id');
        $user_email = $cur->strField('user_email');

        $message = sprintf('*%s*', __('New user registration')) . "\n" .
            "-- \n" .
            sprintf(__('*Blog:* [%s](%s)'), App::blog()->name(), App::blog()->url()) . "\n" .
            sprintf(__('*User:* %s'), $user_id) . "\n" .
            sprintf(__('*Email:* %s'), $user_email) . "\n" .
            "-- \n" .
            __('Follow this link below to validate it:') . "\n" .
            // manual admin URL as we are in Frontend
            App::config()->adminUrl() . '?process=User&id=' . $user_id;

        $telegram = new Telegram();
        $telegram
            ->setAction(My::id() . 'AfterSignup')
            ->setContent($message)
            ->setFormat('markdown')
            ->send();
    }

    /**
     * Telegram notification on profile change request.
     */
    public static function FrontendSessionAfterProfilChange(string $user_id): void
    {
        if (!App::plugins()->moduleExists('TelegramNotifier')) {
            return;
        }

        $message = sprintf('*%s*', __('User profile change request')) . "\n" .
            "-- \n" .
            sprintf(__('*Blog:* [%s](%s)'), App::blog()->name(), App::blog()->url()) . "\n" .
            sprintf(__('*User:* %s'), $user_id) . "\n" .
            "-- \n" .
            __('Follow this link below to validate it:') . "\n" .
            // manual admin URL as we are in Frontend
            App::config()->adminUrl() . '?' . http_build_query(['process' => 'Plugin', 'p' => My::id(), 'switchblog' => App::blog()->id()]);

        $telegram = new Telegram();
        $telegram
            ->setAction(My::id() . 'AfterProfilChange')
            ->setContent($message)
            ->setFormat('markdown')
            ->send();
    }
}
