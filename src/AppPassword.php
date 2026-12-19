<?php

declare(strict_types=1);

namespace CMS;

/**
 * The password apps use: XML-RPC (MarsEdit) and the REST API.
 *
 * Both used to take the account password, and neither can ask for a 2FA code, so
 * that password alone was enough to publish however well the login page was
 * guarded. They now take only this one. It opens those two doors and no others,
 * and it can be replaced without changing how the owner signs in.
 *
 * With none set, both are off. There is deliberately no fallback to the account
 * password: one would leave the hole open on every install that never got round
 * to creating this.
 */
final class AppPassword
{
    private const SETTING = 'app_password_hash';
    private const PREFIX  = 'sha256:';

    /** No 0/o or 1/l/i, since this gets typed into a phone now and then. */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';
    private const GROUPS   = 6;
    private const GROUP    = 4;

    public static function isSet(Database $db): bool
    {
        return $db->getSetting(self::SETTING, '') !== '';
    }

    /** Replace the app password and return the new one, which is not stored. */
    public static function generate(Database $db): string
    {
        $groups = [];
        for ($i = 0; $i < self::GROUPS; $i++) {
            $group = '';
            for ($j = 0; $j < self::GROUP; $j++) {
                $group .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $groups[] = $group;
        }
        $password = implode('-', $groups);

        $db->upsertSetting(self::SETTING, self::hash($password));

        return $password;
    }

    public static function revoke(Database $db): void
    {
        $db->upsertSetting(self::SETTING, '');
    }

    /**
     * Whether an app's username and password are right.
     *
     * Both halves are always compared, so the time taken does not say which one
     * was wrong.
     *
     * @param array<string,mixed> $config
     */
    public static function matches(Database $db, array $config, string $username, string $password): bool
    {
        $stored = $db->getSetting(self::SETTING, '');
        $owner  = (string) ($config['admin']['username'] ?? '');

        $userOk = hash_equals($owner, $username);
        $passOk = hash_equals($stored, self::hash($password));

        return $userOk && $passOk && $owner !== '' && str_starts_with($stored, self::PREFIX);
    }

    /**
     * A plain SHA-256 is right here, as it is for MicropubAuth's token: the
     * input is about 119 random bits, so there is nothing for a slow hash to
     * protect. Dashes, spaces and case are for reading and do not count.
     */
    private static function hash(string $password): string
    {
        return self::PREFIX . hash('sha256', (string) preg_replace('/[^a-z0-9]/', '', strtolower($password)));
    }
}
