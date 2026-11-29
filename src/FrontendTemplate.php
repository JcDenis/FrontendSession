<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Frontend\Tpl;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Email;
use Dotclear\Helper\Html\Form\Hidden;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Li;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\None;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Password;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Form\Ul;
use Dotclear\Helper\Html\Html;

/**
 * @brief       FrontendSession module template specifics.
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class FrontendTemplate
{
    /**
     * Generic filter helper.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    private static function filter(ArrayObject $attr, string $res): string
    {
        return '<?php echo ' . sprintf(App::frontend()->template()->getFilters($attr), $res) . '; ?>';
    }

    /**
     * Check conditions.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionIf(ArrayObject $attr, string $content): string
    {
        $if   = [];
        $sign = fn ($a): string => (bool) $a ? '' : '!';

        $operator = isset($attr['operator']) && is_string($attr['operator']) ? Tpl::getOperator($attr['operator']) : '&&';

        // allow registration
        if (isset($attr['registration'])) {
            $if[] = $sign($attr['registration']) . My::class . "::settings()->get('enable_registration')";
        }

        // allow password recovery
        if (isset($attr['recovery'])) {
            $if[] = $sign($attr['recovery']) . My::class . "::settings()->get('enable_recovery')";
        }

        // has a condition page link
        if (isset($attr['condition'])) {
            $if[] = $sign($attr['condition']) . My::class . "::settings()->get('condition_page')";
        }

        // session state
        if (isset($attr['state']) && is_string($attr['state'])) {
            $if[] = $sign($attr['state']) . "(App::frontend()->context()->frontend_session?->state == '" . Html::escapeHTML($attr['state']) . "')";
        }

        // session success message
        if (isset($attr['success'])) {
            $if[] = $sign($attr['success']) . "(App::frontend()->context()->frontend_session?->success != '')";
        }

        return $if === [] ?
            $content :
            '<?php if(' . implode(' ' . $operator . ' ', $if) . ') : ?>' . $content . '<?php endif; ?>';
    }

    /**
     * Get module ID.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionNonce(ArrayObject $attr): string
    {
        return self::filter($attr, 'App::nonce()->getNonce()');
    }

    /**
     * Get session page URL.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionUrl(ArrayObject $attr): string
    {
        return self::filter($attr, 'App::blog()->url().App::url()->getURLFor(' . My::class . '::id())' . (empty($attr['signout']) ? '' : ".'/'." . My::class . '::ACTION_SIGNOUT'));
    }

    /**
     * Get user display name.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionUser(ArrayObject $attr): string
    {
        return self::filter($attr, "(App::auth()->userID() != '' ? App::auth()->getInfo('user_cn') : '')");
    }

    /**
     * Get text when action succeed.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionSuccess(ArrayObject $attr): string
    {
        return self::filter($attr, "App::frontend()->context()->frontend_session?->success ?: ''");
    }

    /**
     * Get session page text when user is (dis)connected.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionInfo(ArrayObject $attr): string
    {
        return self::filter($attr, '__((string) ' . My::class . "::settings()->get(App::auth()->userID() == '' ? 'disconnected' : 'connected'))");
    }

    /**
     * Frontend session page content.
     *
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     */
    public static function FrontendSessionContent(ArrayObject $attr): string
    {
        return '<?php ' . self::class . '::parseSessionPage(); ?>';
    }

    /**
     * Parse frontend session page content.
     */
    public static function parseSessionPage(): void
    {
        if (!App::frontend()->context()->frontend_session instanceof FrontendSession) {
            return;
        }

        $connected = App::auth()->check(My::id(), App::blog()->id());
        $profil    = new FrontendSessionProfil(My::id());

        // password recovery change form
        if (App::frontend()->context()->frontend_session->state === My::STATE_CHANGE && My::settings()->getBool('enable_recovery', false)) {
            $action = My::ACTION_CHANGE;
            $profil->addAction($action, __('Password change'), [
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_password'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('new-password')
                        ->label(new Label(__('New password:'), Label::OL_TF)),
                    (new Note())
                        ->class('note')
                        ->text(__('Should be at least 6 characters long.')),
                ], true),
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_vpassword'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('new-password')
                        ->label(new Label(__('Repeat new password:'), Label::OL_TF)),
                ], true),
                $profil->getControlset($action, __('Change'), [
                    (new Hidden([My::id() . $action . '_data'], App::frontend()->context()->frontend_session->data ?? '')),
                ]),
            ]);
        }

        // Sign in form
        if (!$connected) {
            $action = My::ACTION_SIGNIN;
            $profil->addAction($action, __('Sign in'), [
                $profil->getInputfield([
                    (new Input(My::id() . $action . '_login'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('username')
                        ->label(new Label(__('Login:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_password'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('current-password')
                        ->label(new Label(__('Password:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Checkbox(My::id() . $action . '_remember'))
                        ->label(new Label(__('Remember me'), Label::OL_FT)),
                ], false),
                $profil->getControlset($action, __('Sign in')),
            ]);

            # --BEHAVIOR-- FrontendSessionSignin -- FrontendSessionProfil
            App::behavior()->callBehavior('FrontendSessionSignin', $profil);
        }

        // sign up form
        if (!$connected && My::settings()->getBool('enable_registration', false)) {
            $condition_page = is_string($condition_page = My::settings()->get('condition_page')) ? $condition_page : '';

            $action = My::ACTION_SIGNUP;
            $profil->addAction($action, __('Sign up'), [
                $profil->getInputfield([
                    (new Input(My::id() . $action . '_login'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('username')
                        ->label(new Label(__('Username:'), Label::OL_TF)),
                    (new Note())
                        ->class('note')
                        ->text(__('Should be at least 3 characters long with only figures and letters.')),
                ], true),
                $profil->getInputfield([
                    (new Input(My::id() . $action . '_displayname'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->autocomplete('username')
                        ->label(new Label(__('Display name:'), Label::OL_TF)),
                    (new Note())
                        ->class('note')
                        ->text(__('This is the name that will be displayed on blog.')),
                ], true),
                $profil->getInputfield([
                    (new Input(My::id() . $action . '_firstname'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->label(new Label(__('First Name:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Input(My::id() . $action . '_name'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->label(new Label(__('Last Name:'), Label::OL_TF)),
                ], true),
                // Honeypot
                (new Div())
                    ->extra('style="display:none;"')
                    ->items([
                        (new Email('email'))
                            ->value(''),
                    ]),
                $profil->getInputfield([
                    (new Email(My::id() . $action . '_email'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('username')
                        ->label(new Label(__('Email:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Email(My::id() . $action . '_vemail'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('username')
                        ->label(new Label(__('Repeat email:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_password'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('new-password')
                        ->label(new Label(__('Password:'), Label::OL_TF)),
                    (new Note())
                        ->class('note')
                        ->text(__('Should be at least 6 characters long.')),
                ], true),
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_vpassword'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('new-password')
                        ->label(new Label(__('Repeat password:'), Label::OL_TF)),
                ], true),
                $condition_page !== '' ? $profil->getInputfield([
                    (new Checkbox(My::id() . $action . '_condition'))
                        ->label(new Label(
                            sprintf(
                                __('I have read and accept the %s.'),
                                (new Link())
                                    ->class('outgoing')
                                    ->href($condition_page)
                                    ->text(__('Terms and Conditions'))
                                    ->render()
                            ),
                            Label::OL_FT
                        )),
                ], true) : (new None()),
                // Honeypot
                $profil->getInputfield([
                    (new Checkbox('agree', false))
                        ->value('1')
                        ->label(new Label(__('Do not check this box'), Label::OL_FT)),
                ]),
                $profil->getControlset($action, __('Sign up')),
            ]);
        }

        // password recovery form
        if (!$connected && My::settings()->getBool('enable_recovery', false)) {
            $action = My::ACTION_RECOVER;
            $profil->addAction($action, __('Password recovery'), [
                // Honeypot
                (new Div())
                    ->extra('style="display:none;"')
                    ->items([
                        (new Email('email'))
                            ->value(''),
                    ]),
                $profil->getInputfield([
                    (new Input(My::id() . $action . '_login'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('username')
                        ->label(new Label(__('Username:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Email(My::id() . $action . '_email'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('username')
                        ->label(new Label(__('Email:'), Label::OL_TF)),
                ], true),
                $profil->getControlset($action, __('Recover')),
            ]);
        }

        // signout form
        if ($connected) {
            $action  = My::ACTION_SIGNOUT;
            $user_cn = is_string($user_cn = App::auth()->getInfo('user_cn')) ? $user_cn : App::auth()->userID();
            $profil->addAction($action, __('Sign in'), [
                (new Text('p', sprintf(__('You are connected as: %s'), $user_cn))),
                $profil->getControlset($action, __('Logout')),
            ]);
        }

        // Profile change form
        if ($connected && !App::auth()->check(App::auth()::PERMISSION_ADMIN, App::blog()->id())) {
            // admins MUST use backend methods to change profile
            $action  = My::ACTION_UPDPROFIL;
            $pending = ProfilChange::get(App::auth()->userID());
            if (!is_null($pending)) {
                // a request is waiting for validation, no new request
                $profil->addAction($action, __('Profile'), [
                    (new Text('p', __('Your profile change is waiting for validation by an administrator:'))),
                    (new Ul())
                        ->items([
                            (new Li())->text(Html::escapeHTML(__('Display name:') . ' ' . $pending['user_displayname'])),
                            (new Li())->text(Html::escapeHTML(__('First Name:') . ' ' . $pending['user_firstname'])),
                            (new Li())->text(Html::escapeHTML(__('Last Name:') . ' ' . $pending['user_name'])),
                        ]),
                ]);
            } else {
                $user_value = fn (string $field): string => is_string($value = App::auth()->getInfo($field)) ? $value : '';
                $profil->addAction($action, __('Profile'), [
                    $profil->getInputfield([
                        (new Input(My::id() . $action . '_displayname'))
                            ->size(30)
                            ->maxlength(255)
                            ->value(Html::escapeHTML($user_value('user_displayname')))
                            ->autocomplete('nickname')
                            ->label(new Label(__('Display name:'), Label::OL_TF)),
                        (new Note())
                            ->class('note')
                            ->text(__('This is the name that will be displayed on blog.')),
                    ]),
                    $profil->getInputfield([
                        (new Input(My::id() . $action . '_firstname'))
                            ->size(30)
                            ->maxlength(255)
                            ->value(Html::escapeHTML($user_value('user_firstname')))
                            ->required(true)
                            ->autocomplete('given-name')
                            ->label(new Label(__('First Name:'), Label::OL_TF)),
                    ], true),
                    $profil->getInputfield([
                        (new Input(My::id() . $action . '_name'))
                            ->size(30)
                            ->maxlength(255)
                            ->value(Html::escapeHTML($user_value('user_name')))
                            ->required(true)
                            ->autocomplete('family-name')
                            ->label(new Label(__('Last Name:'), Label::OL_TF)),
                    ], true),
                    (My::settings()->getBool('validate_profil') ?? true) ?
                        (new Note())
                            ->class('note')
                            ->text(__('Your profile change will be validated by an administrator before being applied.')) :
                        (new None()),
                    $profil->getControlset($action, __('Save')),
                ]);
            }
        }

        // Password change form
        if ($connected && App::auth()->allowPassChange() && !App::auth()->check(App::auth()::PERMISSION_ADMIN, App::blog()->id())) {
            // admins MUST use backend methods to change password
            $action = My::ACTION_UPDPASS;
            $profil->addAction($action, __('Password change'), [
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_current'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('current-password')
                        ->label(new Label(__('Current password:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_newpass'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('new-password')
                        ->label(new Label(__('New password:'), Label::OL_TF)),
                ], true),
                $profil->getInputfield([
                    (new Password(My::id() . $action . '_vrfpass'))
                        ->size(30)
                        ->maxlength(255)
                        ->value('')
                        ->required(true)
                        ->autocomplete('new-password')
                        ->label(new Label(__('Repeat new password:'), Label::OL_TF)),
                ], true),
                $profil->getControlset($action, __('Save')),
            ]);
        }

        // User pref from
        if ($connected) {
            App::behavior()->callBehavior('FrontendSessionProfil', $profil);
        }

        echo $profil->getActions()->render();
    }
}
