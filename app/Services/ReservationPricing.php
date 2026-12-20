<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class ReservationPricing
{
    private const BASE_WEIGHT_KG = 7.0;

    private const EXTRA_PRICE_PER_KG = 50.0;

    public function calculate(object $service, float $weightKg, ?object $rushService = null): array
    {
        $price = (float) $service->price;
        if ($weightKg <= 0) {
            throw ValidationException::withMessages(['weight_kg' => 'Enter a valid laundry weight.']);
        }

        if ($price <= 0) {
            throw ValidationException::withMessages(['service_id' => 'The selected service price has not been configured.']);
        }

        $base = $price + max(0, $weightKg - self::BASE_WEIGHT_KG) * self::EXTRA_PRICE_PER_KG;
        $rushCharge = 0.0;
        if ($rushService) {
            $rushCharge = (float) $rushService->price;
            if ($rushCharge <= 0) {
                throw ValidationException::withMessages(['rush' => 'Rush Service pricing has not been configured by the shop yet.']);
            }
        }

        return [
            'service_price' => round($base, 2),
            'rush_charge' => round($rushCharge, 2),
            'total_price' => round($base + $rushCharge, 2),
        ];
    }
}
