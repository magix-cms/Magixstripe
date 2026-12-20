<?php
/*
# Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
# License GPLv3
*/

declare(strict_types=1);

namespace Plugins\Magixstripe\db;

use App\Frontend\Db\BaseDb;
use Magepattern\Component\Database\QueryBuilder;

class StripeFrontDb extends BaseDb
{
    public function getConfig(): array|false
    {
        $qb = new QueryBuilder();
        $qb->select('*')->from('mc_stripe_config')->limit(1);
        return $this->executeRow($qb);
    }

    public function isCartpayLinkActive(): bool
    {
        try {
            $qb = new QueryBuilder();
            $qb->select('active')
                ->from('mc_plugins_module')
                ->where('plugin_name = :plugin AND module_name = :module', [
                    'plugin' => 'Magixstripe',
                    'module' => 'magixcartpay'
                ])
                ->limit(1);

            $row = $this->executeRow($qb);
            return $row && (int)($row['active'] ?? 0) === 1;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function insertHistory(array $data): bool
    {
        $qb = new QueryBuilder();
        $qb->insert('mc_stripe_history', $data);
        return $this->executeInsert($qb);
    }

    public function updateStatusBySession(
        string $stripeSessionId,
        string $status,
        ?string $paymentIntent = null,
        ?string $customerEmail = null
    ): bool {
        $data = ['status' => $status];
        if ($paymentIntent !== null && $paymentIntent !== '') {
            $data['payment_intent'] = $paymentIntent;
        }
        if ($customerEmail !== null && $customerEmail !== '') {
            $data['customer_email'] = $customerEmail;
        }

        $qb = new QueryBuilder();
        $qb->update('mc_stripe_history', $data)
            ->where('stripe_session_id = :sess', ['sess' => $stripeSessionId]);

        return $this->executeUpdate($qb) !== false;
    }

    public function getHistoryBySession(string $stripeSessionId): array|false
    {
        $qb = new QueryBuilder();
        $qb->select('*')
            ->from('mc_stripe_history')
            ->where('stripe_session_id = :sess', ['sess' => $stripeSessionId])
            ->limit(1);

        return $this->executeRow($qb);
    }
}
?>