<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use Dotclear\App;
use Dotclear\Helper\Date;
use Dotclear\Helper\Html\Form\Caption;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Table;
use Dotclear\Helper\Html\Form\Tbody;
use Dotclear\Helper\Html\Form\Td;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Form\Th;
use Dotclear\Helper\Html\Form\Thead;
use Dotclear\Helper\Html\Form\Tr;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Process\TraitProcess;
use Throwable;

/**
 * @brief       FrontendSession module manage page: pending profile changes.
 * @ingroup     FrontendSession
 *
 * Only super admin can validate or refuse profile changes, as users are shared by all blogs.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class Manage
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::MANAGE));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
        $users  = isset($_POST['users'])  && is_array($_POST['users']) ? array_filter($_POST['users'], is_string(...)) : [];

        if (!in_array($action, ['accept', 'refuse'], true)) {
            return true;
        }

        if ($users === []) {
            App::error()->add(__('No user selected.'));

            return true;
        }

        $done = 0;
        foreach ($users as $user_id) {
            try {
                $user = App::users()->getUser($user_id);
                if ($user->isEmpty() || is_null(ProfilChange::get($user_id))) {
                    continue;
                }

                if ($action === 'accept') {
                    ProfilChange::accept($user_id);
                } else {
                    ProfilChange::drop($user_id);
                }

                if ($user->strField('user_email') !== '') {
                    try {
                        Mail::sendProfilDecisionMail($user->strField('user_email'), $action === 'accept');
                    } catch (Throwable) {
                        // decision is done, mail is only a notification
                    }
                }

                ++$done;
            } catch (Throwable $e) {
                App::error()->add($e->getMessage());
            }
        }

        if (!App::error()->flag()) {
            App::backend()->notices()->addSuccessNotice(
                $action === 'accept' ?
                sprintf(__('One profile change has been validated.', '%d profile changes have been validated.', $done), $done) :
                sprintf(__('One profile change has been refused.', '%d profile changes have been refused.', $done), $done)
            );
            My::redirect();
        }

        return true;
    }

    public static function render(): void
    {
        if (!self::status()) {
            return;
        }

        App::backend()->page()->openModule(My::name());

        echo App::backend()->page()->breadcrumb([
            __('System')          => '',
            My::name()            => '',
            __('Profile changes') => '',
        ]) .
        App::backend()->notices()->getNotices();

        $users = ProfilChange::users();

        if ($users === []) {
            echo (new Text('p', __('No pending profile change.')))->render();
        } else {
            $user_tz = is_string($user_tz = App::auth()->getInfo('user_tz')) ? $user_tz : 'UTC';

            $rows = [];
            foreach ($users as $user_id) {
                $user   = App::users()->getUser($user_id);
                $change = ProfilChange::get($user_id);
                if ($user->isEmpty() || is_null($change)) {
                    continue;
                }

                $rows[] = (new Tr())
                    ->class('line')
                    ->items([
                        (new Td())
                            ->class('nowrap')
                            ->items([
                                (new Checkbox(['users[]', 'user_' . $user_id]))
                                    ->value($user_id),
                            ]),
                        (new Td())
                            ->class('nowrap')
                            ->items([
                                (new Link())
                                    ->href(App::backend()->url()->get('admin.user', ['id' => $user_id]))
                                    ->text(Html::escapeHTML($user_id)),
                            ]),
                        (new Td())
                            ->class('nowrap')
                            ->text(
                                self::show($user->strField('user_displayname'), $user->strField('user_displayname')) . ' / ' .
                                Html::escapeHTML($user->strField('user_firstname') . ' ' . $user->strField('user_name'))
                            ),
                        (new Td())
                            ->class('maximal')
                            ->text(
                                self::show($user->strField('user_displayname'), $change['user_displayname']) . ' / ' .
                                self::show($user->strField('user_firstname'), $change['user_firstname']) . ' ' .
                                self::show($user->strField('user_name'), $change['user_name'])
                            ),
                        (new Td())
                            ->class('nowrap')
                            ->text(Html::escapeHTML($change['date'] === '' ? '' : Date::str(__('%Y-%m-%d %H:%M'), (int) strtotime($change['date']) + Date::getTimeOffset($user_tz)))),
                    ]);
            }

            echo (new Form('profil_changes_form'))
                ->method('post')
                ->action(My::manageUrl())
                ->fields([
                    (new Div())
                        ->class('table-outer')
                        ->items([
                            (new Table())
                                ->class('maximal')
                                ->caption(new Caption(sprintf(__('One pending profile change', '%d pending profile changes', count($rows)), count($rows))))
                                ->thead((new Thead())->rows([
                                    (new Tr())->cols([
                                        (new Th())->text(''),
                                        (new Th())->scope('col')->text(__('Username')),
                                        (new Th())->scope('col')->text(__('Current profile')),
                                        (new Th())->scope('col')->text(__('Requested profile')),
                                        (new Th())->scope('col')->text(__('Date')),
                                    ]),
                                ]))
                                ->tbody((new Tbody())->rows($rows)),
                        ]),
                    (new Para())
                        ->class(['col', 'checkboxes-helpers']),
                    (new Para())
                        ->class(['col', 'right', 'form-buttons'])
                        ->items([
                            (new Select('action'))
                                ->items([
                                    __('Validate profile change') => 'accept',
                                    __('Refuse profile change')   => 'refuse',
                                ])
                                ->label(new Label(__('Selected profile changes action:'), Label::IL_TF)),
                            (new Submit('do-action', __('ok'))),
                            ... My::hiddenFields(),
                        ]),
                ])
                ->render();
        }

        App::backend()->page()->helpBlock(My::id());

        App::backend()->page()->closeModule();
    }

    /**
     * Get escaped requested value, in bold if changed.
     */
    private static function show(string $old, string $new): string
    {
        $res = Html::escapeHTML($new === '' ? '-' : $new);

        return $old === $new ? $res : '<strong>' . $res . '</strong>';
    }
}
