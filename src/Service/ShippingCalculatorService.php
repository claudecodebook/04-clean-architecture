<?php

namespace App\Service;

use App\Shipping\ShippingStrategyFactory;

/**
 * FASE 03: ShippingCalculatorService (REFACTORIZADO)
 *
 * ✅ MEJORA: Ahora usa Strategy Pattern
 *
 * ANTES (Fase 02):
 * - If/else anidados con las 6 combinaciones hardcoded
 * - Difícil añadir nuevos tipos de envío
 *
 * DESPUÉS (Fase 03):
 * - Delega a estrategias específicas
 * - Fácil añadir nuevos tipos (solo crear nueva Strategy)
 * - Código más limpio y mantenible
 */
class ShippingCalculatorService
{
    public function __construct(
        private ShippingStrategyFactory $strategyFactory
    ) {
    }

    /**
     * Calcula el costo de envío usando Strategy Pattern
     *
     * @param string $country Código del país
     * @param string $shippingType Tipo: 'standard' o 'express'
     * @return float Costo del envío
     * @throws \InvalidArgumentException Si el tipo no es válido
     */
    public function calculate(string $country, string $shippingType): float
    {
        // Obtener la estrategia apropiada mediante Factory
        $strategy = $this->strategyFactory->create($shippingType);

        // Delegar el cálculo a la estrategia
        return $strategy->calculate($country);
    }

    /**
     * Verifica si un tipo de envío es válido
     *
     * @param string $shippingType Tipo a verificar
     * @return bool True si es válido
     */
    public function isValidShippingType(string $shippingType): bool
    {
        return $this->strategyFactory->isValidType($shippingType);
    }
}

