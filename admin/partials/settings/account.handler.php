<?php
// POST handler + GET-side data prep for Settings → Account.
// Included from admin/settings.php after auth check. Exits on POST success.

use CMS\AppPassword;
use OTPHP\TOTP;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth->verifyCsrf($_POST['csrf_token'] ?? '');
    $action = $_POST['action'] ?? 'change_password';

    // ── Change password ───────────────────────────────────────────────────────
    if ($action === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password']     ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        if ($currentPw === '' || $newPw === '' || $confirmPw === '') {
            $errors[] = 'All fields are required.';
        } elseif (($problem = $auth->confirmPassword($currentPw)) !== null) {
            $errors[] = $problem;
        } elseif ($newPw !== $confirmPw) {
            $errors[] = 'New passwords do not match.';
        } elseif (strlen($newPw) < 12) {
            $errors[] = 'New password must be at least 12 characters.';
        }

        if (empty($errors)) {
            $hash       = password_hash($newPw, PASSWORD_BCRYPT, ['cost' => 12]);
            $configPath = CMS_ROOT . '/config.php';
            $fp         = fopen($configPath, 'r');
            if ($fp === false || !flock($fp, LOCK_EX)) {
                if ($fp !== false) { fclose($fp); }
                $errors[] = 'Could not lock config.php — check file permissions.';
            } else {
                $src     = stream_get_contents($fp);
                $updated = preg_replace(
                    "/'password_hash'\s*=>\s*'[^']*'/",
                    "'password_hash' => '" . str_replace(['\\', '$'], ['\\\\', '\\$'], $hash) . "'",
                    $src
                );

                if ($updated === null || $updated === $src) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                    $errors[] = 'Could not write config.php — check file permissions.';
                } else {
                    // tempnam() creates at 0600, and rename() carries the temp
                    // file's mode onto the target — so writing through it used
                    // to silently reset config.php's permissions. Copy the
                    // existing mode across so a deployment that grants the
                    // group read access keeps it after a password change.
                    $mode = @fileperms($configPath);
                    $mode = $mode === false ? 0600 : ($mode & 0777);

                    $tmp = tempnam(dirname($configPath), '.cfg_');
                    $ok  = $tmp !== false
                        && file_put_contents($tmp, $updated) !== false
                        && chmod($tmp, $mode)
                        && rename($tmp, $configPath);
                    flock($fp, LOCK_UN);
                    fclose($fp);
                    if (!$ok) {
                        if ($tmp !== false && file_exists($tmp)) { unlink($tmp); }
                        $errors[] = 'Could not write config.php — check file permissions.';
                    } else {
                        // OPcache can go on serving the old config.php for a
                        // couple of seconds, long enough for the page this
                        // redirects to to compare the session against the old
                        // password and sign the owner out.
                        if (function_exists('opcache_invalidate')) {
                            @opcache_invalidate($configPath, true);
                        }

                        // Every other session ends at its next request, because
                        // it was opened with the old password. This one carries on.
                        $auth->keepSessionAfterCredentialChange($hash);

                        // A change made because the account may be compromised
                        // has to be able to take the separately issued
                        // publishing credentials with it.
                        $revoked = 0;
                        if (!empty($_POST['revoke_tokens'])) {
                            $revoked = (new \CMS\IndieAuth($db))->revokeAllTokens();
                            if ($db->getSetting('micropub_token', '') !== '') {
                                $db->upsertSetting('micropub_token', '');
                                $revoked++;
                            }
                            if (AppPassword::isSet($db)) {
                                AppPassword::revoke($db);
                                $revoked++;
                            }
                            $activityLog->log('settings', 'security', null, "all app tokens revoked ({$revoked})");
                        }

                        $activityLog->log('password', 'account');
                        $auth->flash($revoked > 0
                            ? 'Password changed. Other browsers are signed out and apps are disconnected.'
                            : 'Password changed. Other browsers are signed out.');
                        header('Location: /admin/settings.php?tab=account');
                        exit;
                    }
                }
            }
        }

    // ── Begin 2FA setup (requires password) ───────────────────────────────────
    // Setting up over the top of a working setup replaces it, which is turning
    // it off by another name, and turning it off has always asked for the
    // password. So this asks too, and refuses while 2FA is on.
    } elseif ($action === 'totp_setup_begin') {
        if ($auth->isTotpEnabled()) {
            $errors[] = 'Two-factor authentication is already on. Turn it off first to set it up again.';
        } elseif (($problem = $auth->confirmPassword($_POST['confirm_pw'] ?? '')) !== null) {
            $errors[] = $problem;
        } else {
            $_SESSION['totp_setup_secret']    = $auth->generateTotpSecret();
            $_SESSION['totp_setup_secret_ts'] = time();
            header('Location: /admin/settings.php?tab=account');
            exit;
        }

    // ── Confirm 2FA setup: verify code, enable, generate backup codes ─────────
    } elseif ($action === 'totp_setup_confirm') {
        $secret = $_SESSION['totp_setup_secret'] ?? '';
        if ($secret !== '' && (time() - ($_SESSION['totp_setup_secret_ts'] ?? 0)) > 900) {
            unset($_SESSION['totp_setup_secret'], $_SESSION['totp_setup_secret_ts']);
            $secret = '';
        }
        $code = trim($_POST['totp_code'] ?? '');

        if ($auth->isTotpEnabled()) {
            $errors[] = 'Two-factor authentication is already on. Turn it off first to set it up again.';
        } elseif ($secret === '') {
            $errors[] = 'Setup session expired. Please start again.';
        } else {
            $totp = TOTP::createFromSecret($secret);
            if ($totp->verify($code, null, 1)) {
                $auth->enableTotp($secret);
                $auth->keepSessionAfterCredentialChange();
                $_SESSION['totp_new_codes'] = $auth->generateBackupCodes();
                unset($_SESSION['totp_setup_secret'], $_SESSION['totp_setup_secret_ts']);
                $activityLog->log('2fa_enable', 'account');
                $auth->flash('Two-factor authentication enabled.', 'success');
                header('Location: /admin/settings.php?tab=account');
                exit;
            } else {
                $errors[] = 'Invalid verification code. Please try again.';
            }
        }

    // ── Regenerate backup codes (requires password) ───────────────────────────
    } elseif ($action === 'totp_regen_codes') {
        if (($problem = $auth->confirmPassword($_POST['confirm_pw'] ?? '')) !== null) {
            $errors[] = $problem;
        } else {
            $_SESSION['totp_new_codes'] = $auth->generateBackupCodes();
            $activityLog->log('2fa_regen_codes', 'account');
            header('Location: /admin/settings.php?tab=account');
            exit;
        }

    // ── Cancel 2FA setup ─────────────────────────────────────────────────────
    } elseif ($action === 'totp_setup_cancel') {
        unset($_SESSION['totp_setup_secret'], $_SESSION['totp_setup_secret_ts']);
        header('Location: /admin/settings.php?tab=account');
        exit;

    // ── Disable 2FA (requires password) ──────────────────────────────────────
    } elseif ($action === 'totp_disable') {
        if (($problem = $auth->confirmPassword($_POST['confirm_pw'] ?? '')) !== null) {
            $errors[] = $problem;
        } else {
            $auth->disableTotp();
            $auth->keepSessionAfterCredentialChange();
            unset($_SESSION['totp_setup_secret'], $_SESSION['totp_setup_secret_ts']);
            $activityLog->log('2fa_disable', 'account');
            $auth->flash('Two-factor authentication disabled.', 'success');
            header('Location: /admin/settings.php?tab=account');
            exit;
        }

    // ── App password (creating one requires the password) ─────────────────────
    // Creating one hands out the right to publish, so it is gated like a
    // passkey. Turning it off only takes access away, so it is not.
    } elseif ($action === 'app_password_generate') {
        if (($problem = $auth->confirmPassword($_POST['confirm_pw'] ?? '')) !== null) {
            $errors[] = $problem;
        } else {
            // Shown once after the redirect; only its digest is stored.
            $_SESSION['app_password_new'] = AppPassword::generate($db);
            $activityLog->log('app_password', 'security', null, 'created');
            header('Location: /admin/settings.php?tab=account#app-password');
            exit;
        }
    } elseif ($action === 'app_password_revoke') {
        AppPassword::revoke($db);
        $activityLog->log('app_password', 'security', null, 'revoked');
        $auth->flash('App password revoked. MarsEdit and REST API apps can no longer sign in.');
        header('Location: /admin/settings.php?tab=account');
        exit;

    // ── Turn the REST API on or off ───────────────────────────────────────────
    // No password asked for, either way: on its own this lets nobody in. That
    // takes the app password, and making one of those does ask.
    } elseif ($action === 'rest_api_on' || $action === 'rest_api_off') {
        $turnOn = $action === 'rest_api_on';
        $db->upsertSetting('rest_api_enabled', $turnOn ? '1' : '0');
        $activityLog->log('settings', 'security', null, 'REST API turned ' . ($turnOn ? 'on' : 'off'));
        $auth->flash('REST API turned ' . ($turnOn ? 'on.' : 'off.'));
        header('Location: /admin/settings.php?tab=account');
        exit;

    // ── Remove a passkey (requires password) ─────────────────────────────────
    // Gated like totp_disable: a passkey is a sign-in credential, so adding or
    // dropping one is an account-security change, not a preference. Removing
    // the last one can lock the owner out of a device they were relying on.
    } elseif ($action === 'passkey_remove') {
        if (($problem = $auth->confirmPassword($_POST['confirm_pw'] ?? '')) !== null) {
            $errors[] = $problem;
        } else {
            $id = (int) ($_POST['passkey_id'] ?? 0);
            if ($id > 0) {
                $passkey = $db->selectOne("SELECT name FROM passkeys WHERE id = :id", ['id' => $id]);
                if ($passkey !== null) {
                    $db->delete('passkeys', 'id = :id', ['id' => $id]);
                    $activityLog->log('passkey_remove', 'security', null, 'Passkey: ' . $passkey['name']);
                    $auth->flash('Passkey removed.', 'success');
                }
            }
            header('Location: /admin/settings.php?tab=account');
            exit;
        }
    }
}

$csrf = $auth->csrfToken();

// 2FA state — expire the in-progress setup secret after 15 minutes
if (isset($_SESSION['totp_setup_secret_ts']) && (time() - $_SESSION['totp_setup_secret_ts']) > 900) {
    unset($_SESSION['totp_setup_secret'], $_SESSION['totp_setup_secret_ts']);
}
$totpEnabled    = $auth->isTotpEnabled();
$setupSecret    = $_SESSION['totp_setup_secret'] ?? '';
$setupMode      = $setupSecret !== '';
$newBackupCodes = $_SESSION['totp_new_codes'] ?? [];
unset($_SESSION['totp_new_codes']);

$passkeys = $auth->getPasskeys();

$newAppPassword = (string) ($_SESSION['app_password_new'] ?? '');
unset($_SESSION['app_password_new']);
$hasAppPassword = AppPassword::isSet($db);
$restApiOn      = $db->getSetting('rest_api_enabled', '1') === '1';

// Generate QR SVG when in setup mode
$setupQrSvg = '';
if ($setupMode) {
    $provisioningUri = $auth->totpProvisioningUri(
        $setupSecret,
        $config['admin']['username'] ?? 'admin',
        $db->getSetting('site_title', 'My CMS')
    );

    $renderer   = new ImageRenderer(new RendererStyle(280), new SvgImageBackEnd());
    $writer     = new Writer($renderer);
    $setupQrSvg = $writer->writeString($provisioningUri);
}
