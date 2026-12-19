<?php

declare(strict_types=1);

namespace CMS;

use RuntimeException;

class Auth
{
    private array $config;
    private Database $db;

    public function __construct(array $config, Database $db)
    {
        $this->config = $config;
        $this->db     = $db;
    }

    // ── Session bootstrap ─────────────────────────────────────────────────────

    /**
     * Start the session using the name and cookie settings from config.
     * Must be called before any output.
     */
    public function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $name     = $this->config['admin']['session_name'] ?? 'cms_session';
        $lifetime = (int) ($this->config['admin']['session_lifetime'] ?? 3600);

        // PHP defaults use_strict_mode to 0, which makes it accept a session ID
        // it never issued. Anyone able to set a cookie for the domain — a taken
        // subdomain, or plain HTTP on one — could then plant an ID and wait for
        // it to be authenticated. The regenerate-on-login calls blunt that, but
        // refusing unknown IDs outright is the actual fix.
        ini_set('session.use_strict_mode', '1');

        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    // ── Authentication ────────────────────────────────────────────────────────

    /**
     * Attempt a login. Returns true on success, false on failure.
     * On failure, records the attempt; on success, regenerates session.
     */
    public function login(string $username, string $password): bool
    {
        $ip = $this->clientIp();

        // Deliberately IP-scoped only. A username-keyed counter used to gate this
        // too, which meant anyone who knew the admin username could lock the
        // account out from every IP at once with a handful of requests. Per-IP
        // lockout plus 2FA is the actual control; failed logins are still
        // recorded in the activity log for audit.
        if ($this->isLockedOut($ip, self::SCOPE_ADMIN)) {
            return false;
        }

        // Both halves always run. Chained with &&, password_verify() ran only
        // once the name was right, and at ~350ms against nothing at all the
        // delay told a stranger they had found the username.
        $userOk = hash_equals((string) ($this->config['admin']['username'] ?? ''), $username);
        $passOk = $this->passwordMatches($password);
        $ok     = $userOk && $passOk;

        $this->recordAttempt($ip, $ok);

        if ($ok) {
            if ($this->isTotpEnabled()) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION['totp_pending']      = true;
                $_SESSION['totp_pending_user'] = $username;
                $_SESSION['totp_pending_at']   = time();
                $_SESSION['credentials']       = $this->credentialFingerprint();
                $_SESSION['csrf_token']        = $this->generateToken();
            } else {
                $this->openSession($username);
            }
        }

        return $ok;
    }

    /** Whether this is the account password. Takes as long when none is set. */
    private function passwordMatches(string $password): bool
    {
        $hash = (string) ($this->config['admin']['password_hash'] ?? '');

        // A real hash of nothing in particular, at the cost the CMS uses.
        $against = $hash !== '' ? $hash : '$2y$12$abcdefghijklmnopqrstuuJ9kq1vJ8oQ3zZp0m1rXv7Yc5Wd2eFgK';

        return password_verify($password, $against) && $hash !== '';
    }

    /**
     * Ask for the account password again before an account-security change.
     * Returns the message to show, or null when the password is right.
     *
     * Metered like every other password check: from a live session an uncounted
     * one is a free way to guess the password that session does not know.
     */
    public function confirmPassword(string $password): ?string
    {
        $ip = $this->clientIp();

        if ($this->isLockedOut($ip, self::SCOPE_REAUTH)) {
            return 'Too many wrong passwords. Try again later.';
        }
        if (!$this->passwordMatches($password)) {
            self::recordFailureIn($this->db, $ip, self::SCOPE_REAUTH);
            return 'Password is incorrect.';
        }

        return null;
    }

    /** Make this session the signed-in one, under a new id. */
    private function openSession(string $username): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['authenticated'] = true;
        $_SESSION['last_seen']     = time();
        $_SESSION['user']          = $username;
        $_SESSION['credentials']   = $this->credentialFingerprint();
        $_SESSION['csrf_token']    = $this->generateToken();
    }

    /**
     * Keep this session signed in across a change of password or 2FA, which
     * signs every other one out. See sessionIsLive().
     *
     * @param string|null $passwordHash the new hash, when config.php has just
     *                                  been rewritten and ours is the old one
     */
    public function keepSessionAfterCredentialChange(?string $passwordHash = null): void
    {
        if ($passwordHash !== null) {
            $this->config['admin']['password_hash'] = $passwordHash;
        }
        $this->openSession((string) ($_SESSION['user'] ?? $this->config['admin']['username'] ?? 'admin'));
    }

    /** What the owner signs in with, reduced to something to compare. */
    private function credentialFingerprint(): string
    {
        return hash('sha256', implode("\0", [
            (string) ($this->config['admin']['password_hash'] ?? ''),
            $this->db->getSetting('totp_enabled', '0'),
            $this->db->getSetting('totp_secret', ''),
        ]));
    }

    private function credentialsUnchanged(): bool
    {
        return hash_equals($this->credentialFingerprint(), (string) ($_SESSION['credentials'] ?? ''));
    }

    /** Destroy the session and redirect to login. */
    public function logout(): void
    {
        $this->destroySession();
        header('Location: /admin/');
        exit;
    }

    /** Clear the session and its cookie, without redirecting. */
    private function destroySession(): void
    {
        $_SESSION = [];

        // session_destroy() warns when no session is active, which is reachable
        // from sessionIsLive() on a CLI/test path that never called
        // startSession(). Clearing $_SESSION above is the part that matters.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    /**
     * Require a valid session. Redirects to login if not authenticated.
     * Call this at the top of every protected admin page.
     */
    public function check(): void
    {
        if (!$this->sessionIsLive()) {
            header('Location: /admin/');
            exit;
        }
    }

    /**
     * True when the session is authenticated *and* has not gone idle; false
     * otherwise, having destroyed an expired one on the way out.
     *
     * This is the single copy of the idle-timeout rule, and now the only way to
     * ask the question. It used to live inside check(), which redirects — so the
     * endpoints that answer differently when signed out could not reuse it and
     * reached for a bare `!empty($_SESSION['authenticated'])` check instead,
     * skipping the timeout entirely. indieauth.php did exactly that on both the
     * consent render and the approval POST, which are the two requests that mint
     * `create`-scope tokens. Callers keep their own response; the rule is shared.
     *
     * The method that offered that shortcut, isAuthenticated(), was removed in
     * 1.38.0 rather than left as a correct-looking alternative to this one.
     *
     * Destroying the session here rather than merely reporting false means a
     * caller that ignores the return value still cannot act on a dead session.
     */
    public function sessionIsLive(): bool
    {
        if (empty($_SESSION['authenticated'])) {
            return false;
        }

        // Server-side idle timeout. The session cookie's lifetime is only a hint
        // the browser may ignore, and PHP's own gc_maxlifetime is a global
        // best-effort sweep — neither is an enforcement point we control.
        $lifetime = (int) ($this->config['admin']['session_lifetime'] ?? 3600);
        $lastSeen = (int) ($_SESSION['last_seen'] ?? 0);

        if ($lifetime > 0 && $lastSeen > 0 && (time() - $lastSeen) > $lifetime) {
            $this->destroySession();
            return false;
        }

        // A session is good for the password and 2FA it was opened with. Other
        // browsers' sessions are separate files that nothing here can reach, so
        // each one finds out for itself. Without this, changing the password
        // left anyone already signed in exactly where they were.
        if (!$this->credentialsUnchanged()) {
            $this->destroySession();
            return false;
        }

        $_SESSION['last_seen'] = time();

        return true;
    }

    // ── CSRF ──────────────────────────────────────────────────────────────────

    /** Return the CSRF token for the current session (generate if absent). */
    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = $this->generateToken();
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Whether a submitted CSRF token matches the one held in the session.
     *
     * Split out from verifyCsrf() so the decision can be tested directly —
     * verifyCsrf() exits, which a test cannot observe in-process.
     */
    public function isCsrfValid(string $token): bool
    {
        $expected = $_SESSION['csrf_token'] ?? '';

        // hash_equals('', '') is true, so an absent session token would otherwise
        // be satisfied by an absent submitted token — which is exactly the state
        // a cross-site POST arrives in on the login form, before any token has
        // been issued. Require both sides to be present.
        if ($expected === '' || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    /**
     * Verify the CSRF token from a POST request.
     * Terminates with 403 if invalid.
     */
    public function verifyCsrf(string $token): void
    {
        if (!$this->isCsrfValid($token)) {
            http_response_code(403);
            exit('CSRF token mismatch.');
        }
    }

    // ── Rate limiting ─────────────────────────────────────────────────────────

    /**
     * Every authentication surface that shares the login_attempts table.
     * Each rate-limits independently — a Micropub client burning through bad
     * bearer tokens must not lock the human out of the admin UI.
     */
    public const SCOPE_ADMIN     = 'admin';
    public const SCOPE_TOTP      = 'totp';
    public const SCOPE_PASSKEY   = 'passkey';
    public const SCOPE_MICROPUB  = 'micropub';
    public const SCOPE_API       = 'api';
    public const SCOPE_XMLRPC    = 'xmlrpc';
    /** token.php and indieauth.php: unauthenticated code redemption. */
    public const SCOPE_INDIEAUTH = 'indieauth';
    /**
     * subscribe.php: newsletter signups. Only bad input counts — a malformed
     * address, the honeypot, a cross-origin post — so a reader who typo'd once
     * is not penalised. Sheer volume is nginx's `subscribe` zone's job.
     */
    public const SCOPE_SUBSCRIBE = 'subscribe';
    /** Settings → Account: the password asked for again. See confirmPassword(). */
    public const SCOPE_REAUTH    = 'reauth';

    /**
     * Wrong 2FA codes allowed from everywhere at once, as a multiple of the
     * per-address limit. See isTotpLockedOut().
     */
    private const TOTP_GLOBAL_FACTOR = 4;

    /**
     * The address a limit is counted against.
     *
     * One IPv6 customer is handed a /64 at the least, 18 quintillion addresses,
     * so counting them singly counted nothing: a new one for each guess was
     * never locked out. The whole /64 shares a budget, as one IPv4 address does.
     */
    public static function rateLimitKey(string $ip): string
    {
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return $ip;
        }
        // An IPv4 client on a dual-stack socket: ::ffff:a.b.c.d
        if (str_starts_with($packed, str_repeat("\0", 10) . "\xFF\xFF")) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    /** Returns true if the IP is currently locked out for the given scope. */
    public function isLockedOut(string $ip, string $scope = self::SCOPE_ADMIN): bool
    {
        return self::isLockedOutIn($this->db, $this->config, $ip, $scope);
    }

    /**
     * Scope-aware lockout check usable without an Auth instance — the Micropub,
     * REST and XML-RPC endpoints authenticate per-request and have no session.
     */
    public static function isLockedOutIn(Database $db, array $config, string $ip, string $scope): bool
    {
        $maxAttempts    = (int) ($config['security']['max_login_attempts'] ?? 5);
        $lockoutMinutes = (int) ($config['security']['lockout_minutes'] ?? 15);

        $row = $db->selectOne(
            "SELECT COUNT(*) AS cnt
               FROM login_attempts
              WHERE ip = :ip
                AND scope = :scope
                AND success = 0
                AND attempted_at >= datetime('now', :window)",
            ['ip' => self::rateLimitKey($ip), 'scope' => $scope, 'window' => "-{$lockoutMinutes} minutes"]
        );

        return ($row['cnt'] ?? 0) >= $maxAttempts;
    }

    /** Record a failed attempt against a scope. Usable without an Auth instance. */
    public static function recordFailureIn(Database $db, string $ip, string $scope): void
    {
        self::recordAttemptIn($db, $ip, $scope, false);
    }

    /**
     * Record an attempt either way. The only writer of login_attempts: the time
     * is the column's own UTC default, which is what the window is measured in.
     * XML-RPC once wrote PHP's local time instead, and west of UTC every failure
     * was already too old to count.
     */
    public static function recordAttemptIn(Database $db, string $ip, string $scope, bool $success): void
    {
        $db->insert('login_attempts', [
            'ip'      => self::rateLimitKey($ip),
            'scope'   => $scope,
            'success' => $success ? 1 : 0,
        ]);
    }

    /** Return the number of seconds remaining in a lockout (0 if not locked). */
    public function lockoutSecondsRemaining(string $ip, string $scope = self::SCOPE_ADMIN): int
    {
        $maxAttempts    = (int) ($this->config['security']['max_login_attempts'] ?? 5);
        $lockoutMinutes = (int) ($this->config['security']['lockout_minutes'] ?? 15);

        $row = $this->db->selectOne(
            "SELECT attempted_at
               FROM login_attempts
              WHERE ip = :ip AND scope = :scope AND success = 0
                AND attempted_at >= datetime('now', :window)
              ORDER BY attempted_at DESC
              LIMIT 1 OFFSET :offset",
            [
                'ip'     => self::rateLimitKey($ip),
                'scope'  => $scope,
                'window' => "-{$lockoutMinutes} minutes",
                'offset' => $maxAttempts - 1,
            ]
        );

        if (!$row) {
            return 0;
        }

        $lockoutEnds = strtotime($row['attempted_at'] . ' UTC') + ($lockoutMinutes * 60);
        $remaining   = $lockoutEnds - time();
        return max(0, $remaining);
    }

    // ── TOTP 2FA ──────────────────────────────────────────────────────────────

    public function isTotpEnabled(): bool
    {
        return $this->db->getSetting('totp_enabled', '0') === '1';
    }

    public function isTotpPending(): bool
    {
        return !empty($_SESSION['totp_pending']) && $this->credentialsUnchanged();
    }

    public function completeTotpLogin(): void
    {
        $user = $_SESSION['totp_pending_user'] ?? '';
        unset($_SESSION['totp_pending'], $_SESSION['totp_pending_user'], $_SESSION['totp_pending_at']);

        // The ID carried through the 2FA step becomes a fully authenticated one
        // here, so openSession() rotates it at the moment the privilege changes.
        $this->openSession($user);
    }

    public function generateTotpSecret(): string
    {
        $totp = \OTPHP\TOTP::generate();
        return $totp->getSecret();
    }

    /**
     * The otpauth:// address an authenticator app reads from the setup QR code.
     *
     * The format separates issuer from account with a colon, so neither may hold
     * one, and the library throws on that and on an empty value. Both come from
     * the site's own settings, where "Notes: a blog" is an ordinary title. The
     * names only label the entry in the app, so they are tidied, not refused.
     */
    public function totpProvisioningUri(string $secret, string $account, string $issuer): string
    {
        $label = static function (string $value, string $fallback): string {
            $value = trim((string) preg_replace('/\s*(?::|%3a)\s*/i', ' ', $value));
            return $value !== '' ? $value : $fallback;
        };

        $totp = \OTPHP\TOTP::createFromSecret($secret);
        $totp->setLabel($label($account, 'admin'));
        $totp->setIssuer($label($issuer, 'My CMS'));

        return $totp->getProvisioningUri();
    }

    /**
     * Check a 2FA code and use it up.
     *
     * A code stays valid for its whole 30 seconds, so one seen over a shoulder
     * or caught by a phishing page could be used again right behind the owner.
     * The step it belongs to is remembered, and only a later one is accepted.
     */
    public function verifyTotp(string $code): bool
    {
        $secret = $this->db->getSetting('totp_secret', '');
        if ($secret === '' || $code === '') {
            return false;
        }
        $totp = \OTPHP\TOTP::createFromSecret($secret);
        $now  = time();

        // A second either way, for a code typed as it rolls over.
        foreach ([$now, $now - 1, $now + 1] as $at) {
            if (hash_equals($totp->at($at), $code)) {
                return $this->spendTotpStep(intdiv($at, $totp->getPeriod()));
            }
        }

        return false;
    }

    /** Claim a time step. One statement, so two requests cannot both have it. */
    private function spendTotpStep(int $step): bool
    {
        $this->db->exec("INSERT OR IGNORE INTO settings (key, value) VALUES ('totp_last_step', '0')");

        return $this->db->update(
            'settings',
            ['value' => (string) $step],
            "key = 'totp_last_step' AND CAST(value AS INTEGER) < :step",
            ['step' => $step]
        ) === 1;
    }

    public function enableTotp(string $secret): void
    {
        // Steps used with another secret say nothing about this one.
        $this->db->upsertSetting('totp_last_step', '0');
        $this->db->upsertSetting('totp_secret', $secret);
        $this->db->upsertSetting('totp_enabled', '1');
    }

    public function disableTotp(): void
    {
        $this->db->upsertSetting('totp_enabled', '0');
        $this->db->upsertSetting('totp_secret', '');
        $this->db->delete('totp_backup_codes', '1=1');
    }

    /**
     * Generate $count backup/recovery codes, store their bcrypt hashes,
     * and return the plaintext codes (shown once, never stored).
     *
     * @return string[]
     */
    public function generateBackupCodes(int $count = 8): array
    {
        $this->db->delete('totp_backup_codes', '1=1');
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $hex   = bin2hex(random_bytes(5));
            $plain = strtoupper(substr($hex, 0, 5) . '-' . substr($hex, 5));
            $codes[] = $plain;
            $this->db->insert('totp_backup_codes', [
                'code_hash' => password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]),
            ]);
        }
        return $codes;
    }

    public function verifyBackupCode(string $input): bool
    {
        $rows = $this->db->select("SELECT id, code_hash FROM totp_backup_codes WHERE used_at IS NULL");
        foreach ($rows as $row) {
            if (password_verify($input, $row['code_hash'])) {
                $this->db->update(
                    'totp_backup_codes',
                    ['used_at' => date('Y-m-d H:i:s')],
                    'id = :id',
                    ['id' => (int) $row['id']]
                );
                return true;
            }
        }
        return false;
    }

    /**
     * Locked out by this address's failures, or by everyone's together.
     *
     * The second limit is safe here and would not be on the password form. Only
     * someone who already has the password reaches this step, so a stranger
     * cannot use it to keep the owner out, while whoever does have it cannot
     * carry on guessing by moving between networks. A passkey still works.
     */
    public function isTotpLockedOut(string $ip): bool
    {
        if ($this->isLockedOut($ip, self::SCOPE_TOTP)) {
            return true;
        }

        $perAddress = (int) ($this->config['security']['max_login_attempts'] ?? 5);
        $minutes    = (int) ($this->config['security']['lockout_minutes'] ?? 15);
        $row        = $this->db->selectOne(
            "SELECT COUNT(*) AS cnt
               FROM login_attempts
              WHERE scope = :scope
                AND success = 0
                AND attempted_at >= datetime('now', :window)",
            ['scope' => self::SCOPE_TOTP, 'window' => "-{$minutes} minutes"]
        );

        return (int) ($row['cnt'] ?? 0) >= $perAddress * self::TOTP_GLOBAL_FACTOR;
    }

    public function recordTotpAttempt(string $ip, bool $success): void
    {
        self::recordAttemptIn($this->db, $ip, self::SCOPE_TOTP, $success);
    }

    private function recordAttempt(string $ip, bool $success): void
    {
        self::recordAttemptIn($this->db, $ip, self::SCOPE_ADMIN, $success);
    }

    // ── Passkeys (WebAuthn) ───────────────────────────────────────────────────

    /** Returns true if at least one passkey is registered. */
    public function hasPasskeys(): bool
    {
        $row = $this->db->selectOne("SELECT COUNT(*) AS cnt FROM passkeys");
        return ((int) ($row['cnt'] ?? 0)) > 0;
    }

    /** Returns all registered passkeys (id, name, created_at, last_used_at). */
    public function getPasskeys(): array
    {
        return $this->db->select(
            "SELECT id, name, created_at, last_used_at FROM passkeys ORDER BY created_at DESC"
        );
    }

    /**
     * Generate a WebAuthn registration challenge and return the JSON options
     * to pass to navigator.credentials.create() on the client.
     * Stores the challenge binary in the session.
     */
    public function passkeyRegisterOptions(): string
    {
        $wa       = $this->webAuthn();
        $username = $this->config['admin']['username'] ?? 'admin';
        $userId   = hash('sha256', $username, true); // fixed 32-byte user ID

        // Exclude already-registered credential IDs to prevent re-registration.
        $existing   = $this->db->select("SELECT credential_id FROM passkeys");
        $excludeIds = array_map(
            fn($row) => \lbuchs\WebAuthn\Binary\ByteBuffer::fromBase64Url($row['credential_id']),
            $existing
        );

        // userVerification is 'required', not 'preferred': a passkey signs the
        // owner in on its own, past the password and past TOTP, so possession of
        // the authenticator alone must not be enough. Requiring UV means the
        // device also demands a biometric or PIN, which is what makes the
        // passkey path two-factor rather than one. Enforced again on assertion
        // — asking for it here only sets the authenticator's behaviour.
        $createArgs = $wa->getCreateArgs(
            $userId,
            $username,
            $username,
            60,           // timeout (seconds)
            'required',   // residentKey — required for passkey behaviour
            'required',   // userVerification
            null,         // any authenticator (platform or cross-platform)
            $excludeIds
        );

        $_SESSION['webauthn_challenge'] = $wa->getChallenge()->getBinaryString();

        return (string) json_encode($createArgs);
    }

    /**
     * Verify a registration response from the browser.
     * Returns ['credential_id', 'public_key', 'sign_count'] on success.
     *
     * @throws RuntimeException on verification failure
     */
    public function passkeyRegisterComplete(string $clientDataJSON, string $attestationObject): array
    {
        $wa        = $this->webAuthn();
        $challenge = $_SESSION['webauthn_challenge'] ?? null;
        if ($challenge === null) {
            throw new RuntimeException('No passkey challenge in session.');
        }
        unset($_SESSION['webauthn_challenge']);

        $data = $wa->processCreate(
            $clientDataJSON,
            $attestationObject,
            new \lbuchs\WebAuthn\Binary\ByteBuffer($challenge),
            true,  // requireUserVerification — see passkeyRegisterOptions()
            true,  // requireUserPresent
            false  // failIfRootMismatch (no CA pinning needed for a single-user CMS)
        );

        return [
            'credential_id' => rtrim(strtr(base64_encode($data->credentialId), '+/', '-_'), '='),
            'public_key'    => $data->credentialPublicKey,
            'sign_count'    => (int) ($data->signatureCounter ?? 0),
        ];
    }

    /**
     * Generate a WebAuthn authentication challenge and return the JSON options
     * to pass to navigator.credentials.get() on the client.
     * Stores the challenge binary in the session.
     */
    public function passkeyAuthOptions(): string
    {
        $wa           = $this->webAuthn();
        $passkeys     = $this->db->select("SELECT credential_id FROM passkeys");
        $credentialIds = array_map(
            fn($row) => \lbuchs\WebAuthn\Binary\ByteBuffer::fromBase64Url($row['credential_id']),
            $passkeys
        );

        // userVerification 'required' here matches passkeyRegisterOptions() and
        // the check in passkeyAuthVerify(): the sign-in must be possession *and*
        // a biometric/PIN, because it bypasses the password and TOTP entirely.
        $getArgs = $wa->getGetArgs(
            $credentialIds,
            60,
            true,        // allowUsb
            true,        // allowNfc
            true,        // allowBle
            true,        // allowHybrid
            true,        // allowInternal
            'required'   // requireUserVerification
        );

        $_SESSION['webauthn_challenge'] = $wa->getChallenge()->getBinaryString();

        return (string) json_encode($getArgs);
    }

    /**
     * Verify an authentication assertion from the browser.
     * On success, sets the session as authenticated and returns true.
     * $credentialId is the base64url credential ID returned by the browser.
     * $clientDataJSON, $authenticatorData, $signature are raw binary strings.
     */
    public function passkeyAuthVerify(
        string $credentialId,
        string $clientDataJSON,
        string $authenticatorData,
        string $signature
    ): bool {
        $wa        = $this->webAuthn();
        $challenge = $_SESSION['webauthn_challenge'] ?? null;
        if ($challenge === null) {
            return false;
        }
        unset($_SESSION['webauthn_challenge']);

        $passkey = $this->db->selectOne(
            "SELECT * FROM passkeys WHERE credential_id = :id",
            ['id' => $credentialId]
        );
        if ($passkey === null) {
            return false;
        }

        try {
            $wa->processGet(
                $clientDataJSON,
                $authenticatorData,
                $signature,
                $passkey['public_key'],
                new \lbuchs\WebAuthn\Binary\ByteBuffer($challenge),
                (int) $passkey['sign_count'],
                true,  // requireUserVerification — see passkeyRegisterOptions()
                true   // requireUserPresent
            );
        } catch (\lbuchs\WebAuthn\WebAuthnException $e) {
            return false;
        }

        // Update sign count and last-used timestamp.
        $newCount = $wa->getSignatureCounter() ?? (int) $passkey['sign_count'];
        $this->db->update(
            'passkeys',
            ['sign_count' => $newCount, 'last_used_at' => date('Y-m-d H:i:s')],
            'id = :id',
            ['id' => (int) $passkey['id']]
        );

        // Complete the login session.
        $this->openSession((string) ($this->config['admin']['username'] ?? 'admin'));

        return true;
    }

    /**
     * Build a WebAuthn instance using the site's rpId (hostname without port).
     */
    private function webAuthn(): \lbuchs\WebAuthn\WebAuthn
    {
        // Derive rpId from the canonical site_url setting rather than the
        // attacker-controllable HTTP_HOST header.
        $siteUrl = $this->db->getSetting('site_url', '');
        $rpId    = $siteUrl !== '' ? (parse_url($siteUrl, PHP_URL_HOST) ?? 'localhost') : 'localhost';

        $rpName = $this->db->getSetting('site_title', 'CMS');

        return new \lbuchs\WebAuthn\WebAuthn($rpName, $rpId, null, true);
    }

    // ── Flash messages ────────────────────────────────────────────────────────

    /**
     * Store a flash message in the session.
     * $type is one of: 'success' | 'error' | 'info'
     */
    public function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    /**
     * Retrieve and clear the flash message.
     * Returns ['message' => string, 'type' => string] or null.
     *
     * @return array{message:string,type:string}|null
     */
    public function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function clientIp(): string
    {
        // Trust X-Forwarded-For only if behind a known proxy; for simplicity use REMOTE_ADDR.
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
