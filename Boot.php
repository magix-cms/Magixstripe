<?php
/*
# Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
# License GPLv3
*/

declare(strict_types=1);

namespace Plugins\Magixstripe;

use App\Component\Hook\HookManager;
use Magepattern\Component\Tool\SmartyTool;
use Plugins\Magixstripe\src\Service\StripeSignatureService;


class Boot
{
    private static bool $isRegistered = false;

    public function register(): void
    {
        if (self::$isRegistered) {
            return;
        }
        self::$isRegistered = true;

        // 1. Injecte le bouton radio Stripe dans le checkout de Magixcartpay
        HookManager::register('displayCartPaymentOptions', 'Magixstripe', function (array $params): string {
            $class = '\Plugins\Magixstripe\src\FrontendController';
            if (class_exists($class)) {
                return $class::renderPaymentOption($params);
            }
            return '';
        });

        // 2. Redirige le client vers Stripe Checkout juste après la création de commande dans Magixcartpay
        HookManager::addFilter('filterCartpayCheckoutRedirect', function (string $redirectUrl, array $params): string {
            $typeDoc = (string)($params['type_doc'] ?? '');
            $paymentMethod = strtolower((string)($params['payment_method'] ?? ''));
            $reference = (string)($params['reference'] ?? '');

            if ($typeDoc === 'order' && $paymentMethod === 'stripe' && $reference !== '') {
                $baseUrl = rtrim((string)($params['base_url'] ?? ''), '/');
                $iso = strtolower((string)($params['iso'] ?? 'fr'));
                return $baseUrl . '/' . $iso . '/magixstripe?action=pay&order_ref=' . rawurlencode($reference);
            }

            return $redirectUrl;
        });

        // 3. Instructions affichées dans emails/order_confirmation.tpl si payment_method == 'stripe'
        HookManager::register('displayCartPaymentInstructions', 'Magixstripe', function (array $params): string {
            if (strtolower((string)($params['payment_method'] ?? '')) !== 'stripe') {
                return '';
            }
            return '<p style="font-size:14px;color:#555;">Paiement sécurisé par carte bancaire via <strong>Stripe</strong>. Votre commande sera validée automatiquement dès confirmation du règlement.</p>';
        });

        // 4. Fonction Smarty {stripe_direct_signature amount="5.00" name="Guide PDF" assign="sig"}
        try {
            $view = SmartyTool::getInstance('front');
            if (!isset($view->registered_plugins['function']['stripe_direct_signature'])) {
                $view->registerPlugin('function', 'stripe_direct_signature', function (array $params, $smarty): string {
                    $amount = number_format((float)($params['amount'] ?? 0), 2, '.', '');
                    $name = (string)($params['name'] ?? '');
                    $sig = StripeSignatureService::generateDirectSignature($amount, $name);

                    if (!empty($params['assign'])) {
                        $smarty->assign($params['assign'], $sig);
                        return '';
                    }
                    return $sig;
                });
            }
        } catch (\Throwable $e) {
            // Ignoré en contexte admin sans instance Smarty front
        }
    }
}
