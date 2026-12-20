<?php
/*
# Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
# License GPLv3
*/

declare(strict_types=1);

namespace Plugins\Magixstripe\src;

use App\Frontend\Controller\BaseController;
use App\Component\Hook\HookManager;
use Plugins\Magixstripe\db\StripeFrontDb;
use Plugins\Magixstripe\src\Service\StripeSignatureService;
use Magepattern\Component\Tool\FormTool;
use Magepattern\Component\Tool\SmartyTool;
use Magepattern\Component\Debug\Logger;

class FrontendController extends BaseController
{
    public function run(): void
    {
        SmartyTool::addTemplateDir(
            'front',
            ROOT_DIR . 'plugins' . DS . 'Magixstripe' . DS . 'views' . DS . 'front'
        );

        $composerAutoload = ROOT_DIR . 'plugins' . DS . 'Magixstripe' . DS . 'vendor' . DS . 'autoload.php';
        if (file_exists($composerAutoload)) {
            require_once $composerAutoload;
        } else {
            http_response_code(500);
            echo "Erreur critique : La librairie Stripe n'est pas installée dans le plugin.";
            return;
        }

        $action = $_GET['action'] ?? '';

        switch ($action) {
            case 'pay':
                $this->createCheckoutSession();
                break;
            case 'webhook':
                $this->handleWebhook();
                break;
            case 'success':
                $this->handleSuccess();
                break;
            case 'cancel':
                $this->handleCancel();
                break;
            default:
                http_response_code(404);
                echo "Action Stripe non valide.";
                break;
        }
    }

    /**
     * Construit l'URL de base absolue du site (exigée par l'API Stripe pour success_url / cancel_url)
     */
    private static function resolveBaseUrl($view): string
    {
        $baseUrl = rtrim((string)($view->getTemplateVars('site_url') ?: $view->getTemplateVars('base_url')), '/');
        if ($baseUrl !== '' && preg_match('#^https?://#i', $baseUrl)) {
            return $baseUrl;
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return $host !== '' ? rtrim($protocol . $host, '/') : '';
    }


    /**
     * Rendu de l'option Stripe dans le checkout de Magixcartpay
     */
    public static function renderPaymentOption(array $params = []): string
    {
        $db = new StripeFrontDb();
        if (!$db->isCartpayLinkActive()) {
            return '';
        }

        $config = $db->getConfig();
        if (!$config) {
            return '';
        }

        $creds = StripeSignatureService::resolveActiveCredentials($config);
        if (!$creds['allowed'] || $creds['secret_key'] === '') {
            return '';
        }

        $view = SmartyTool::getInstance('front');
        $view->assign('stripe_mode', $creds['mode']);

        return $view->fetch(ROOT_DIR . 'plugins' . DS . 'Magixstripe' . DS . 'views' . DS . 'front' . DS . 'payment_option.tpl');
    }

    /**
     * Crée la session Stripe Checkout et redirige le client
     */
    private function createCheckoutSession(): void
    {
        $db = new StripeFrontDb();
        $config = $db->getConfig();

        if (!$config) {
            http_response_code(503);
            echo "Erreur : Stripe n'est pas configuré.";
            return;
        }

        $creds = StripeSignatureService::resolveActiveCredentials($config);

        // Autorise le bouton de test signé depuis l'admin même si la session admin n'est pas partagée sur le front
        $isSignedAdminTest = false;
        if (isset($_POST['impulsive_amount']) && (string)($_POST['impulsive_admin_test'] ?? '') === '1') {
            $testAmount = round((float)$_POST['impulsive_amount'], 2);
            $testName = trim(FormTool::simpleClean((string)($_POST['impulsive_product_name'] ?? '')));
            $testSig = (string)($_POST['impulsive_sig'] ?? '');
            $expectedAdminSig = StripeSignatureService::generateDirectSignature(
                number_format($testAmount, 2, '.', ''),
                $testName,
                $config,
                true
            );
            $isSignedAdminTest = ($testSig !== '' && hash_equals($expectedAdminSig, $testSig));
        }

        if (!$creds['allowed'] && !$isSignedAdminTest) {
            http_response_code(403);
            echo "Le paiement Stripe est actuellement en mode test réservé aux administrateurs.";
            return;
        }

        if ($creds['secret_key'] === '') {
            http_response_code(503);
            echo "Erreur : Clé secrète Stripe manquante pour le mode {$creds['mode']}.";
            return;
        }

        \Stripe\Stripe::setApiKey($creds['secret_key']);

        $view = SmartyTool::getInstance('front');
        $baseUrl = self::resolveBaseUrl($view);
        $lang = strtolower((string)($view->getTemplateVars('current_lang')['iso_lang'] ?? 'fr'));

        $amountTotal = 0.0;
        $orderRef = '';
        $itemsName = '';
        $customerEmail = null;
        $sessionCart = $_COOKIE['mc_cart'] ?? null;
        $isMagixcartpay = '0';

        // 1. Source Magixcartpay (commande existante)
        if (!empty($_GET['order_ref']) && class_exists('\Plugins\Magixcartpay\db\MagixcartpayFrontDb')) {
            if (!$db->isCartpayLinkActive()) {
                http_response_code(403);
                echo "Le paiement Stripe est désactivé pour la boutique.";
                return;
            }

            $orderRef = FormTool::simpleClean((string)$_GET['order_ref']);
            $cartDb = new \Plugins\Magixcartpay\db\MagixcartpayFrontDb();
            $orderData = $cartDb->getOrderByRef($orderRef);

            if (!$orderData) {
                http_response_code(404);
                echo "Commande introuvable.";
                return;
            }

            if (($orderData['status'] ?? '') !== 'pending') {
                header('Location: ' . $baseUrl . '/' . $lang . '/magixcartpay/view?success=' . rawurlencode($orderRef));
                exit;
            }

            $amountTotal = (float)$orderData['total_ttc'];
            $itemsName = 'Commande #' . $orderRef;
            $isMagixcartpay = '1';

            $fullOrder = $cartDb->getOrderDetails((int)$orderData['id_order']);
            if (!empty($fullOrder['billing_address']['email'])) {
                $customerEmail = (string)$fullOrder['billing_address']['email'];
            }
        } elseif (isset($_POST['impulsive_amount'])) {
            // 2. Source autonome (hors panier) : vérification obligatoire de la signature HMAC
            $amountTotal = round((float)$_POST['impulsive_amount'], 2);
            $itemsName = trim(FormTool::simpleClean((string)($_POST['impulsive_product_name'] ?? 'Achat direct')));

            if (!$isSignedAdminTest) {
                $providedSig = (string)($_POST['impulsive_sig'] ?? '');
                $expectedSig = StripeSignatureService::generateDirectSignature(
                    number_format($amountTotal, 2, '.', ''),
                    $itemsName,
                    $config,
                    false
                );

                if ($providedSig === '' || !hash_equals($expectedSig, $providedSig)) {
                    http_response_code(403);
                    echo "Signature de paiement invalide.";
                    return;
                }
            }

            $orderRef = ($isSignedAdminTest ? 'TEST-' : 'DIR-') . date('Ymd') . '-' . random_int(1000, 9999);
        } else {
            http_response_code(400);
            echo "Paramètres de paiement manquants.";
            return;
        }

        // Minimum Stripe Checkout : 0,50 €
        if ($amountTotal < 0.50) {
            http_response_code(400);
            echo "Le montant doit être d'au moins 0,50 €.";
            return;
        }

        try {
            $sessionParams = [
                // Optionnel : décommenter pour limiter strictement à la carte bancaire
                // 'allowed_payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency'     => 'eur',
                        'product_data' => [
                            'name' => $itemsName,
                        ],
                        'unit_amount'  => (int)round($amountTotal * 100),
                    ],
                    'quantity' => 1,
                ]],
                'mode'        => 'payment',
                'success_url' => $baseUrl . '/' . $lang . '/magixstripe?action=success&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'  => $baseUrl . '/' . $lang . '/magixstripe?action=cancel&order_ref=' . rawurlencode($orderRef) . '&cart=' . $isMagixcartpay,
                'metadata'    => [
                    'order_ref'       => $orderRef,
                    'session_cart'    => (string)($sessionCart ?? ''),
                    'is_magixcartpay' => $isMagixcartpay,
                    'mode'            => $creds['mode']
                ]
            ];

            if ($customerEmail !== null) {
                $sessionParams['customer_email'] = $customerEmail;
            }

            $checkoutSession = \Stripe\Checkout\Session::create($sessionParams);

            $db->insertHistory([
                'session_key_cart'  => $sessionCart,
                'order_ref'         => $orderRef,
                'stripe_session_id' => $checkoutSession->id,
                'customer_email'    => $customerEmail,
                'amount'            => $amountTotal,
                'mode'              => $creds['mode'],
                'status'            => 'pending'
            ]);

            header('HTTP/1.1 303 See Other');
            header('Location: ' . $checkoutSession->url);
            exit;
        } catch (\Throwable $e) {
            Logger::getInstance()->log('Erreur Stripe Create: ' . $e->getMessage(), 'error');
            http_response_code(500);
            echo "Erreur d'initialisation du paiement.";
            if ($creds['mode'] === 'test' && ($creds['allowed'] || $isSignedAdminTest)) {
                echo '<br><small>Détail (mode test) : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small>';
            }
        }
    }

    /**
     * Webhook appelé par les serveurs Stripe
     */
    private function handleWebhook(): void
    {
        $db = new StripeFrontDb();
        $config = $db->getConfig();
        $logger = Logger::getInstance();

        if (!$config) {
            http_response_code(500);
            exit();
        }

        $creds = StripeSignatureService::resolveActiveCredentials($config);
        $payload = (string)@file_get_contents('php://input');
        $sigHeader = (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');

        if ($creds['webhook_secret'] === '' || $sigHeader === '') {
            http_response_code(400);
            exit();
        }

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $creds['webhook_secret']);
        } catch (\UnexpectedValueException|\Stripe\Exception\SignatureVerificationException $e) {
            $logger->log('Stripe Webhook Signature Error: ' . $e->getMessage(), 'error');
            http_response_code(400);
            exit();
        }

        $session = $event->data->object;

        if ($event->type === 'checkout.session.completed') {
            $existing = $db->getHistoryBySession((string)$session->id);

            // Idempotence : si déjà marquée 'paid', on accuse réception sans rejouer
            if ($existing && ($existing['status'] ?? '') === 'paid') {
                http_response_code(200);
                exit();
            }

            $paymentIntent = isset($session->payment_intent) ? (string)$session->payment_intent : null;
            $customerEmail = isset($session->customer_details->email) ? (string)$session->customer_details->email : null;
            $db->updateStatusBySession((string)$session->id, 'paid', $paymentIntent, $customerEmail);

            $orderRef = (string)($session->metadata->order_ref ?? '');
            $isCartpay = (string)($session->metadata->is_magixcartpay ?? '0') === '1';

            if ($isCartpay && $orderRef !== '' && class_exists('\Plugins\Magixcartpay\db\MagixcartpayFrontDb')) {
                $cartDb = new \Plugins\Magixcartpay\db\MagixcartpayFrontDb();

                // Réveille les addons actifs liés à Magixcartpay (ex. MagixInvoice) depuis le contexte Frontend
                if (method_exists($cartDb, 'getActiveAddonsForCart')) {
                    foreach ($cartDb->getActiveAddonsForCart() as $pluginName) {
                        $bootFile = ROOT_DIR . 'plugins' . DS . $pluginName . DS . 'Boot.php';
                        if (file_exists($bootFile)) {
                            try {
                                require_once $bootFile;
                                $bootClass = '\\Plugins\\' . $pluginName . '\\Boot';
                                if (class_exists($bootClass)) {
                                    $bootInstance = new $bootClass();
                                    if (method_exists($bootInstance, 'register')) {
                                        $bootInstance->register();
                                    }
                                }
                            } catch (\Throwable $e) {
                                $logger->log("Erreur chargement addon ({$pluginName}) dans webhook Stripe : " . $e->getMessage(), 'error');
                            }
                        }
                    }
                }

                $cartDb->updateOrderStatus($orderRef, 'paid', 'stripe');
            } else {
                // Mode autonome : notifie les éventuels listeners
                HookManager::triggerFilter('actionStripeDirectPaymentCompleted', true, [
                    'order_ref'         => $orderRef,
                    'stripe_session_id' => (string)$session->id,
                    'payment_intent'    => $paymentIntent,
                    'customer_email'    => $customerEmail,
                    'amount'            => isset($session->amount_total) ? ((float)$session->amount_total / 100) : 0.0,
                    'mode'              => $creds['mode']
                ]);
            }
        } elseif ($event->type === 'checkout.session.expired') {
            $db->updateStatusBySession((string)$session->id, 'canceled');
            $orderRef = (string)($session->metadata->order_ref ?? '');
            if ((string)($session->metadata->is_magixcartpay ?? '0') === '1' && $orderRef !== '' && class_exists('\Plugins\Magixcartpay\db\MagixcartpayFrontDb')) {
                (new \Plugins\Magixcartpay\db\MagixcartpayFrontDb())->updateOrderStatus($orderRef, 'canceled', 'stripe');
            }
        } elseif ($event->type === 'checkout.session.async_payment_failed') {
            $db->updateStatusBySession((string)$session->id, 'failed');
            $orderRef = (string)($session->metadata->order_ref ?? '');
            if ((string)($session->metadata->is_magixcartpay ?? '0') === '1' && $orderRef !== '' && class_exists('\Plugins\Magixcartpay\db\MagixcartpayFrontDb')) {
                (new \Plugins\Magixcartpay\db\MagixcartpayFrontDb())->updateOrderStatus($orderRef, 'failed', 'stripe');
            }
        }

        http_response_code(200);
        exit();
    }

    private function handleSuccess(): void
    {
        $lang = strtolower((string)($this->currentLang['iso_lang'] ?? 'fr'));
        $baseUrl = self::resolveBaseUrl($this->view);
        $sessionId = FormTool::simpleClean((string)($_GET['session_id'] ?? ''));

        $history = null;
        if ($sessionId !== '') {
            $db = new StripeFrontDb();
            $history = $db->getHistoryBySession($sessionId);
        }

        // Si c'est une commande Magixcartpay, on redirige vers sa page de succès officielle
        if ($history && str_starts_with((string)$history['order_ref'], 'ORD-')) {
            header('Location: ' . $baseUrl . '/' . $lang . '/magixcartpay/view?success=' . rawurlencode((string)$history['order_ref']));
            exit;
        }

        // Sinon, affichage de la vue autonome Magixstripe
        $this->view->assign([
            'stripe_history' => $history,
            'seo_title'      => 'Paiement confirmé'
        ]);
        $this->view->display('success.tpl');
    }

    private function handleCancel(): void
    {
        $lang = strtolower((string)($this->currentLang['iso_lang'] ?? 'fr'));
        $baseUrl = self::resolveBaseUrl($this->view);
        $isCart = ($_GET['cart'] ?? '0') === '1';

        if ($isCart) {
            header('Location: ' . $baseUrl . '/' . $lang . '/magixcartpay/view?error=cancel');
            exit;
        }

        $this->view->assign([
            'order_ref' => FormTool::simpleClean((string)($_GET['order_ref'] ?? '')),
            'seo_title' => 'Paiement annulé'
        ]);
        $this->view->display('cancel.tpl');
    }
}
?>