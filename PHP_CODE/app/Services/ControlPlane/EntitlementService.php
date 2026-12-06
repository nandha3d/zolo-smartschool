<?php

namespace App\Services\ControlPlane;

use App\Models\ControlPlane\TenantFeatureOverride;
use App\Models\ControlPlane\TenantSubscription;
use Illuminate\Support\Facades\Cache;

class EntitlementService
{
    private const CACHE_TTL_SECONDS = 900;

    public function resolveForSchool(int $schoolId): array
    {
        return Cache::remember("entitlements:school:{$schoolId}", self::CACHE_TTL_SECONDS, function () use ($schoolId) {
            $activeSub = TenantSubscription::with('plan')
                ->where('school_id', $schoolId)
                ->whereIn('status', ['active', 'grace', 'authenticated'])
                ->where(function ($q) {
                    $q->whereNull('grace_until')->orWhere('grace_until', '>=', now());
                })
                ->latest('id')
                ->first();

            $features = $activeSub?->plan?->features_json ?? [];
            $featureMap = [];
            foreach ($features as $key) {
                $featureMap[(string) $key] = true;
            }

            $overrides = TenantFeatureOverride::where('school_id', $schoolId)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->get();

            foreach ($overrides as $ov) {
                $featureMap[$ov->feature_key] = $ov->effect === 'grant';
            }

            return [
                'school_id' => $schoolId,
                'subscription_status' => $activeSub?->status ?? 'none',
                'plan_code' => $activeSub?->plan?->code,
                'limits' => [
                    'max_students' => $activeSub?->plan?->max_students ?? 500,
                    'max_staff' => $activeSub?->plan?->max_staff ?? 50,
                    'max_storage_mb' => $activeSub?->plan?->max_storage_mb ?? 5120,
                ],
                'features' => array_keys(array_filter($featureMap)),
            ];
        });
    }

    public function hasFeature(int $schoolId, string $featureKey): bool
    {
        $resolved = $this->resolveForSchool($schoolId);
        return in_array($featureKey, $resolved['features'], true);
    }

    public function invalidateSchoolCache(int $schoolId): void
    {
        Cache::forget("entitlements:school:{$schoolId}");
    }
}
