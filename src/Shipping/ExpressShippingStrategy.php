<?php

namespace App\Shipping;

/**
 * FASE 03: ExpressShippingStrategy
 *
 * ✅ PATRÓN: Strategy Pattern (Implementación concreta)
 *
 * Estrategia de envío express con costos por región:
 * - España: 15€
 * - Europa: 25€
 * - Internacional: 50€
 */
class ExpressShippingStrategy implements ShippingStrategyInterface
{
    private const EUROPEAN_COUNTRIES = ['FR', 'PT', 'IT', 'DE', 'BE', 'NL'];

    private const COST_SPAIN = 15.00;
    private const COST_EUROPE = 25.00;
    private const COST_INTERNATIONAL = 50.00;

    public function calculate(string $country): float
    {
        if ($country === 'ES') {
            return self::COST_SPAIN;
        }

        if (in_array($country, self::EUROPEAN_COUNTRIES)) {
            return self::COST_EUROPE;
        }

        return self::COST_INTERNATIONAL;
    }

    public function getName(): string
    {
        return 'express';
    }

    public function supports(string $country): bool
    {
        // Esta estrategia soporta todos los países
        return true;
    }
}
