<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use Dotclear\App;
use Dotclear\Exception\PreconditionException;
use Dotclear\Helper\File\Path;
use Dotclear\Helper\Network\Http;
use Dotclear\Helper\Text;
use Throwable;

/**
 * @brief       FrontendSession module URL handler.
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class FrontendUrl
{
    /**
     * Session login endpoint.
     *
     * User sign in, sign up, sign out.
     */
    public static function sessionAction(?string $args): void
    {
        // Honeypot
        if (!empty($_POST['email']) || !empty($_POST['agree'])) {
            Http::head(412, 'Precondition Failed');
            header('Content-Type: text/plain');
            echo 'So Long, and Thanks For All the Fish';
            // Exits immediately the application to preserve the server.
            exit;
        }

        if (!My::settings()->getBool('active', false)
            || !App::frontend()->context()->frontend_session instanceof FrontendSession
        ) {
            App::url()::p404();
        }

        // Post data helpers
        $_Bool = fn (string $name): bool => !empty($_POST[$name]);
        $_Str  = fn (string $name, string $default = ''): string => isset($_POST[$name]) && is_string($val = $_POST[$name]) ? $val : $default;

        // Parse request
        $args = explode('/', (string) $args);

        // 1st get POST data
        $action = $_Str(My::id() . 'action');
        $state  = $_Str(My::id() . 'state');

        // 2nd fallback to given arguments
        if ($action === '') {
            $action = $args[1] ?? '';
        }

        if ($state === '') {
            $state = $args[2] ?? '';
        }

        $redir = isset($_REQUEST[My::id() . 'redir']) && is_string($redir = $_REQUEST[My::id() . 'redir']) ? $redir : '';

        // Set user state
        $user_id = App::auth()->userID();

        App::frontend()->context()->frontend_session->state = $user_id === '' ? My::STATE_DISCONNECTED : My::STATE_CONNECTED;

        // Do action
        switch ($action) {
            case My::ACTION_SIGNOUT:
                App::frontend()->context()->frontend_session->kill();
                App::frontend()->context()->frontend_session->redirect(App::blog()->url());

                break;

            case My::ACTION_SIGNIN:
                if (in_array($state, [My::STATE_PENDING, My::STATE_DISABLED], true)) {
                    App::frontend()->context()->frontend_session->addError(
                        $state === My::STATE_DISABLED ?
                        __('This account is disabled.') : __('Your account is not yet activated. An administrator will review your account and validate it soon.')
                    );

                    break;
                }

                self::checkForm();
                $signin_login    = $_Str(My::id() . $action . '_login');
                $signin_password = $_Str(My::id() . $action . '_password');
                $signin_remember = $_Bool(My::id() . $action . '_remember');

                if (!App::frontend()->context()->frontend_session->check(
                    $signin_login,
                    $signin_password,
                    null,
                    $redir,
                    $signin_remember
                )) {
                    App::frontend()->context()->frontend_session->addError(__('Wrong username or password.'));
                } else {
                    App::frontend()->context()->frontend_session->redirect($redir);
                }

                break;

            case My::ACTION_SIGNUP:
                self::checkForm();
                $signup_login       = $_Str(My::id() . $action . '_login');
                $signup_displayname = $_Str(My::id() . $action . '_displayname');
                $signup_firstname   = $_Str(My::id() . $action . '_firstname');
                $signup_name        = $_Str(My::id() . $action . '_name');
                $signup_email       = $_Str(My::id() . $action . '_email');
                $signup_vemail      = $_Str(My::id() . $action . '_vemail');
                $signup_password    = $_Str(My::id() . $action . '_password');
                $signup_vpassword   = $_Str(My::id() . $action . '_vpassword');
                $signup_condition   = $_Bool(My::id() . $action . '_condition');

                if ($signup_login !== '') {
                    if (!(bool) preg_match('/^[A-Za-z0-9._-]{3,}$/', $signup_login)) {
                        App::frontend()->context()->frontend_session->addError(__('This username is not valid.'));
                    } elseif (App::users()->userExists($signup_login)) {
                        App::frontend()->context()->frontend_session->addError(__('This username is not available.'));
                    }

                    if (trim($signup_displayname) !== '' && !(bool) preg_match('/^[A-Za-z0-9._-]{3,}$/', $signup_displayname)) {
                        App::frontend()->context()->frontend_session->addError(__('This display name is not valid.'));
                    }

                    if ($signup_email !== $signup_vemail) {
                        App::frontend()->context()->frontend_session->addError(__('Emails mismatch.'));
                    } elseif (!Text::isEmail($signup_email)) {
                        App::frontend()->context()->frontend_session->addError(__('Email is not valid.'));
                    }

                    if ($signup_password !== $signup_vpassword) {
                        App::frontend()->context()->frontend_session->addError(__('Passwords mismatch.'));
                    } elseif (strlen($signup_password) < 6) {
                        App::frontend()->context()->frontend_session->addError(__('Password must be at least 6 characters long.'));
                    }

                    $exists = App::users()->getUser($signup_login);
                    if (!$exists->isEmpty()) {
                        App::frontend()->context()->frontend_session->addError(__('Username already exists.'));
                    }

                    if (My::settings()->getStr('condition_page') !== '' && !$signup_condition) {
                        App::frontend()->context()->frontend_session->addError(sprintf(__('You must be agree with "%s".'), __('Terms and Conditions')));
                    }

                    if (!App::frontend()->context()->frontend_session->hasError()) {
                        $system_lang = App::blog()->settings()->get('system')->getStr('lang', false) ?: 'en';

                        try {
                            $cur                   = App::auth()->openUserCursor();
                            $cur->setStrField('user_id', $signup_login);
                            $cur->setStrField('user_displayname', $signup_displayname);
                            $cur->setStrField('user_name', $signup_name);
                            $cur->setStrField('user_firstname', $signup_firstname);
                            $cur->setStrField('user_email', $signup_email);
                            $cur->setStrField('user_pwd', $signup_password);
                            $cur->setIntField('user_status', My::USER_PENDING);
                            $cur->setStrField('user_lang', $system_lang);

                            // Post format defined in settings
                            $post_format = App::blog()->settings()->get(My::id())->getStr('post_format', false);

                            if ($signup_login !== App::auth()->sudo(App::users()->addUser(...), $cur)) {
                                App::frontend()->context()->frontend_session->addError(__('Something went wrong while trying to register user.'));
                            } else {
                                // Set post format in user preferences (as Dotclear does since 2.40)
                                if ($post_format !== '') {
                                    App::userPreferences()->createFromUser($signup_login, 'interface')->get('interface')->put(
                                        'post_format',
                                        $post_format,
                                        App::userWorkspace()::WS_STRING,
                                        'Post default format'
                                    );
                                }

                                $perms           = App::users()->getUserPermissions($signup_login);
                                $perms           = $perms[App::blog()->id()]['p'] ?? [];
                                $perms[My::id()] = true;
                                App::auth()->sudo(App::users()->setUserBlogPermissions(...), $signup_login, App::blog()->id(), $perms);

                                # --BEHAVIOR-- FrontendSessionAfterSignup -- Cursor
                                App::behavior()->callBehavior('FrontendSessionAfterSignup', $cur);

                                // send confirmation email
                                Mail::sendRegistrationMail($signup_login, $signup_password, $signup_email);

                                App::frontend()->context()->frontend_session->success = __('Thank you for your registration. An administrator will validate your request soon.');
                            }
                        } catch (Throwable) {
                            App::frontend()->context()->frontend_session->addError(__('Something went wrong while trying to register user.'));
                        }
                    }
                }

                break;

            case My::ACTION_RECOVER:
                self::checkForm();
                $recover_login = $_Str(My::id() . $action . '_login');
                $recover_email = $_Str(My::id() . $action . '_email');

                if (My::settings()->getBool('enable_recovery', false)) {
                    // change password from recovery email
                    if ($state !== '') {
                        try {
                            $res = App::auth()->recoverUserPassword($state);
                            Mail::sendPasswordMail($res['user_id'], $res['new_pass'], $res['user_email']);
                            App::frontend()->context()->frontend_session->success = __('Your new password is in your mailbox.');
                        } catch (Throwable) {
                            App::frontend()->context()->frontend_session->addError(__('Unknown username or email.'));
                        }

                        // send recovery email
                    } elseif (App::auth()->userID() === '' && $recover_login !== '' && $recover_email !== '') {
                        // check if user is (super)admin
                        $rs = App::users()->getUser($recover_login);
                        if (!$rs->isEmpty() && $rs->admin() !== '') {
                            App::frontend()->context()->frontend_session->addError(__('You are an admin, you must change password from backend.'));
                        } else {
                            try {
                                $recover_key = App::auth()->setRecoverKey($recover_login, $recover_email);
                                Mail::sendRecoveryMail($recover_login, $recover_key, $recover_email);
                                App::frontend()->context()->frontend_session->success = sprintf(__('The e-mail was sent successfully to %s.'), $recover_email);
                            } catch (Throwable) {
                                App::frontend()->context()->frontend_session->addError(__('Unknown username or email.'));
                            }
                        }
                    }
                }

                break;

            case My::ACTION_CHANGE:
                self::checkForm();
                $change_password  = $_Str(My::id() . $action . '_password');
                $change_vpassword = $_Str(My::id() . $action . '_vpassword');

                if (My::settings()->getBool('enable_recovery', false)) {
                    // Pending password change is kept in session (see FrontendSession::check())
                    $change = App::frontend()->context()->frontend_session->getChange();
                    if ($change === null) {
                        App::frontend()->context()->frontend_session->addError(__('Your password change request has expired, please sign in again.'));

                        break;
                    }

                    App::frontend()->context()->frontend_session->state = My::STATE_CHANGE;

                    if ($_POST === []) {
                        // Comming from sign in
                        App::frontend()->context()->frontend_session->addError(__('You must set a new password.'));

                        break;
                    }

                    $rs = App::users()->getUser($change['user']);

                    if ($rs->isEmpty()) {
                        App::frontend()->context()->frontend_session->delChange();
                        App::frontend()->context()->frontend_session->state = My::STATE_DISCONNECTED;
                        App::frontend()->context()->frontend_session->addError(__('Unable to retrieve user informations.'));
                    } elseif ($rs->admin() !== '') {
                        App::frontend()->context()->frontend_session->delChange();
                        App::frontend()->context()->frontend_session->state = My::STATE_DISCONNECTED;
                        App::frontend()->context()->frontend_session->addError(__('You are an admin, you must change password from backend.'));
                    } elseif ($change_password === '' || $change_password !== $change_vpassword) {
                        App::frontend()->context()->frontend_session->addError(__("Passwords don't match"));
                    } elseif (strlen(trim($change_password)) < 6) {
                        App::frontend()->context()->frontend_session->addError(__('Password must be at least 6 characters long.'));
                    } elseif (App::auth()->checkUser($change['user'], $change_password)) {
                        App::frontend()->context()->frontend_session->addError(__("You didn't change your password."));
                    } else {
                        // change user password
                        try {
                            $cur = App::auth()->openUserCursor();
                            $cur->setIntField('user_change_pwd', 0);
                            $cur->setStrField('user_pwd', $change_password);
                            App::auth()->sudo(App::users()->updUser(...), $change['user'], $cur);

                            App::frontend()->context()->frontend_session->delChange();

                            // sign in user
                            App::frontend()->context()->frontend_session->check($change['user'], $change_password, null, null, $change['remember']);
                            App::frontend()->context()->frontend_session->state   = My::STATE_CONNECTED;
                            App::frontend()->context()->frontend_session->success = __('Password successfully updated.');
                        } catch (Throwable $e) {
                            App::frontend()->context()->frontend_session->addError($e->getMessage());
                        }
                    }
                }

                break;

            case My::ACTION_UPDPASS:
                self::checkForm();

                $current = $_Str(My::id() . $action . '_current');
                $newpass = $_Str(My::id() . $action . '_newpass');
                $vrfpass = $_Str(My::id() . $action . '_vrfpass');

                if (!App::auth()->checkPassword($current)) {
                    App::frontend()->context()->frontend_session->addError(__('Password verification failed.'));
                } elseif (strlen(trim($newpass)) < 6) {
                    App::frontend()->context()->frontend_session->addError(__('Password must be at least 6 characters long.'));
                } elseif ($newpass !== $vrfpass) {
                    App::frontend()->context()->frontend_session->addError(__('Passwords mismatch.'));
                } else {
                    try {
                        // change user password
                        $cur = App::auth()->openUserCursor();
                        $cur->setStrField('user_pwd', $newpass);
                        App::auth()->sudo(App::users()->updUser(...), $user_id, $cur);

                        // reload user
                        App::auth()->checkUser($user_id);

                        App::frontend()->context()->frontend_session->success = __('Password successfully updated.');
                    } catch (Throwable $e) {
                        App::frontend()->context()->frontend_session->addError($e->getMessage());
                    }
                }

                break;

            case My::ACTION_UPDPROFIL:
                self::checkForm();

                $profil = [
                    'user_displayname' => trim($_Str(My::id() . $action . '_displayname')),
                    'user_firstname'   => trim($_Str(My::id() . $action . '_firstname')),
                    'user_name'        => trim($_Str(My::id() . $action . '_name')),
                ];

                if ($user_id === '' || App::auth()->check(App::auth()::PERMISSION_ADMIN, App::blog()->id())) {
                    // admins MUST use backend to change their profile
                    App::frontend()->context()->frontend_session->addError(__('You are an admin, you must change your profile from backend.'));
                } elseif (!is_null(ProfilChange::get($user_id))) {
                    // only one pending request at a time
                    App::frontend()->context()->frontend_session->addError(__('Your previous profile change is still waiting for validation.'));
                } elseif ($profil['user_displayname'] !== '' && !(bool) preg_match('/^[A-Za-z0-9._-]{3,}$/', $profil['user_displayname'])) {
                    App::frontend()->context()->frontend_session->addError(__('This display name is not valid.'));
                } elseif ($profil['user_firstname'] === '' || $profil['user_name'] === '') {
                    App::frontend()->context()->frontend_session->addError(__('First name and last name are required.'));
                } elseif ($profil['user_displayname'] === App::auth()->getInfo('user_displayname')
                    && $profil['user_firstname']      === App::auth()->getInfo('user_firstname')
                    && $profil['user_name']           === App::auth()->getInfo('user_name')
                ) {
                    App::frontend()->context()->frontend_session->addError(__('You did not change your profile.'));
                } else {
                    try {
                        if (My::settings()->getBool('validate_profil') ?? true) {
                            // store request for administrator validation
                            ProfilChange::set($user_id, $profil);

                            # --BEHAVIOR-- FrontendSessionAfterProfilChange -- string
                            App::behavior()->callBehavior('FrontendSessionAfterProfilChange', $user_id);

                            try {
                                Mail::sendProfilChangeMail($user_id, $profil);
                            } catch (Throwable) {
                                // request is stored, mail is only a notification
                            }

                            App::frontend()->context()->frontend_session->success = __('Your profile change has been sent. An administrator will validate it soon.');
                        } else {
                            // change user profile
                            App::auth()->sudo(ProfilChange::update(...), $user_id, $profil);

                            // reload user
                            App::auth()->checkUser($user_id);

                            App::frontend()->context()->frontend_session->success = __('Profile successfully updated.');
                        }
                    } catch (Throwable $e) {
                        App::frontend()->context()->frontend_session->addError($e->getMessage());
                    }
                }

                break;

            default:
                if ($action !== '') {
                    self::checkForm();

                    # --BEHAVIOR-- FrontendSessionAction -- string
                    App::behavior()->callBehavior('FrontendSessionAction', $action);
                }

                break;
        }

        # --BEHAVIOR-- FrontendSessionServeTemplate --
        App::behavior()->callBehavior('FrontendSessionServeTemplate');

        // use only dotty tplset
        $theme = App::blog()->settings()->get('system')->getStr('theme', false);
        if ($theme === '') {
            App::url()->p404();
        }

        $tplset = is_string($tplset = App::themes()->moduleInfo($theme, 'tplset')) ? $tplset : '';
        if (!in_array($tplset, ['glaz', 'dotty', 'mustek'], true)) {
            App::url()::p404();
        }

        // errors
        if (App::frontend()->context()->frontend_session->hasError()) {
            App::frontend()->context()->form_error = implode("\n", App::frontend()->context()->frontend_session->getErrors());

            if (My::settings()->getBool('log_form_error', false)) {
                // remove passwords from logs
                $_post = array_combine(
                    array_keys($_POST),
                    array_map(fn ($k, $v): string => str_contains((string) $k, 'pass') ? '****' : (is_string($v) ? $v : ''), array_keys($_POST), array_values($_POST))
                );

                $cur = App::log()->openLogCursor();
                $cur->setStrField('log_table', My::id());
                $cur->setStrField('log_msg', (string) json_encode(['action' => $action, 'post' => $_post, 'error' => App::frontend()->context()->frontend_session->getErrors()]));

                App::log()->addLog($cur);
            }
        }

        $root             = is_string($root = App::plugins()->moduleInfo(My::id(), 'root')) ? $root : '';
        $default_template = Path::real($root) . DIRECTORY_SEPARATOR . App::frontend()::TPL_ROOT . DIRECTORY_SEPARATOR;
        if (is_dir($default_template . $tplset)) {
            App::frontend()->template()->setPath(App::frontend()->template()->getPath(), $default_template . $tplset);
        }

        App::url()::serveDocument(My::id() . '.html');
    }

    /**
     * Check nonce from POST requests.
     */
    public static function checkForm(): void
    {
        if ($_POST === []) {
            return;
        }

        $nonce = isset($_POST[My::id() . 'check']) && is_string($nonce = $_POST[My::id() . 'check']) ? $nonce : '-';
        if (!App::nonce()->checkNonce($nonce)) {
            throw new PreconditionException();
        }
    }
}
