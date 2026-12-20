<?php
/*
# Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
# License GPLv3
*/

declare(strict_types=1);

namespace Plugins\Magixstripe\db;

use App\Backend\Db\BaseDb;
use Magepattern\Component\Database\QueryBuilder;

class StripeDb extends BaseDb
{
    public function getConfig(): array|false
    {
        $qb = new QueryBuilder();
        $qb->select('*')->from('mc_stripe_config')->limit(1);
        return $this->executeRow($qb);
    }

    public function saveConfig(array $data): bool
    {
        $existing = $this->getConfig();
        $qb = new QueryBuilder();

        if ($existing && !empty($existing['id_stripe'])) {
            $qb->update('mc_stripe_config', $data)
                ->where('id_stripe = :id', ['id' => (int)$existing['id_stripe']]);
            return $this->executeUpdate($qb) !== false;
        }

        $qb->insert('mc_stripe_config', $data);
        return $this->executeInsert($qb);
    }

    public function getRecentHistory(int $limit = 20): array
    {
        $qb = new QueryBuilder();
        $qb->select('*')
            ->from('mc_stripe_history')
            ->orderBy('id_stripe_h', 'DESC')
            ->limit($limit);

        return $this->executeAll($qb) ?: [];
    }

    /**
     * Vérifie si la liaison Magixstripe -> magixcartpay existe et est active dans mc_plugins_module
     *
     * @return array{exists: bool, active: bool}
     */
    public function getCartpayLinkStatus(): array
    {
        try {
            $qb = new QueryBuilder();
            $qb->select(['id_module', 'active'])
                ->from('mc_plugins_module')
                ->where('plugin_name = :plugin AND module_name = :module', [
                    'plugin' => 'Magixstripe',
                    'module' => 'magixcartpay'
                ])
                ->limit(1);

            $row = $this->executeRow($qb);
            if (!$row) {
                return ['exists' => false, 'active' => false];
            }

            return [
                'exists' => true,
                'active' => (int)($row['active'] ?? 0) === 1
            ];
        } catch (\Throwable $e) {
            return ['exists' => false, 'active' => false];
        }
    }

    /**
     * Active ou désactive la liaison Magixstripe -> magixcartpay dans mc_plugins_module
     */
    public function setCartpayLinkActive(bool $active): bool
    {
        try {
            $status = $this->getCartpayLinkStatus();
            $val = $active ? 1 : 0;

            if ($status['exists']) {
                $qb = new QueryBuilder();
                $qb->update('mc_plugins_module', ['active' => $val])
                    ->where('plugin_name = :plugin AND module_name = :module', [
                        'plugin' => 'Magixstripe',
                        'module' => 'magixcartpay'
                    ]);
                return $this->executeUpdate($qb) !== false;
            }

            if ($active) {
                $qb = new QueryBuilder();
                $qb->insert('mc_plugins_module', [
                    'plugin_name' => 'Magixstripe',
                    'module_name' => 'magixcartpay',
                    'active'      => 1
                ]);
                return $this->executeInsert($qb);
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
?>