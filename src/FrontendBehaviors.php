<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Frontend\Ctx;
use Dotclear\Database\Cursor;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Hidden;
use Dotclear\Helper\Html\Form\Link;
use Dotclear\Helper\Html\Form\None;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Html;
use Exception;

/**
 * @brief       FrontendSession frontend behaviors.
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class FrontendBehaviors
{
    /**
     * Disable HTTP cache of pages served to a signed in user.
     *
     * Dotclear answers 304 Not Modified from the blog update date only, and shared caches
     * (reverse proxy, server cache) could serve the page of a signed in user to other visitors.
     */
    public static function urlHandlerBeforeGetData(Ctx $ctx): void
    {
        if (App::auth()->userID() !== '') {
            $ctx->http_cache = false;
            $ctx->http_etag  = false;
        }
    }

    /**
     * Forbid any cache to store pages served to a signed in user.
     *
     * @param   ArrayObject<int, string>    $headers    The additional headers
     */
    public static function urlHandlerServeDocumentHeaders(ArrayObject $headers): void
    {
        if (App::auth()->userID() !== '') {
            $headers->append('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
            $headers->append('Pragma: no-cache');
            $headers->append('Expires: 0');
        }
    }

    /**
     * Overload posts record extension.
     */
    public static function coreBlogGetPosts(MetaRecord $rs): void
    {
        // Overload commentsActive()
        $rs->extend(RecordExtendPost::class);
    }

    /**
     * Add a form after post content.
     *
     * Third party plugins dealing with session and form on post must use
     * behaviors FrontendSessionPostForm and FrontendSessionPostAction.
     */
    public static function publicEntryAfterContent(): void
    {
        // Comments limited to registered users: tell visitors why there is no comment form
        if (App::auth()->userID() === ''
            && My::settings()->getBool('limit_comment', false)
            && App::url()->isType('post')
            && App::frontend()->context()->posts instanceof MetaRecord
            && App::frontend()->context()->posts->boolField('post_open_comment')
            && !App::frontend()->context()->posts->commentsActive()
        ) {
            echo (new Para())
                ->class('frontend-session-limit-comment')
                ->items([
                    (new Text('', __('Comments creation are limited to registered users.') . ' ')),
                    (new Link())
                        ->href(App::blog()->url() . App::url()->getURLFor(My::id()))
                        ->text(__('Sign in')),
                ])
                ->render();
        }

        $post_id = 0;
        $url     = '';
        if (App::auth()->check(My::id(), App::blog()->id()) && App::frontend()->context()->posts instanceof MetaRecord) {
            $post_id = App::frontend()->context()->posts->intField('post_id');
            $url     = App::frontend()->context()->posts->getURL();
        }

        if ($post_id !== 0) {
            // if from post form
            $my_post_id = isset($_POST[My::id() . 'post']) && is_numeric($my_post_id = $_POST[My::id() . 'post']) ? (int) $my_post_id : 0;
            if ($my_post_id === $post_id) {
                FrontendUrl::checkForm();

                # --BEHAVIOR-- FrontendSessionPostAction -- MetaRecord
                App::behavior()->callBehavior('FrontendSessionPostAction', App::frontend()->context()->posts);
            }

            /**
             * @var     ArrayObject<int, mixed>    $buttons
             */
            $buttons = new ArrayObject();

            # --BEHAVIOR-- FrontendSessionPostForm -- MetaRecord, ArrayObject<int, Submit>
            App::behavior()->callBehavior('FrontendSessionPostForm', App::frontend()->context()->posts, $buttons);

            // other modules may add anything, keep only buttons
            $buttons = array_values(array_filter(iterator_to_array($buttons), fn (mixed $button): bool => $button instanceof Submit));

            if ($buttons === []) {
                $buttons = [new None()];
            }

            echo (new Div())
                ->class('post-action')
                ->items([
                    (new Form([My::id() . 'post-action', 'pa' . $post_id]))
                        ->method('post')
                        ->action($url . '#p' . $post_id)
                        ->separator(' ')
                        ->items([
                            ... $buttons,
                            (new Hidden([My::id() . 'check'], App::nonce()->getNonce())),
                            (new Hidden([My::id() . 'post'], (string) $post_id)),
                        ]),
                ])
                ->render();
        }
    }

    public static function publicCommentAfterContent(): void
    {
        $post_id    = 0;
        $comment_id = 0;
        $url        = '';
        if (App::auth()->check(My::id(), App::blog()->id())) {
            if (App::frontend()->context()->posts instanceof MetaRecord) {
                $post_id = App::frontend()->context()->posts->intField('post_id');
                $url     = App::frontend()->context()->posts->getURL();
            }

            if (App::frontend()->context()->comments instanceof MetaRecord) {
                $comment_id = App::frontend()->context()->comments->intField('comment_id');
            }
        }

        if ($post_id !== 0 && $comment_id !== 0) {
            // if from comment form
            $my_comment_id = isset($_POST[My::id() . 'comment']) && is_numeric($my_comment_id = $_POST[My::id() . 'comment']) ? (int) $my_comment_id : 0;
            if ($my_comment_id === $comment_id) {
                FrontendUrl::checkForm();

                # --BEHAVIOR-- FrontendSessionPostAction -- MetaRecord
                App::behavior()->callBehavior('FrontendSessionCommentAction', App::frontend()->context()->posts, App::frontend()->context()->comments);
            }

            /**
             * @var     ArrayObject<int, mixed>    $buttons
             */
            $buttons = new ArrayObject();

            # --BEHAVIOR-- FrontendSessionCommentForm -- MetaRecord, MetaRecord, ArrayObject<int, Submit>
            App::behavior()->callBehavior('FrontendSessionCommentForm', App::frontend()->context()->posts, App::frontend()->context()->comments, $buttons);

            // other modules may add anything, keep only buttons
            $buttons = array_values(array_filter(iterator_to_array($buttons), fn (mixed $button): bool => $button instanceof Submit));

            if ($buttons === []) {
                $buttons = [new None()];
            }

            echo (new Div())
                ->class('comment-action')
                ->items([
                    (new Form([My::id() . 'comment-action', 'ca' . $comment_id]))
                        ->method('post')
                        ->action($url . '#c' . $comment_id)
                        ->separator(' ')
                        ->items([
                            ... $buttons,
                            (new Hidden([My::id() . 'check'], App::nonce()->getNonce())),
                            (new Hidden([My::id() . 'post'], (string) $post_id)),
                            (new Hidden([My::id() . 'comment'], (string) $comment_id)),
                        ]),
                ])
                ->render();
        }
    }

    /**
     * Overload comment creation.
     */
    public static function publicBeforeCommentCreate(Cursor $cur): void
    {
        // recheck if post comment is closed, should never happened
        $post_id = $cur->intField('post_id');
        $rs      = $post_id !== 0 ? App::blog()->getPosts(['post_id' => $post_id]) : null;
        if (!$rs instanceof MetaRecord || !$rs->boolField('post_open_comment')) {
            return;
        }

        $option = new CommentOptions($rs, $cur);

        # --BEHAVIOR-- FrontendSessionCommentsActive -- CommentOptions
        App::behavior()->callBehavior('FrontendSessionCommentsActive', $option);

        // check third party plugins
        if (is_bool($option->isModerate())) {
            $cur->setIntField('comment_status', $option->isModerate() ? App::status()->comment()::UNPUBLISHED : App::status()->comment()::PUBLISHED);
        }

        // recheck comment active, should never happened. if no option and limit and user not auth = stop
        if ($option->isActive() === null && My::settings()->getBool('limit_comment', false) && App::auth()->userID() === '') {
            throw new Exception(__('Comments creation are limited to registered users.'));
        }

        // Sorry not sorry, use user info if he is registered
        if (App::auth()->check(My::id(), App::blog()->id())) {
            $cur->setStrField('comment_author', is_string($info = App::auth()->getInfo('user_cn')) ? $info : null);
            $cur->setStrField('comment_email', is_string($info = App::auth()->getInfo('user_email')) ? $info : null);
            $cur->setStrField('comment_site', is_string($info = App::auth()->getInfo('user_url')) ? $info : null);
        }
    }

    /**
     * Overload frontend CSS.
     */
    public static function publicHeadContent(): void
    {
        $theme = App::blog()->settings()->get('system')->getStr('theme', false);
        if ($theme !== '') {
            $tplset = is_string($tplset = App::themes()->moduleInfo($theme, 'tplset')) ? $tplset : '';

            // Load post creation page CSS
            if (!My::settings()->getBool('disable_css', false)) {
                if ($tplset === 'dotty') {
                    echo My::cssLoad('frontend-dotty');
                } elseif ($tplset === 'glaz') {
                    echo My::cssLoad('frontend-glaz');
                }
            }

            // Hide comment form input (via CSS) and provide the user info (via JS).
            // This may not work with all themes.
            if (App::auth()->check(My::id(), App::blog()->id())) {
                $user_cn    = is_string($user_cn = App::auth()->getInfo('user_cn')) ? $user_cn : App::auth()->userID();
                $user_email = is_string($user_email = App::auth()->getInfo('user_email')) ? $user_email : '';
                $user_site  = is_string($user_site = App::auth()->getInfo('user_url')) ? $user_site : '';

                echo
                My::cssLoad('frontend-session') .
                Html::jsJson('frontend_session', [
                    'connected' => true,
                    'name'      => $user_cn,
                    'email'     => $user_email,
                    'site'      => $user_site,
                ]) .
                My::jsLoad('frontend-session');
            }
        }
    }

    /**
     * Overload comment form field values.
     */
    public static function publicCommentFormBeforeContent(): void
    {
        // Comment form auto complete
        if (App::auth()->check(My::id(), App::blog()->id())
            && App::frontend()->context()->exists('comment_preview')
            //&& App::frontend()->context()->comment_preview['content'] == ''
            && is_array(App::frontend()->context()->comment_preview)) {
            $user_cn    = is_string($user_cn = App::auth()->getInfo('user_cn')) ? $user_cn : App::auth()->userID();
            $user_email = is_string($user_email = App::auth()->getInfo('user_email')) ? $user_email : '';
            $user_site  = is_string($user_site = App::auth()->getInfo('user_url')) ? $user_site : '';

            App::frontend()->context()->comment_preview['name'] = $user_cn;
            App::frontend()->context()->comment_preview['mail'] = $user_email;
            App::frontend()->context()->comment_preview['site'] = $user_site;
        }
    }
}
