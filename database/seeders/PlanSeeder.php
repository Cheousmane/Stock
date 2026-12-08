<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Découverte',
                'slug' => 'free',
                'description' => 'Pour démarrer simplement.',
                'stripe_price_id' => null,
                'price_xof' => 0,
                'currency' => 'XOF',
                'trial_days' => 0,
                'features' => [
                    'Facturation de base',
                    'Gestion des produits',
                    'Gestion des clients',
                ],
                'quotas' => [
                    'max_users' => 5,
                    'max_products' => 10,
                    'max_invoices' => 5,
                    'max_warehouses' => 1,
                ],
                'is_active' => true,
                'sort' => 0,
            ],
            [
                'name' => 'Simple',
                'slug' => 'starter',
                'description' => 'Pour les entreprises en croissance.',
                'stripe_price_id' => null,
                'price_xof' => 4500,
                'currency' => 'XOF',
                'trial_days' => 14,
                'features' => [
                    'Tout le plan Découverte',
                    'Transferts de stock',
                    'Bons de livraison',
                    'Devis',
                ],
                'quotas' => [
                    'max_users' => 10,
                    'max_products' => 100,
                    'max_invoices' => 50,
                    'max_warehouses' => 2,
                ],
                'is_active' => true,
                'sort' => 1,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'Pour les entreprises établies à fort volume.',
                'stripe_price_id' => null,
                'price_xof' => 9000,
                'currency' => 'XOF',
                'trial_days' => 14,
                'features' => [
                    'Tout le plan Simple',
                    'Multi-entrepôts',
                    'Support prioritaire',
                ],
                'quotas' => [
                    'max_users' => 20,
                    'max_products' => -1,
                    'max_invoices' => -1,
                    'max_warehouses' => 5,
                ],
                'is_active' => true,
                'sort' => 2,
            ],
            [
                'name' => 'Entreprise',
                'slug' => 'enterprise',
                'description' => 'Pour les grandes organisations.',
                'stripe_price_id' => null,
                'price_xof' => 15000,
                'currency' => 'XOF',
                'trial_days' => 14,
                'features' => [
                    'Tout le plan Pro',
                    'Accompagnement dédié',
                ],
                'quotas' => [
                    'max_users' => -1,
                    'max_products' => -1,
                    'max_invoices' => -1,
                    'max_warehouses' => -1,
                ],
                'is_active' => true,
                'sort' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->firstOrCreate(
                ['slug' => $plan['slug']],
                $plan,
            );
        }
    }
}
