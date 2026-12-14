FrontendSession 0.50 - 2026.12.14
===========================================================
* Fix validation errors : remove trailing / on void element

FrontendSession 0.49 - 2026.12.02
===========================================================
* [security] Signed in users shared one session with Dotclear 2.40 (session ID renewal)

FrontendSession 0.48 - 2026.12.01
===========================================================
* [fix] Never cache pages served to a signed in user

FrontendSession 0.47 - 2026.11.29
===========================================================
* Code review (PHPStan)
* [refactor] Apply Rector suggestions
* [security] Keep pending password change in session instead of URL
* [fix] Forced password change failed for non admin users

FrontendSession 0.46 - 2026.11.29
===========================================================
* [new] Edit display name, first name and last name from public page "My account", with optional super admin validation (#8)
* [docs] Profile form and profile changes validation in user guide

FrontendSession 0.45.2 - 2026.11.15
===========================================================
* [lang] Do not override core translations

FrontendSession 0.45.1 - 2026.11.15
===========================================================
* [lang] French translations missing, an empty one hid the core "Save" translation in admin

FrontendSession 0.45 - 2026.11.15
===========================================================
* [fix] Recovery mail success message, notice when comments are limited, connected texts translated, password length message, typos
* [docs] Add a user guide in French, with screenshots
* [new] Behavior FrontendSessionSignin on sign in page, fix "Remember me"

FrontendSession 0.44 - 2026.11.11
===========================================================
* Use user preferences for post format and typed cursor methods (Dotclear 2.40)
* Do not ask for status icon URL when backend URLs do not exist

FrontendSession 0.43 - 2026.11.09
===========================================================
* PHP code review
* Cope with RTL
* PHPStan strict rules: uselessCast
* PHPStan strict rules: disallowedLooseComparison
* App::auth()->userID() returns string since 2023 (return type fixed in AuthInterface on 10/31/2026)
* PHPStan strict rules: booleansInConditions, DC 2.40+
* Cope with adminSimpleMenuBeforeEditV2 rather than deprecated adminSimpleMenuBeforeEdit
* Use Dotclear 2.40 typed cursor and widget methods

FrontendSession 0.42 - 2026.08.12
==========================================================
* Bump Dotclear from 2.36 to 2.39

FrontendSession 0.41 - 2026.05.16
==========================================================
* Fix recovery process

FrontendSession 0.40 - 2026.04.23
==========================================================
* Code review

FrontendSession 0.38 - 2026.02.04
==========================================================
* Remove paswword from signup confirmation mail

FrontendSession 0.37 - 2026.01.02
==========================================================
* Add blog setting for users post format
* Vairous fixes

FrontendSession 0.36 - 2025.12.25
==========================================================
* Add user displayname to user registration
* Various fixes

FrontendSession 0.35 - 2025.09.09
==========================================================
* Use TraitProcess

FrontendSession 0.34 - 2025.08.13
==========================================================
* Bump Dotclear from 2.34 to 2.36
* Use new Session handler
* Use better widget behavior
* Add stack for errors

FrontendSession 0.33 - 2025.06.26
==========================================================
* Standardize backend blocs

FrontendSession 0.32 - 2025.06.18
==========================================================
* Various fixes

FrontendSession 0.31 - 2025.06.14
==========================================================
* Add behaviors for comment action on frontend for third party plugins

FrontendSession 0.30 - 2025.06.12
==========================================================
* Add behaviors for post action on frontend for third party plugins

FrontendSession 0.29 - 2025.06.09
==========================================================
* Add textarea CSS for third party plugins on session form
* Remove "profil" part from session form (use plugin AboutTheAuthor2 instead)

FrontendSession 0.28 - 2025.06.02
==========================================================
* Add widget option to select what to show
* Remove behavior FrontendSessionPage
* Add behavior FrontendSessionProfil

FrontendSession 0.27 - 2025.05.31
==========================================================
* Add pending registration count on dashboard icon

FrontendSession 0.26 - 2025.05.31
==========================================================
* Fix translation
* Fix widget option
* Fix frontend style

FrontendSession 0.25 - 2025.05.28
==========================================================
* Remove "button" class from templates
* Code doc

FrontendSession 0.24 - 2025.05.11
==========================================================
* Various fixes

FrontendSession 0.23 - 2025.05.09
==========================================================
* Manage comments activation and moderation for third party plugins

FrontendSession 0.22 - 2025.05.09
==========================================================
* Fix pending registration login
* Fix settings type
* Fix fr translation

FrontendSession 0.21 - 2025.05.05
==========================================================
* Require Dotclear 2.34
* Require PHP 8.3
* Add honeypot on forms

FrontendSession 0.20 - 2025.05.04
==========================================================
* Require Dotclear 2.34
* Require PHP 8.3
* Add behavior for third party session page action
* Add link to session page on widget

FrontendSession 0.19 - 2025.05.02
==========================================================
* Require Dotclear 2.34
* Require PHP 8.3
* Add option for a link to Terms and Conditions

FrontendSession 0.18 - 2025.04.27
==========================================================
* Require Dotclear 2.34
* Require PHP 8.3
* Add option to limit new comment to registered user only
* Fix user registration

FrontendSession 0.17 - 2025.04.25
==========================================================
* Require Dotclear 2.34
* Require PHP 8.3
* Add option to disable plugin CSS
* Add frontend session widget behavior
* All forms are now out of templates

FrontendSession 0.16 - 2025.04.23
==========================================================
* Require Dotclear 2.33
* Require PHP 8.3
* Add frontend session page behavior

FrontendSession 0.15 - 2025.04.14
==========================================================
* Require Dotclear 2.33
* Require PHP 8.3
* Add widget links to registration and password recovery
* Use less strict dotty template set

FrontendSession 0.14 - 2025.03.01
==========================================================
* Require Dotclear 2.33
* Require PHP 8.3
* Use plugin TelegramNotifier

FrontendSession 0.13 - 2025.03.01
==========================================================
* Require Dotclear 2.33
* Require PHP 8.3
* Code review
* Fix some URLs

FrontendSession 0.12 - 2025.02.15
==========================================================
* Require Dotclear 2.33
* Require PHP 8.3
* Use Helper\Form for widget
* Review password recovery process
* Rename class

FrontendSession 0.11 - 2025.02.14
==========================================================
* Require Dotclear 2.33
* Require PHP 8.3
* Separate Frontend sessions form Backend ones

FrontendSession 0.10 - 2025.02.09
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Fix activation mail

FrontendSession 0.9 - 2025.01.25
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Various fixes

FrontendSession 0.8 - 2025.01.20
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Add password recovery

FrontendSession 0.7 - 2025.01.19
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Add text editor to blog preference forms

FrontendSession 0.6 - 2025.01.18
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Add email notification

FrontendSession 0.5 - 2025.01.18
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Use real session
* Add translation (fr)

FrontendSession 0.3 - 2025.01.11
==========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Add pending user status

FrontendSession 0.2 - 2024.12.31
===========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* Fix widget options

FrontendSession 0.1 - 2024.12.30
===========================================================
* Require Dotclear 2.33-dev
* Require PHP 8.3
* First lines of code