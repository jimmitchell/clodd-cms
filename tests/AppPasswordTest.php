<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\AppPassword;
use CMS\Auth;
use CMS\Builder;
use CMS\XmlRpcFault;
use CMS\XmlRpcServer;

/**
 * XML-RPC and the REST API take the app password and nothing else.
 *
 * Neither can ask for a 2FA code, so while they took the account password, that
 * password alone was enough to publish however the login page was guarded.
 */
final class AppPasswordTest extends TempSiteTestCase
{
    private const ACCOUNT_PASSWORD = 'the account password';

    protected function setUp(): void
    {
        parent::setUp();
        $this->config['admin'] = [
            'username'      => 'owner',
            'password_hash' => password_hash(self::ACCOUNT_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]),
        ];
        $this->config['security'] = ['max_login_attempts' => 5, 'lockout_minutes' => 15];
    }

    private function letsIn(string $username, string $password): bool
    {
        return AppPassword::matches($this->db, $this->config, $username, $password);
    }

    /** Null when the call was let in, or the fault code. */
    private function xmlRpc(string $username, string $password): ?int
    {
        $server = new XmlRpcServer(
            $this->db,
            new Auth($this->config, $this->db),
            $this->config,
            new Builder($this->config, $this->db),
        );
        ob_start();
        try {
            $server->dispatch('wp.getUsersBlogs', ['1', $username, $password]);
            return null;
        } catch (XmlRpcFault $fault) {
            return $fault->getCode();
        } finally {
            ob_end_clean();
        }
    }

    public function testItLetsTheOwnerInAndNobodyElse(): void
    {
        $password = AppPassword::generate($this->db);

        $this->assertTrue($this->letsIn('owner', $password));
        $this->assertFalse($this->letsIn('someone', $password));
        $this->assertFalse($this->letsIn('owner', $password . 'x'));
        $this->assertFalse($this->letsIn('owner', ''));
    }

    public function testDashesSpacesAndCaseDoNotMatter(): void
    {
        $password = AppPassword::generate($this->db);

        $this->assertMatchesRegularExpression('/^([a-z2-9]{4}-){5}[a-z2-9]{4}$/', $password);
        $this->assertTrue($this->letsIn('owner', strtoupper(str_replace('-', ' ', $password))));
        $this->assertTrue($this->letsIn('owner', str_replace('-', '', $password)));
    }

    public function testWithNoneSetNothingGetsIn(): void
    {
        $this->assertFalse(AppPassword::isSet($this->db));
        $this->assertFalse($this->letsIn('owner', ''));
        $this->assertFalse($this->letsIn('owner', self::ACCOUNT_PASSWORD));

        // And an install with no username does not accept a blank one.
        $password = AppPassword::generate($this->db);
        $this->config['admin']['username'] = '';
        $this->assertFalse($this->letsIn('', $password));
    }

    public function testReplacingOrRevokingItStopsTheOldOne(): void
    {
        $first  = AppPassword::generate($this->db);
        $second = AppPassword::generate($this->db);
        $this->assertFalse($this->letsIn('owner', $first));
        $this->assertTrue($this->letsIn('owner', $second));

        AppPassword::revoke($this->db);
        $this->assertFalse($this->letsIn('owner', $second));
    }

    public function testOnlyADigestIsStored(): void
    {
        $password = AppPassword::generate($this->db);

        foreach ($this->db->getAllSettings() as $value) {
            $this->assertStringNotContainsString($password, (string) $value);
            $this->assertStringNotContainsString(str_replace('-', '', $password), (string) $value);
        }
    }

    public function testXmlRpcRefusesTheAccountPassword(): void
    {
        $this->assertSame(403, $this->xmlRpc('owner', self::ACCOUNT_PASSWORD), 'with no app password set');

        $password = AppPassword::generate($this->db);
        $this->assertSame(403, $this->xmlRpc('owner', self::ACCOUNT_PASSWORD));
        $this->assertNull($this->xmlRpc('owner', $password));
    }

    public function testXmlRpcFailuresAreCounted(): void
    {
        $password = AppPassword::generate($this->db);
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(403, $this->xmlRpc('owner', 'wrong'));
        }

        $this->assertSame(429, $this->xmlRpc('owner', $password));
    }

    /** The app password opens the app doors only. */
    public function testItDoesNotSignInToTheAdmin(): void
    {
        $_SESSION = [];
        $password = AppPassword::generate($this->db);
        $auth     = new Auth($this->config, $this->db);

        $this->assertFalse($auth->login('owner', $password));
        $this->assertSame('Password is incorrect.', $auth->confirmPassword($password));
    }

    /** api.php is a script, so its half is read and not run. */
    public function testTheRestApiUsesItToo(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../admin/api.php');

        $this->assertStringContainsString('AppPassword::matches(', $source);
        $this->assertStringNotContainsString('password_verify(', $source);
        $this->assertStringNotContainsString("'app_password_hash'", $source, 'nor is it a public setting');
    }

    /**
     * Off has to mean off: refused before a password is looked at, and before
     * the scheduler or anything else runs. Never having chosen means on.
     */
    public function testTheRestApiSwitchComesBeforeSignIn(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../admin/api.php');

        $switch = strpos($source, "getSetting('rest_api_enabled', '1') !== '1'");
        $this->assertNotFalse($switch);
        foreach (["REQUEST_METHOD'] === 'OPTIONS'", "\napi_authenticate(", 'new \CMS\Scheduler('] as $later) {
            $this->assertGreaterThan($switch, strpos($source, $later), $later);
        }
    }
}
