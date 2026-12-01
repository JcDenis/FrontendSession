# FrontendSession

Notes for AI assistants working on the Dotclear plugin FrontendSession.

**Read first** the shared conventions of the author's Dotclear modules:
https://raw.githubusercontent.com/JcDenis/gh2da/master/CONVENTIONS.md
(if a web tool refuses the address, use `curl -s` on it from the shell).
The rules below take precedence for this module.

## Module

Allow session on frontend.

Admin: blog settings, and a manage page (super admin only, menu System) to validate or refuse profile changes made on frontend. Public side: page "My account", widgets.

Required Dotclear and PHP versions: see `_define.php`.

## Structure

* `src/Backend.php`: admin side: menu entry, favorites, behaviors registration.
* `src/CommentOptions.php`: comment options for frontend pages using session.
* `src/Frontend.php`: public side: behaviors, template tags and URL handlers registration.
* `src/FrontendBehaviors.php`: public behaviors.
* `src/FrontendSession.php`: module session helper.
* `src/FrontendSessionProfil.php`: module template connected page helper.
* `src/FrontendTemplate.php`: template tags.
* `src/FrontendUrl.php`: public URL handler.
* `src/Install.php`: install and update, default settings.
* `src/Mail.php`: module mail helper.
* `src/Manage.php`: manage page, pending profile changes (validate, refuse).
* `src/My.php`: module helpers (`My::id()`, settings, permissions).
* `src/ProfilChange.php`: profile change requests (display name, first name, last name), stored in user preference `FrontendSession.profil_change`.
* `src/PluginTelegramBehaviors.php`: behaviors for the plugin Telegram.
* `src/Prepend.php`: loaded on every request: autoload, URL handlers, permission types.
* `src/RecordExtendPost.php`: daRepo module record extension.
* `src/Uninstall.php`: cleaners for the plugin Uninstaller.
* `src/Widgets.php`: widgets definition and rendering.
* `js/`: `backend-blogpref.js`, `backend-dashboard.js`, `frontend-session.js`.
* `default-templates/`: public templates.
* Widgets: `FrontendSession`.
* Behaviors given: `FrontendSessionSignin` (sign in page, to add other ways to sign in), `FrontendSessionAfterProfilChange` (user ID, after a profile change request), and others called with `callBehavior('FrontendSession…`.
* Behaviors used: `initWidgets`, `adminDashboardHeaders` (pending registrations and profile changes counters, REST `FrontendSessionPendingCount`), `adminBlogPreferencesFormV2`, `adminBeforeBlogSettingsUpdate`, `adminBlogPreferencesHeaders`, `adminPopupPosts`, `adminPostEditorTags`, `adminSimpleMenuAddType`, `adminSimpleMenuBeforeEditV2`, `adminUsersActions`, `adminBeforeUserUpdate`, `adminBeforeUserEnable`, `urlHandlerBeforeGetData`, `urlHandlerServeDocumentHeaders`, `coreBlogGetPosts`, `publicBeforeCommentCreate`, `publicHeadContent`, `publicEntryAfterContent`, `publicCommentAfterContent`, `publicCommentFormBeforeContent`.

## Pitfalls

* Other modules rely on its public sessions (AboutTheAuthor2, Discussion, FrontendWebauthn, Oauth2Connect, ReadingTracking, RestrictedReading): a change of its API or behaviors must keep them working.

* Cache: a page served to a signed in user is personal. `urlHandlerBeforeGetData` disables Dotclear HTTP cache (304 from blog update date, etag) and `urlHandlerServeDocumentHeaders` sends `Cache-Control: private, no-store`, otherwise a shared cache serves the first name of one user to every visitor. The plugin staticCache ignores both and must skip signed in users itself.

* Session identifier: never use `session_regenerate_id()`. Before Dotclear 2.41 the session handler does not create identifiers and maps any identifier that is not 40 hexadecimal characters to one shared row: all signed in users shared one session (0.47). Use `FrontendSession::renew()`.

* Profile changes: blog setting `validate_profil` (true when missing). Users are shared by all blogs, so only a super admin validates (`My::checkCustomContext()`). One pending request per user; admins edit their profile from backend only.

## Testing

* Check the widgets (admin and public), in English and French.
* CI browses the common admin and public pages; extra pages can be listed in `.github/dotclear-test.txt`.
