<?php

namespace App\Shipping;

/**
 * FASE 03: ShippingStrategyInterface
 *
 * ✅ PATRÓN: Strategy Pattern
 *
 * PROPÓSITO:
 * - Define el contrato para diferentes estrategias de envío
 * - Permite añadir nuevas estrategias sin modificar código existente (Open/Closed Principle)
 * - Hace testeable cada estrategia de forma aislada
 *
 * ANTES (Fase 02):
 * - If/else anidados en ShippingCalculatorService
 * - Difícil añadir nuevos tipos de envío
 *
 * DESPUÉS (Fase 03):
 * - Una clase por cada estrategia
 * - Fácil añadir nuevas estrategias (ej: DroneShipping, SameDayShipping)
 */
interface ShippingStrategyInterface
{
    /**
     * Calcula el costo de envío
     *
     * @param string $country Código del país (ES, FR, US, etc.)
     * @return float Costo del envío
     */
    public function calculate(string $country): float;

    /**
     * Obtiene el nombre de la estrategia
     *
     * @return string Nombre (ej: 'standard', 'express')
     */
    public function getName(): string;

    /**
     * Verifica si esta estrategia aplica para un país
     *
     * @param string $country Código del país
     * @return bool True si aplica
     */
    public function supports(string $country): bool;
}
