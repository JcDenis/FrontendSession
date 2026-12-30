<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use Dotclear\App;
use Dotclear\Helper\Network\Http;
use Dotclear\Helper\Network\Mail\Mail as RootMail;

/**
 * @brief       FrontendSession module mail helper.
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class Mail
{
    /**
     * Send mail.
     */
    private static function mailSender(string $dest, string $subject, string $message): void
    {
        if (My::settings()->getStr('email_from', false) === '') {
            return;
        }

        $email_from = is_string($email_from = My::settings()->get('email_from')) ? $email_from : '';

        if ($email_from !== '') {
            $headers = [
                'From: ' . sprintf('%1$s <' . $email_from . '>', RootMail::B64Header(App::blog()->name())),
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8;',
                'Content-Transfer-Encoding: 8bit',
                'X-Originating-IP: ' . Http::realIP(),
                'X-Mailer: Dotclear',
                'X-Blog-Id: ' . RootMail::B64Header(App::blog()->id()),
                'X-Blog-Name: ' . RootMail::B64Header(App::blog()->name()),
                'X-Blog-Url: ' . RootMail::B64Header(App::blog()->url()),
            ];

            $subject = RootMail::B64Header(sprintf('[%s] %s', App::blog()->name(), $subject));

            RootMail::sendMail($dest, $subject, $message, $headers);
        }
    }

    /**
     * Send activation mail.
     */
    public static function sendActivationMail(string $user_email): void
    {
        // user email
        self::mailSender(
            $user_email,
            __('Confirmation of activation'),
            wordwrap(
                sprintf(__('Thank you for your registration on blog "$s"!'), App::blog()->name()) . "\n\n" .
                    __('Your account is now activated.') . "\n" .
                    sprintf(__('You can now sign in to: %s'), App::blog()->url() . App::url()->getURLFor(My::id())) . "\n",
                80
            )
        );
    }

    /**
     * Send registration email.
     */
    public static function sendRegistrationMail(string $user_id, #[\SensitiveParameter] string $user_pwd, string $user_email): void
    {
        // user email
        self::mailSender(
            $user_email,
            __('Confirmation of registration'),
            wordwrap(
                sprintf(__('Thank you for your registration on blog "%s"!'), App::blog()->name()) . "\n\n" .
                    __('Site:') . ' ' . App::blog()->name() . ' - ' . App::blog()->url() . "\n" .
                    __('Username:') . ' ' . $user_id . "\n" .
                    __('Password:') . ' ' . __('Your wonderful, mysterious, and unbreakable password, the one you have memorised and/or saved in your favourite password manager.') . "\n\n" .
                    __('Administrators need to review before activate your account but they will do it as soon as possible.') . "\n" .
                    __('You will receive an email when it will be ready.') . "\n",
                80
            )
        );

        // admin email
        $email_registration = is_string($email_registration = My::settings()->get('email_registration')) ? $email_registration : '';

        $mails = explode(',', $email_registration);
        foreach ($mails as $mail) {
            if (trim($mail) !== '') {
                self::mailSender(
                    trim($mail),
                    __('New user registration'),
                    wordwrap(
                        sprintf(__('A new user registration has been made on blog "%s" (%s)!'), App::blog()->name(), App::blog()->id()) . "\n\n" .
                            __('Username:') . ' ' . $user_id . "\n" .
                            __('Email:') . ' ' . $user_email . "\n" .
                            __('Administrators need to review user account and activate it.') . "\n" .
                            App::config()->adminUrl() . '?' . http_build_query([
                                'process'    => 'Users',
                                'status'     => My::USER_PENDING,
                                'q'          => $user_id,
                                'switchblog' => App::blog()->id(),
                            ]) . "\n",
                        80
                    )
                );
            }
        }
    }

    /**
     * Send profile change request email to administrators.
     *
     * @param   array<string, string>   $profil     The requested profile fields
     */
    public static function sendProfilChangeMail(string $user_id, array $profil): void
    {
        $email_registration = is_string($email_registration = My::settings()->get('email_registration')) ? $email_registration : '';

        $user  = App::users()->getUser($user_id);
        $mails = explode(',', $email_registration);
        foreach ($mails as $mail) {
            if (trim($mail) !== '') {
                self::mailSender(
                    trim($mail),
                    __('User profile change request'),
                    sprintf(__('A user asks to change his profile on blog "%s" (%s).'), App::blog()->name(), App::blog()->id()) . "\n\n" .
                        __('Username:') . ' ' . $user_id . "\n" .
                        __('Display name:') . ' ' . $user->strField('user_displayname') . ' => ' . ($profil['user_displayname'] ?? '') . "\n" .
                        __('First Name:') . ' ' . $user->strField('user_firstname') . ' => ' . ($profil['user_firstname'] ?? '') . "\n" .
                        __('Last Name:') . ' ' . $user->strField('user_name') . ' => ' . ($profil['user_name'] ?? '') . "\n\n" .
                        __('Administrators need to review this change and validate or refuse it.') . "\n" .
                        // manual admin URL as we are in Frontend
                        App::config()->adminUrl() . '?' . http_build_query([
                            'process'    => 'Plugin',
                            'p'          => My::id(),
                            'switchblog' => App::blog()->id(),
                        ]) . "\n"
                );
            }
        }
    }

    /**
     * Send profile change decision email to user.
     */
    public static function sendProfilDecisionMail(string $user_email, bool $accepted): void
    {
        self::mailSender(
            $user_email,
            __('Your profile change'),
            wordwrap(
                ($accepted ? __('Your profile change has been validated by an administrator.') : __('Your profile change has been refused by an administrator.')) . "\n\n" .
                    __('Site:') . ' ' . App::blog()->name() . ' - ' . App::blog()->url() . "\n" .
                    App::blog()->url() . App::url()->getURLFor(My::id()) . "\n",
                80
            )
        );
    }

    /**
     * Send recovery key email.
     */
    public static function sendRecoveryMail(string $user_id, #[\SensitiveParameter] string $user_key, string $user_email): void
    {
        self::mailSender(
            $user_email,
            __('Password reset'),
            wordwrap(
                __('Someone has requested to reset the password for the following site and username.') . "\n\n" .
                    __('Site:') . ' ' . App::blog()->name() . ' - ' . App::blog()->url() . "\n" .
                    __('Username:') . ' ' . $user_id . "\n\n" .
                    __('To reset your password visit the following address, otherwise just ignore this email and nothing will happen.') . "\n" .
                    App::blog()->url() . App::url()->getURLFor(My::id()) . '/' . My::ACTION_RECOVER . '/' . $user_key . "\n",
                80
            )
        );
    }

    /**
     * Send recovery password email.
     */
    public static function sendPasswordMail(string $user_id, #[\SensitiveParameter] string $user_pwd, string $user_email): void
    {
        self::mailSender(
            $user_email,
            __('Your new password'),
            wordwrap(
                __('Someone has requested to reset the password for the following site and username.') . "\n\n" .
                    __('Site:') . ' ' . App::blog()->name() . ' - ' . App::blog()->url() . "\n" .
                    __('Username:') . ' ' . $user_id . "\n" .
                    __('Password:') . ' ' . $user_pwd . "\n" .
                    __('To change this password visit the following address and sign in with these idents.') . "\n" .
                    App::blog()->url() . App::url()->getURLFor(My::id()) . "\n",
                80
            )
        );
    }
}
