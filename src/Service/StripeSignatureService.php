<?php
/*
# Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
# License GPLv3
*/

declare(strict_types=1);

namespace Plugins\Magixstripe\src\Service;

class StripeSignatureService
{
    private static function isAdminSession(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return !empty($_SESSION['keyuniqid_admin']) || !empty($_SESSION['id_admin']);
    }

    /**
     * Charge la configuration en utilisant uniquement la classe DB du contexte courant (Front ou Admin)
     */
    private static function fetchConfigSafely(): array
    {
        if (class_exists('\App\Frontend\Db\BaseDb', false)) {
            return (new \Plugins\Magixstripe\db\StripeFrontDb())->getConfig() ?: [];
        }
        if (class_exists('\App\Backend\Db\BaseDb', false)) {
            return (new \Plugins\Magixstripe\db\StripeDb())->getConfig() ?: [];
        }
        if (class_exists('\App\Frontend\Db\BaseDb')) {
            return (new \Plugins\Magixstripe\db\StripeFrontDb())->getConfig() ?: [];
        }
        if (class_exists('\App\Backend\Db\BaseDb')) {
            return (new \Plugins\Magixstripe\db\StripeDb())->getConfig() ?: [];
        }

        return [];
    }

    /**
     * Résout les clés actives (live ou test) sans dépendre d'un contrôleur Front ou Admin.
     *
     * @return array{mode: string, public_key: string, secret_key: string, webhook_secret: string, allowed: bool}
     */
    public static function resolveActiveCredentials(array $config): array
    {
        $mode = (($config['mode'] ?? 'test') === 'live') ? 'live' : 'test';
        $testAdminOnly = array_key_exists('test_admin_only', $config) ? !empty($config['test_admin_only']) : true;

        $livePublic  = (string)($config['public_key'] ?? '');
        $liveSecret  = (string)($config['secret_key'] ?? '');
        $liveWebhook = (string)($config['webhook_secret'] ?? '');

        if ($mode === 'test') {
            $testPublic  = (string)($config['test_public_key'] ?? '');
            $testSecret  = (string)($config['test_secret_key'] ?? '');
            $testWebhook = (string)($config['test_webhook_secret'] ?? '');

            $allowed = !$testAdminOnly || self::isAdminSession();

            return [
                'mode'           => 'test',
                'public_key'     => $testPublic !== '' ? $testPublic : $livePublic,
                'secret_key'     => $testSecret !== '' ? $testSecret : $liveSecret,
                'webhook_secret' => $testWebhook !== '' ? $testWebhook : $liveWebhook,
                'allowed'        => $allowed
            ];
        }

        return [
            'mode'           => 'live',
            'public_key'     => $livePublic,
            'secret_key'     => $liveSecret,
            'webhook_secret' => $liveWebhook,
            'allowed'        => true
        ];
    }

    public static function generateDirectSignature(
        string $amount,
        string $productName,
        ?array $config = null,
        bool $isAdminTest = false
    ): string {
        if ($config === null) {
            $config = self::fetchConfigSafely();
        }

        $creds = self::resolveActiveCredentials($config);
        $secret = $creds['secret_key'] !== ''
            ? $creds['secret_key']
            : ($creds['webhook_secret'] !== '' ? $creds['webhook_secret'] : 'magixstripe_fallback');

        $payload = number_format((float)$amount, 2, '.', '') . '|' . trim($productName);
        if ($isAdminTest) {
            $payload .= '|admin_test';
        }

        return hash_hmac('sha256', $payload, $secret);
    }
}
?>