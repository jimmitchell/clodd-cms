<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Auth;
use CMS\Database;

/**
 * Lockout scoping and CSRF verification.
 *
 * The scoping matters because all four authentication surfaces share one table:
 * without a scope, a client looping on a stale Micropub token locks the owner
 * out of the admin login.
 */
final class AuthTest extends TempSiteTestCase
{
    /** @var array<string,mixed> */
    private array $authConfig = [
        'admin'    => ['username' => 'admin', 'password_hash' => '', 'session_lifetime' => 3600],
        'security' => ['max_login_attempts' => 5, 'lockout_minutes' => 15],
    ];



    // ── Two-factor setup ──────────────────────────────────────────────────────

    /**
     * The setup QR code draws for any site title and username.
     *
     * The OTP library throws on a colon and on an empty issuer. The setup secret
     * lives in the session, so one throw left the account page failing on every
     * visit until the session ended, not just the once.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('setupNames')]
    public function testTheSetupUriAcceptsAnySiteTitle(string $account, string $title, string $expected): void
    {
        $auth   = new Auth($this->authConfig, $this->db);
        $secret = $auth->generateTotpSecret();
        $uri    = $auth->totpProvisioningUri($secret, $account, $title);

        $this->assertSame($expected, rawurldecode((string) parse_url($uri, PHP_URL_PATH)));
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);
        $this->assertSame($secret, $query['secret'] ?? null, 'tidying the names must not touch the secret');
    }

    /** @return array<string,array{string,string,string}> */
    public static function setupNames(): array
    {
        return [
            'ordinary'        => ['jim', 'Jim Mitchell', '/Jim Mitchell:jim'],
            'colon in title'  => ['jim', 'Notes: a blog', '/Notes a blog:jim'],
            'encoded colon'   => ['jim', 'Notes%3Aa blog', '/Notes a blog:jim'],
            'colon in account' => ['site:jim', 'Notes', '/Notes:site jim'],
            'empty title'     => ['jim', '', '/My CMS:jim'],
            'only a colon'    => ['', ' : ', '/My CMS:admin'],
        ];
    }

    // ── Lockout scoping ───────────────────────────────────────────────────────

    public function testLockoutIsScopedToOneSurface(): void
    {
        $ip = '198.51.100.7';

        for ($i = 0; $i < 5; $i++) {
            Auth::recordFailureIn($this->db, $ip, Auth::SCOPE_MICROPUB);
        }

        $this->assertTrue($this->lockedOut($ip, Auth::SCOPE_MICROPUB));

        foreach ([Auth::SCOPE_ADMIN, Auth::SCOPE_API, Auth::SCOPE_XMLRPC, Auth::SCOPE_TOTP] as $other) {
            $this->assertFalse(
                $this->lockedOut($ip, $other),
                "burning the micropub budget must not lock out {$other}"
            );
        }
    }

    public function testAdminLockoutDoesNotBlockMachineSurfaces(): void
    {
        $ip = '198.51.100.8';

        for ($i = 0; $i < 5; $i++) {
            Auth::recordFailureIn($this->db, $ip, Auth::SCOPE_ADMIN);
        }

        $this->assertTrue($this->lockedOut($ip, Auth::SCOPE_ADMIN));
        $this->assertFalse($this->lockedOut($ip, Auth::SCOPE_MICROPUB));
    }

    public function testLockoutIsPerIp(): void
    {
        for ($i = 0; $i < 5; $i++) {
            Auth::recordFailureIn($this->db, '198.51.100.9', Auth::SCOPE_ADMIN);
        }

        $this->assertTrue($this->lockedOut('198.51.100.9', Auth::SCOPE_ADMIN));
        $this->assertFalse($this->lockedOut('203.0.113.1', Auth::SCOPE_ADMIN));
    }

    public function testThresholdIsExactlyMaxAttempts(): void
    {
        $ip = '198.51.100.10';

        for ($i = 0; $i < 4; $i++) {
            Auth::recordFailureIn($this->db, $ip, Auth::SCOPE_ADMIN);
        }
        $this->assertFalse($this->lockedOut($ip, Auth::SCOPE_ADMIN), '4 failures is under the limit');

        Auth::recordFailureIn($this->db, $ip, Auth::SCOPE_ADMIN);
        $this->assertTrue($this->lockedOut($ip, Auth::SCOPE_ADMIN), '5 failures reaches the limit');
    }

    public function testAttemptsOutsideTheWindowDoNotCount(): void
    {
        $ip = '198.51.100.11';

        for ($i = 0; $i < 10; $i++) {
            $this->db->insert('login_attempts', [
                'ip'           => $ip,
                'scope'        => Auth::SCOPE_ADMIN,
                'success'      => 0,
                'attempted_at' => gmdate('Y-m-d H:i:s', time() - 3600),  // an hour ago
            ]);
        }

        $this->assertFalse(
            $this->lockedOut($ip, Auth::SCOPE_ADMIN),
            'the 15-minute window must have expired'
        );
    }

    public function testSuccessfulAttemptsDoNotCountTowardsLockout(): void
    {
        $ip = '198.51.100.12';

        for ($i = 0; $i < 10; $i++) {
            $this->db->insert('login_attempts', [
                'ip' => $ip, 'scope' => Auth::SCOPE_ADMIN, 'success' => 1,
            ]);
        }

        $this->assertFalse($this->lockedOut($ip, Auth::SCOPE_ADMIN));
    }

    /**
     * The username-keyed counter is gone: it let anyone who knew the admin
     * username lock the account out from every IP at once.
     */
    public function testFailedLoginDoesNotRecordAUsernameKeyedRow(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $auth->login('admin', 'wrong-password');

        $rows = $this->db->select("SELECT ip FROM login_attempts");
        foreach ($rows as $row) {
            $this->assertStringNotContainsString(
                'user:',
                (string) $row['ip'],
                'no username-keyed lockout row should be written'
            );
        }
    }

    // ── CSRF ──────────────────────────────────────────────────────────────────

    /**
     * The bypass this guards: hash_equals('', '') is true, so before this fix a
     * POST carrying no token, from a browser holding no session, was accepted —
     * exactly the shape of a cross-site POST to the login form.
     */
    public function testEmptyTokenOnBothSidesIsRejected(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $_SESSION = [];

        $this->assertFalse($auth->isCsrfValid(''));
    }

    public function testTokenWithoutASessionTokenIsRejected(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $_SESSION = [];

        $this->assertFalse($auth->isCsrfValid('anything'));
    }

    public function testEmptySubmittedTokenIsRejected(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $_SESSION = ['csrf_token' => 'a-real-token'];

        $this->assertFalse($auth->isCsrfValid(''));
    }

    public function testMismatchedTokenIsRejected(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $_SESSION = ['csrf_token' => 'a-real-token'];

        $this->assertFalse($auth->isCsrfValid('a-different-token'));
    }

    public function testMatchingTokenIsAccepted(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $_SESSION = ['csrf_token' => 'a-real-token'];

        $this->assertTrue($auth->isCsrfValid('a-real-token'));
    }

    // ── Idle timeout ──────────────────────────────────────────────────────────

    /**
     * The gap this covers: the timeout used to live only inside check(), so the
     * endpoints that answer differently when signed out read the session flag
     * and skipped it. indieauth.php did that on both the consent render and the
     * approval POST — the two requests that mint `create`-scope tokens.
     */
    public function testSessionIsLiveRejectsAnIdleSession(): void
    {
        $auth = new Auth($this->authConfig, $this->db);   // session_lifetime = 3600
        $_SESSION = ['authenticated' => true, 'last_seen' => time() - 3601];

        $this->assertFalse($auth->sessionIsLive());
        // Expiring must clear the session, not merely report it stale, so a
        // caller that ignores the return value cannot act on a dead one.
        $this->assertSame([], $_SESSION);
    }

    public function testSessionIsLiveAcceptsAnActiveSessionAndRefreshesLastSeen(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $auth->keepSessionAfterCredentialChange();
        $_SESSION['last_seen'] = time() - 60;

        $this->assertTrue($auth->sessionIsLive());
        $this->assertSame(time(), $_SESSION['last_seen']);
    }

    public function testSessionIsLiveRejectsAnUnauthenticatedSession(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        $_SESSION = [];

        $this->assertFalse($auth->sessionIsLive());
    }

    /** A zero lifetime disables the timeout rather than expiring everything. */
    public function testSessionIsLiveTreatsAZeroLifetimeAsNoTimeout(): void
    {
        $config = $this->authConfig;
        $config['admin']['session_lifetime'] = 0;
        $auth = new Auth($config, $this->db);
        $auth->keepSessionAfterCredentialChange();
        $_SESSION['last_seen'] = time() - 999999;

        $this->assertTrue($auth->sessionIsLive());
    }

    // ── Sessions and the credentials behind them ──────────────────────────────

    /** An Auth for an owner whose password is $password, cheap enough to test with. */
    private function authFor(string $password): Auth
    {
        $config = $this->authConfig;
        $config['admin']['password_hash'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);

        return new Auth($config, $this->db);
    }

    /**
     * Someone already signed in stayed signed in through a password change,
     * which is the one thing the change was for. session_regenerate_id() only
     * ever touched the session doing the changing.
     */
    public function testChangingThePasswordEndsEveryOtherSession(): void
    {
        $_SESSION = [];
        $this->assertTrue($this->authFor('old password')->login('admin', 'old password'));
        $elsewhere = $_SESSION;

        $this->assertFalse($this->authFor('new password')->sessionIsLive());
        $this->assertSame([], $_SESSION, 'and it is cleared, not just refused');

        // The browser that made the change carries on.
        $_SESSION = $elsewhere;
        $auth     = $this->authFor('old password');
        $newHash  = password_hash('new password', PASSWORD_BCRYPT, ['cost' => 4]);
        $auth->keepSessionAfterCredentialChange($newHash);

        $config = $this->authConfig;
        $config['admin']['password_hash'] = $newHash;
        $this->assertTrue((new Auth($config, $this->db))->sessionIsLive());
    }

    public function testTurningTwoFactorOnOrOffEndsOtherSessions(): void
    {
        $_SESSION = [];
        $auth = $this->authFor('password');
        $this->assertTrue($auth->login('admin', 'password'));

        $auth->enableTotp($auth->generateTotpSecret());
        $this->assertFalse($auth->sessionIsLive());
    }

    /** A login halfway through 2FA was let in by the password, so it goes too. */
    public function testChangingThePasswordEndsALoginWaitingForItsCode(): void
    {
        $_SESSION = [];
        $auth = $this->authFor('old password');
        $auth->enableTotp($auth->generateTotpSecret());
        $this->assertTrue($auth->login('admin', 'old password'));
        $this->assertTrue($auth->isTotpPending());

        $this->assertFalse($this->authFor('new password')->isTotpPending());
    }

    public function testASessionWithNoRecordOfItsCredentialsIsRefused(): void
    {
        $auth     = new Auth($this->authConfig, $this->db);
        $_SESSION = ['authenticated' => true, 'last_seen' => time()];

        $this->assertFalse($auth->sessionIsLive());
    }

    /** With no password set nobody signs in, least of all with a blank one. */
    public function testNoPasswordHashMeansNoLogin(): void
    {
        $_SESSION = [];
        $auth = new Auth($this->authConfig, $this->db);

        $this->assertFalse($auth->login('admin', ''));
        $this->assertNotNull($auth->confirmPassword(''));
    }

    // ── The password asked for again ──────────────────────────────────────────

    public function testConfirmingThePasswordIsMetered(): void
    {
        $auth = $this->authFor('password');
        $this->assertNull($auth->confirmPassword('password'));

        for ($i = 0; $i < 5; $i++) {
            $this->assertSame('Password is incorrect.', $auth->confirmPassword('guess'));
        }

        $this->assertNotNull($auth->confirmPassword('password'), 'locked, even with the right one');
        $this->assertFalse($auth->isLockedOut('0.0.0.0', Auth::SCOPE_ADMIN), 'and only here');
    }

    /** Every account action that changes how someone signs in asks for it. */
    public function testEveryAccountSecurityActionAsksForThePassword(): void
    {
        $source  = (string) file_get_contents(__DIR__ . '/../admin/partials/settings/account.handler.php');
        $actions = ['change_password', 'totp_setup_begin', 'totp_regen_codes', 'totp_disable',
                    'app_password_generate', 'passkey_remove'];

        foreach ($actions as $action) {
            $start = strpos($source, "\$action === '{$action}'");
            $this->assertNotFalse($start, $action);
            $next  = strpos($source, '} elseif ($action ===', $start);
            $block = substr($source, $start, $next === false ? null : $next - $start);
            $this->assertStringContainsString('confirmPassword(', $block, $action);
        }
        $this->assertStringNotContainsString('password_verify(', $source, 'an unmetered check');
        $this->assertSame(2, substr_count($source, 'if ($auth->isTotpEnabled())'),
            'neither step of setup may run over the top of a working one');
    }

    /**
     * The handler counted directories up from itself, and went on counting the
     * same number after it moved one deeper. Every password change then failed
     * looking for admin/config.php, and blamed file permissions.
     */
    public function testThePasswordIsWrittenToTheConfigFileTheSiteReads(): void
    {
        $handler   = (string) file_get_contents(__DIR__ . '/../admin/partials/settings/account.handler.php');
        $bootstrap = (string) file_get_contents(__DIR__ . '/../admin/bootstrap.php');

        $this->assertStringContainsString("\$configPath = CMS_ROOT . '/config.php';", $handler);
        $this->assertStringContainsString("require CMS_ROOT . '/config.php';", $bootstrap);
    }

    /**
     * sessionIsLive() destroys an ended session, so the login page has to open
     * another before it draws a form: the token in it was saved nowhere, and
     * the first sign-in came back "CSRF token mismatch".
     */
    public function testTheLoginPageOpensASessionAfterEndingOne(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../admin/index.php');

        $ended  = strpos($source, '$auth->sessionIsLive()');
        $opened = strpos($source, '$auth->startSession();');
        $this->assertNotFalse($ended);
        $this->assertNotFalse($opened);
        $this->assertGreaterThan($ended, $opened);
        $this->assertLessThan(strpos($source, "REQUEST_METHOD'] === 'POST'"), $opened);
    }

    // ── What an address is ────────────────────────────────────────────────────

    /**
     * A new IPv6 address for every guess used to mean no lockout at all: 200
     * guesses from one /64 were never refused.
     */
    public function testOneIpv6NetworkSharesOneBudget(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            Auth::recordFailureIn($this->db, "2001:db8:1:2::{$i}", Auth::SCOPE_ADMIN);
        }

        $this->assertTrue($this->lockedOut('2001:db8:1:2:ffff::9', Auth::SCOPE_ADMIN));
        $this->assertFalse($this->lockedOut('2001:db8:1:3::1', Auth::SCOPE_ADMIN), 'a neighbor is not');
    }

    public function testRateLimitKey(): void
    {
        $this->assertSame('198.51.100.7', Auth::rateLimitKey('198.51.100.7'));
        $this->assertSame('198.51.100.7', Auth::rateLimitKey('::ffff:198.51.100.7'));
        $this->assertSame('2001:db8:1:2::/64', Auth::rateLimitKey('2001:db8:1:2:3:4:5:6'));
        $this->assertSame('not an address', Auth::rateLimitKey('not an address'));
    }

    /** Guessing codes from many networks runs into a limit of its own. */
    public function testTwoFactorFailuresAlsoAddUpAcrossNetworks(): void
    {
        $auth = new Auth($this->authConfig, $this->db);
        for ($i = 0; $i < 19; $i++) {
            $auth->recordTotpAttempt("10.0.{$i}.1", false);
        }
        $this->assertFalse($auth->isTotpLockedOut('10.1.0.1'));

        $auth->recordTotpAttempt('10.0.99.1', false);
        $this->assertTrue($auth->isTotpLockedOut('10.1.0.1'));
        $this->assertFalse($auth->isLockedOut('10.1.0.1', Auth::SCOPE_ADMIN));
    }

    /** The window is measured in UTC, so the rows have to be written in it. */
    public function testFailuresCountWhateverTimezonePhpIsIn(): void
    {
        $was = date_default_timezone_get();
        try {
            foreach (['America/Los_Angeles', 'UTC', 'Asia/Tokyo'] as $i => $zone) {
                date_default_timezone_set($zone);
                $ip = "198.51.100.{$i}";
                for ($n = 0; $n < 5; $n++) {
                    Auth::recordFailureIn($this->db, $ip, Auth::SCOPE_XMLRPC);
                }
                $this->assertTrue($this->lockedOut($ip, Auth::SCOPE_XMLRPC), $zone);

                $left = (new Auth($this->authConfig, $this->db))->lockoutSecondsRemaining($ip, Auth::SCOPE_XMLRPC);
                $this->assertGreaterThan(800, $left, $zone);
                $this->assertLessThanOrEqual(900, $left, $zone);
            }
        } finally {
            date_default_timezone_set($was);
        }
    }

    /** One writer, so no surface can stamp a row its own way again. */
    public function testOnlyAuthWritesLoginAttempts(): void
    {
        $root  = dirname(__DIR__);
        $files = array_merge(
            glob($root . '/*.php') ?: [],
            glob($root . '/admin/*.php') ?: [],
            glob($root . '/admin/partials/settings/*.php') ?: [],
            glob($root . '/src/*.php') ?: [],
        );
        foreach ($files as $file) {
            if (basename($file) !== 'Auth.php') {
                $this->assertStringNotContainsString("insert('login_attempts'", (string) file_get_contents($file), $file);
            }
        }
    }

    // ── 2FA codes ─────────────────────────────────────────────────────────────

    public function testATwoFactorCodeWorksOnce(): void
    {
        $auth   = new Auth($this->authConfig, $this->db);
        $secret = $auth->generateTotpSecret();
        $auth->enableTotp($secret);
        $totp = \OTPHP\TOTP::createFromSecret($secret);
        $code = $totp->now();

        $this->assertFalse($auth->verifyTotp(''));
        $this->assertTrue($auth->verifyTotp($code));
        $this->assertFalse($auth->verifyTotp($code), 'the same code again');

        // Once a later step is spent, an earlier one is no use either.
        $this->db->upsertSetting('totp_last_step', (string) (intdiv(time(), 30) + 10));
        $this->assertFalse($auth->verifyTotp($totp->now()));

        // Setting up again starts afresh.
        $auth->enableTotp($secret);
        $this->assertTrue($auth->verifyTotp($totp->now()));
    }

    // ── Passkeys ──────────────────────────────────────────────────────────────

    /**
     * A passkey signs the owner in on its own — past the password and past TOTP,
     * because passkeyAuthVerify() never consults isTotpEnabled(). With
     * userVerification merely 'preferred', an authenticator that declines to ask
     * for a PIN or biometric reduced admin login to possession of the key alone.
     * 'required' is what keeps that path two-factor.
     */
    public function testRegistrationOptionsRequireUserVerification(): void
    {
        $auth    = new Auth($this->authConfig, $this->db);
        $options = json_decode($auth->passkeyRegisterOptions(), true);

        $this->assertSame(
            'required',
            $options['publicKey']['authenticatorSelection']['userVerification'] ?? null
        );
    }

    public function testAuthenticationOptionsRequireUserVerification(): void
    {
        $auth    = new Auth($this->authConfig, $this->db);
        $options = json_decode($auth->passkeyAuthOptions(), true);

        $this->assertSame('required', $options['publicKey']['userVerification'] ?? null);
    }

    // ── Database file permissions ─────────────────────────────────────────────

    /**
     * The database stores the TOTP secret in plaintext plus the Mastodon,
     * Bluesky and Pixelfed tokens. config.php and data/analytics_salt were
     * already 0600; the database was created at the umask default of 0644 with
     * only an nginx deny rule standing in for file permissions.
     */
    public function testOpeningTheDatabaseTakesOtherAccessOffTheFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'clodd_perm_') . '.db';
        touch($path);
        chmod($path, 0644);

        new Database($path);
        clearstatcache();

        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            if (!file_exists($file)) {
                continue;
            }
            $this->assertSame(
                0,
                fileperms($file) & 0o007,
                basename($file) . ' must not be readable by other'
            );
        }

        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            @unlink($file);
        }
    }

    /**
     * The regression that took prod down in 1.19.0. The database is owned
     * deploy:www-data there and PHP-FPM reaches it through the group bit, so a
     * flat chmod(0600) locked www-data out and every PHP endpoint 500'd.
     * Whether the web user arrives as owner or as group is the deployment's
     * choice; only world access is ours to remove.
     */
    public function testOpeningTheDatabaseLeavesGroupAccessAlone(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'clodd_perm_') . '.db';
        touch($path);
        chmod($path, 0660);

        new Database($path);
        clearstatcache();

        $this->assertSame(
            0o660,
            fileperms($path) & 0o777,
            'a group-readable deployment must survive opening the database'
        );

        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            @unlink($file);
        }
    }

    /** 0644 loses only the world bits, so group-based installs still work. */
    public function testWorldReadableBecomesGroupReadableNotOwnerOnly(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'clodd_perm_') . '.db';
        touch($path);
        chmod($path, 0664);

        new Database($path);
        clearstatcache();

        $this->assertSame(0o660, fileperms($path) & 0o777);

        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            @unlink($file);
        }
    }

    // ── Schema ────────────────────────────────────────────────────────────────

    public function testEveryRecordedAttemptCarriesAScope(): void
    {
        Auth::recordFailureIn($this->db, '203.0.113.2', Auth::SCOPE_API);

        $row = $this->db->selectOne("SELECT scope FROM login_attempts LIMIT 1");
        $this->assertSame(Auth::SCOPE_API, $row['scope']);
    }

    /**
     * Settings → Logs names each surface, and an unlabelled scope falls back to
     * printing the raw constant. Adding a SCOPE_* without a label is easy to
     * miss, so pin the two together.
     */
    public function testEveryScopeConstantHasALogsLabel(): void
    {
        $scopes = array_filter(
            (new \ReflectionClass(Auth::class))->getConstants(),
            fn($v, $k) => str_starts_with($k, 'SCOPE_'),
            ARRAY_FILTER_USE_BOTH
        );

        // Re-run the handler's label table in isolation: it is a plain array
        // literal, so eval-free extraction keeps this honest without including
        // a file that expects $db and a session.
        $source = file_get_contents(__DIR__ . '/../admin/partials/settings/logs.handler.php');
        preg_match('/\$scopeLabels = \[(.*?)\n\];/s', $source, $m);
        $this->assertNotEmpty($m, 'logs.handler.php must define $scopeLabels');

        foreach ($scopes as $name => $value) {
            $this->assertStringContainsString(
                'Auth::' . $name . ' ',
                $m[1],
                "Auth::{$name} has no label in the Logs tab"
            );
        }
    }

    public function testScopeDefaultsToAdminForRowsWrittenWithoutOne(): void
    {
        // Pre-v24 rows migrate to 'admin', the conservative reading.
        $this->db->insert('login_attempts', ['ip' => '203.0.113.3', 'success' => 0]);

        $row = $this->db->selectOne(
            "SELECT scope FROM login_attempts WHERE ip = '203.0.113.3'"
        );
        $this->assertSame('admin', $row['scope']);
    }

    private function lockedOut(string $ip, string $scope): bool
    {
        return Auth::isLockedOutIn($this->db, $this->authConfig, $ip, $scope);
    }
}
