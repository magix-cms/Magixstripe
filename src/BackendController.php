<?php
/*
# Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
# License GPLv3
*/

declare(strict_types=1);

namespace Plugins\Magixstripe\src;

use App\Backend\Controller\BaseController;
use Plugins\Magixstripe\db\StripeDb;
use Plugins\Magixstripe\src\Service\StripeSignatureService;
use Magepattern\Component\HTTP\Request;
use Magepattern\Component\Tool\FormTool;
use Magepattern\Component\Tool\SmartyTool;

class BackendController extends BaseController
{
    public function run(): void
    {
        SmartyTool::addTemplateDir('admin', ROOT_DIR . 'plugins' . DS . 'Magixstripe' . DS . 'views' . DS . 'admin');

        $action = $_GET['action'] ?? 'index';

        if ($action === 'saveConfig' && Request::isMethod('POST')) {
            $this->saveConfig();
            return;
        }

        $this->index();
    }

    /**
     * Retourne l'URL racine absolue du frontend (avec http:// ou https:// et sans /admin)
     */
    private function resolveFrontBaseUrl(): string
    {
        $siteUrl = rtrim((string)$this->view->getTemplateVars('site_url'), '/');
        if ($siteUrl !== '' && preg_match('#^https?://#i', $siteUrl)) {
            return preg_replace('#/admin$#i', '', $siteUrl);
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return $host !== '' ? rtrim($protocol . $host, '/') : '';
    }

    private function index(): void
    {
        $db = new StripeDb();
        $config = $db->getConfig() ?: [];
        $frontUrl = $this->resolveFrontBaseUrl();

        $this->view->assign([
            'stripe_config'  => $config,
            'cartpay_link'   => $db->getCartpayLinkStatus(),
            'stripe_history' => $db->getRecentHistory(20),
            'hashtoken'      => $this->session->getToken(),
            'webhook_url'    => $frontUrl . '/fr/magixstripe?action=webhook',
            'test_pay_url'   => $frontUrl . '/fr/magixstripe?action=pay',
            'test_pay_sig'   => StripeSignatureService::generateDirectSignature(
                '1.00',
                'Test Paiement Stripe (Admin)',
                $config,
                true
            )
        ]);

        $this->view->display('index.tpl');
    }

    private function saveConfig(): void
    {
        if (ob_get_length()) ob_clean();

        if (!$this->session->validateToken($_POST['hashtoken'] ?? '')) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $mode = ($_POST['mode'] ?? 'test') === 'live' ? 'live' : 'test';
        $cartpayLinked = isset($_POST['cartpay_linked']);

        $db = new StripeDb();
        $savedConfig = $db->saveConfig([
            'mode'                => $mode,
            'test_admin_only'     => isset($_POST['test_admin_only']) ? 1 : 0,
            'public_key'          => FormTool::simpleClean($_POST['public_key'] ?? ''),
            'secret_key'          => FormTool::simpleClean($_POST['secret_key'] ?? ''),
            'webhook_secret'      => FormTool::simpleClean($_POST['webhook_secret'] ?? ''),
            'test_public_key'     => FormTool::simpleClean($_POST['test_public_key'] ?? ''),
            'test_secret_key'     => FormTool::simpleClean($_POST['test_secret_key'] ?? ''),
            'test_webhook_secret' => FormTool::simpleClean($_POST['test_webhook_secret'] ?? '')
        ]);

        $savedLink = $db->setCartpayLinkActive($cartpayLinked);

        if ($savedConfig && $savedLink) {
            $this->jsonResponse(true, 'Configuration Stripe enregistrée avec succès.', [
                'type'   => 'update',
                'reload' => true
            ]);
        }

        $this->jsonResponse(false, 'Erreur lors de la sauvegarde.');
    }
}