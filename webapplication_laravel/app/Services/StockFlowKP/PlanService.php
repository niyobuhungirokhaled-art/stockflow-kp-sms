<?php

namespace App\Services\StockFlowKP;

use App\Models\Plan;
use Illuminate\Support\Collection;

class PlanService
{
    /**
     * Get all active plans with their features.
     *
     * @return Collection
     */
    public function getActivePlans(): Collection
    {
        $plans = Plan::with(['features', 'permissions'])
            ->withCount('businesses')
            ->orderBy('price')
            ->get();

        if ($plans->isEmpty()) {
            return $this->getFallbackPlans();
        }

        return $plans;
    }

    public function createPlan(array $data)
    {
        $features = $data['features'] ?? [];
        unset($data['features']);

        $plan = Plan::create($data);

        foreach ($features as $featureName) {
            if (!empty($featureName)) {
                $plan->features()->create(['name' => $featureName]);
            }
        }

        return $plan;
    }

    public function updatePlan(Plan $plan, array $data)
    {
        $features = $data['features'] ?? [];
        unset($data['features']);

        $plan->update($data);

        $plan->features()->delete();
        foreach ($features as $featureName) {
            if (!empty($featureName)) {
                $plan->features()->create(['name' => $featureName]);
            }
        }

        return $plan;
    }

    public function getPlanById($id)
    {
        return Plan::with('features')->findOrFail($id);
    }

    /**
     * Fallback plans if database is empty.
     *
     * @return Collection
     */
    protected function getFallbackPlans(): Collection
    {
        return collect([
            (object)[
                'id' => 1,
                'name' => 'Starter',
                'description' => 'For small shops and startups.',
                'price' => 20000,
                'max_dukas' => 1,
                'features' => collect([
                    (object)['name' => 'Inventory Tracking'],
                    (object)['name' => 'Basic Sales Reporting'],
                    (object)['name' => '1 Branch Included'],
                ])
            ],
            (object)[
                'id' => 2,
                'name' => 'Professional',
                'description' => 'Best for growing businesses with multiple locations.',
                'price' => 50000,
                'max_dukas' => 5,
                'features' => collect([
                    (object)['name' => 'Multi-Branch Support'],
                    (object)['name' => 'Advanced Analytics'],
                    (object)['name' => 'Staff Permissions'],
                    (object)['name' => 'Up to 5 Branches'],
                ])
            ],
            (object)[
                'id' => 3,
                'name' => 'Enterprise',
                'description' => 'Custom solutions for large scale operations.',
                'price' => 0,
                'max_dukas' => 100,
                'features' => collect([
                    (object)['name' => 'Unlimited Scalability'],
                    (object)['name' => 'Dedicated Support'],
                    (object)['name' => 'Custom Integrations'],
                    (object)['name' => 'API Access'],
                ])
            ],
        ]);
    }
}
