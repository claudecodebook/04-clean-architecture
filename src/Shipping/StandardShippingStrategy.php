<?php

namespace App\Shipping;

/**
 * FASE 03: StandardShippingStrategy
 *
 * ✅ PATRÓN: Strategy Pattern (Implementación concreta)
 *
 * Estrategia de envío estándar con costos por región:
 * - España: 5€
 * - Europa: 10€
 * - Internacional: 25€
 */
class StandardShippingStrategy implements ShippingStrategyInterface
{
    private const EUROPEAN_COUNTRIES = ['FR', 'PT', 'IT', 'DE', 'BE', 'NL'];

    private const COST_SPAIN = 5.00;
    private const COST_EUROPE = 10.00;
    private const COST_INTERNATIONAL = 25.00;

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
        return 'standard';
    }

    public function supports(string $country): bool
    {
        // Esta estrategia soporta todos los países
        return true;
    }
}
