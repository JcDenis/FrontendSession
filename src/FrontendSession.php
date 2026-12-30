<?php

declare(strict_types=1);

namespace Dotclear\Plugin\FrontendSession;

use Dotclear\App;
use Dotclear\Helper\Network\Http;

/**
 * @brief       FrontendSession module session helper.
 * @ingroup     FrontendSession
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class FrontendSession
{
    /**
     * Pending password change lifetime, in seconds.
     *
     * @var     int     CHANGE_TTL
     */
    public const CHANGE_TTL = 600;

    /**
     * Errors stack.
     *
     * @var     array<int, string>  $errors
     */
    private array $errors = [];

    public string $state = My::STATE_DISCONNECTED;

    public string $data = '';

    public string $success = '';

    public function __construct(
    ) {
        App::session()->start();

        // Dotclear stores all sessions with an invalid identifier in one shared row: never use one
        if (!$this->isValidId()) {
            $this->renew(false);
        }

        $session_user_id = is_string($session_user_id = App::session()->get(My::id() . '_user_id')) ? $session_user_id : '';

        if ($session_user_id !== '') {
            // Check here for user and IP address
            $this->check($session_user_id);

            if ($this->uid() !== App::session()->get(My::id() . '_browser_uid')) {
                App::session()->destroy();
                $this->setCookie();
                $this->redirect(App::blog()->url());
            }
        }

        // Check blog to use and log out if no result
        $my_blog_id = is_string($my_blog_id = App::session()->get(My::id() . '_blog_id')) ? $my_blog_id : '';
        if ($my_blog_id === '') {
            App::session()->set(My::id() . '_blog_id', App::blog()->id());
        } elseif ($my_blog_id !== App::blog()->id()) {
            App::session()->unset(My::id() . '_blog_id');
        }

        // Check user right on blog
        $my_user_id = is_string($my_user_id = App::session()->get(My::id() . '_user_id')) ? $my_user_id : '';
        $my_blog_id = is_string($my_blog_id = App::session()->get(My::id() . '_blog_id')) ? $my_blog_id : '';
        if ($my_user_id !== ''
            && ($my_blog_id === '' || !App::auth()->check(My::id(), App::blog()->id()))
        ) {
            // Kill public session
            $this->kill();
            // Should use redirection to logout user
            $this->redirect(App::blog()->url());
        }

        // Check COOKIE
        $cookie = isset($_COOKIE[My::id()]) && is_string($cookie = $_COOKIE[My::id()]) ? $cookie : '';
        if ($session_user_id === '' && strlen($cookie) === 104) {
            // If we have a cookie, go through auth process with user_key
            $user_id = substr($cookie, 40);
            $user_id = @unpack('a32', @pack('H*', $user_id));
            if (is_array($user_id) && isset($user_id[1]) && is_string($user_id[1])) {
                $user_id  = trim($user_id[1]);
                $user_key = substr($_COOKIE[My::id()], 0, 40);
            } else {
                $user_id  = null;
                $user_key = null;
            }

            $redir = isset($_REQUEST[My::id() . 'redir']) && is_string($redir = $_REQUEST[My::id() . 'redir']) ? $redir : null;

            $this->check($user_id, null, $user_key, $redir, true);
        }
    }

    /**
     * Check if current session identifier is a Dotclear one.
     *
     * Dotclear session handler only accepts identifiers of 40 hexadecimal characters,
     * it uses an empty identifier for any other one (shared by all such sessions).
     */
    private function isValidId(): bool
    {
        return session_status() !== PHP_SESSION_ACTIVE || (bool) preg_match('/^[0-9a-f]{40}$/i', (string) session_id());
    }

    /**
     * Change session identifier.
     *
     * session_regenerate_id() can not be used: before Dotclear 2.41 the session handler
     * does not create identifiers, PHP ones are refused and all go in one shared session.
     *
     * @param   bool    $keep   Keep session data
     */
    private function renew(bool $keep = true): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $data = $keep ? $_SESSION : [];
        session_destroy();
        session_id(bin2hex(random_bytes(20)));
        session_start();
        $_SESSION = $data;
    }

    /**
     * Set cookie.
     *
     * This takes default cookie parameters and complete them.
     *
     * @param   int     $expires    The expires delay
     * @param   string  $value      The cookie content
     */
    private function setCookie(int $expires = -600, string $value = ''): void
    {
        $p    = App::session()->getCookieParameters(false, $expires);
        $p[0] = My::id();
        $p[1] = $value;

        setcookie(...$p);
    }

    /**
     * Get browser UID.
     */
    private function uid(string $user_id = ''): string
    {
        return $user_id === '' ? Http::browserUID(App::config()->masterKey()) :
            Http::browserUID(
                App::config()->masterKey() .
                $user_id .
                App::auth()->cryptLegacy($user_id)
            ) . bin2hex(pack('a32', $user_id));
    }

    /**
     * Remove cookie.
     */
    private function reset(): void
    {
        if (isset($_COOKIE[My::id()])) {
            unset($_COOKIE[My::id()]);
            $this->setCookie();
        }
    }

    /**
     * Redirection and cache cleaning on user state change.
     *
     * Using session on frontend reduce to zero cache system.
     */
    public function redirect(string ...$args): void
    {
        App::blog()->triggerBlog(); // force no cache
        Http::redirect($args === [] ? Http::getSelfURI() : implode('/', $args));
    }

    /**
     * Kill public session.
     */
    public function kill(): void
    {
        // Kill session
        App::session()->destroy();

        // Unset cookie if necessary
        $this->reset();
    }

    /**
     * Set a pending password change.
     *
     * User has proven its identity but must change its password before signing in.
     * The pending change is bound to the session and expires.
     *
     * @param   string  $user_id    The user ID
     * @param   bool    $remember   Remember user on sign in
     */
    public function setChange(string $user_id, bool $remember): void
    {
        App::session()->set(My::id() . '_change', [
            'user'     => $user_id,
            'remember' => $remember,
            'time'     => time(),
        ]);
    }

    /**
     * Get the pending password change.
     *
     * @return  null|array{user: string, remember: bool}   The pending change, null if none or expired
     */
    public function getChange(): ?array
    {
        $data = App::session()->get(My::id() . '_change');
        if (!is_array($data)
            || !isset($data['user'], $data['time'])
            || !is_string($data['user'])
            || $data['user'] === ''
            || !is_int($data['time'])
            || $data['time'] + self::CHANGE_TTL < time()
        ) {
            $this->delChange();

            return null;
        }

        return [
            'user'     => $data['user'],
            'remember' => !empty($data['remember']),
        ];
    }

    /**
     * Remove the pending password change.
     */
    public function delChange(): void
    {
        App::session()->unset(My::id() . '_change');
    }

    /**
     * Decode password change data.
     *
     * @deprecated  since 0.47, password change data is kept in session, see getChange()
     *
     * @return  array<string, string|bool>
     */
    public function decode(string $data): array
    {
        $data    = explode('/', $data);
        $user    = base64_decode($data[0] ?: '', true);
        $cookie  = $data[1] ?? '';
        $user_id = '';

        if ($user !== false && strlen($cookie) === 104) {
            $user_id = @unpack('a32', @pack('H*', substr($cookie, 40)));
            if (is_array($user_id)) {
                $user_id = App::auth()->checkUser(trim($user), null, substr($cookie, 0, 40)) ? trim($user) : '';
            } else {
                $user_id = trim((string) $user_id);
            }
        }

        return [
            'user_id'  => $user_id,
            'remember' => ($data[2] ?? 0) === '1',
        ];
    }

    /**
     * Encode password change data.
     *
     * @deprecated  since 0.47, password change data is kept in session, see setChange()
     *
     * @param   array<int, string|bool>     $data
     */
    public function encode(array $data, bool $encode = false): string
    {
        if (count($data) === 2 && $encode) {
            $data = [
                base64_encode((string) $data[0]),
                $this->uid((string) $data[0]),
                (string) !empty($data[2]),
            ];
        }

        return implode('/', $data);
    }

    /**
     * Check if user has rights.
     */
    public function check(?string $user_id, #[\SensitiveParameter] ?string $user_pwd = null, #[\SensitiveParameter] ?string $user_key = null, ?string $redir = null, bool $remember = false): bool
    {
        if ($user_id === null || is_string($user_pwd) && $user_pwd === '' || is_string($user_key) && $user_key === '') {
            return false;
        }

        if (App::auth()->checkUser($user_id, $user_pwd, $user_key, false)
         && App::auth()->check(My::id(), App::blog()->id())
        ) {
            // check if user is pending activation
            $user_status = is_numeric($user_status = App::auth()->getInfo('user_status')) ? (int) $user_status : 0;
            if ($user_status === My::USER_PENDING) {
                $this->reset();
                $this->redirect(App::blog()->url() . App::url()->getURLFor(My::id()), My::ACTION_SIGNIN, My::STATE_PENDING);
                // check if user is not enabled
            } elseif (App::status()->user()->isRestricted($user_status)) {
                $this->reset();
                $this->redirect(App::blog()->url() . App::url()->getURLFor(My::id()), My::ACTION_SIGNIN, My::STATE_DISABLED);
                // check if user must change password
            } elseif (App::auth()->mustChangePassword()) {
                $this->reset();
                // Keep pending password change in session, nothing secret goes in URL
                $this->setChange($user_id, $remember);
                $this->redirect(App::blog()->url() . App::url()->getURLFor(My::id()), My::ACTION_CHANGE);
            } else {
                // Change session ID on sign in (not on each request check), to prevent session fixation
                if (session_status() === PHP_SESSION_ACTIVE && App::session()->get(My::id() . '_user_id') !== $user_id) {
                    $this->renew();
                }

                App::session()->set(My::id() . '_user_id', $user_id);
                App::session()->set(My::id() . '_browser_uid', $this->uid());
                App::session()->set(My::id() . '_blog_id', App::blog()->id());

                if ($remember) {
                    $cookie = isset($_COOKIE[My::id()]) && is_string($cookie = $_COOKIE[My::id()]) ? $cookie : '';
                    $this->setCookie(
                        strtotime('+15 days'),
                        $user_key === null ? $this->uid($user_id) : $cookie,
                    );
                }

                App::blog()->triggerBlog();

                return true;
            }
        } else {
            $this->reset();
        }

        return false;
    }

    /**
     * Get errors messages.
     *
     * @return   array<int, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if there are errors.
     */
    public function hasError(): bool
    {
        return $this->errors !== [];
    }

    /**
     * Add an error message.
     *
     * @param   string  $error  The error message
     */
    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }
}
