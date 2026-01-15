<?php

namespace App\Shipping;

/**
 * FASE 03: ShippingStrategyFactory
 *
 * ✅ PATRÓN: Factory Pattern + Strategy Pattern
 *
 * PROPÓSITO:
 * - Selecciona la estrategia de envío apropiada según el tipo
 * - Centraliza la creación de estrategias
 * - Fácil añadir nuevas estrategias
 *
 * EJEMPLO DE EXTENSIÓN:
 * ```php
 * // Añadir nueva estrategia es simple:
 * case 'same_day':
 *     return new SameDayShippingStrategy();
 * ```
 */
class ShippingStrategyFactory
{
    /**
     * Crea la estrategia de envío apropiada
     *
     * @param string $shippingType Tipo: 'standard' o 'express'
     * @return ShippingStrategyInterface
     * @throws \InvalidArgumentException Si el tipo no es válido
     */
    public function create(string $shippingType): ShippingStrategyInterface
    {
        return match ($shippingType) {
            'standard' => new StandardShippingStrategy(),
            'express' => new ExpressShippingStrategy(),
            default => throw new \RuntimeException(
                "Invalid shipping_type. Use: standard or express"
            ),
        };
    }

    /**
     * Obtiene todas las estrategias disponibles
     *
     * @return array<ShippingStrategyInterface>
     */
    public function getAllStrategies(): array
    {
        return [
            new StandardShippingStrategy(),
            new ExpressShippingStrategy(),
        ];
    }

    /**
     * Verifica si un tipo de envío es válido
     *
     * @param string $shippingType Tipo a verificar
     * @return bool
     */
    public function isValidType(string $shippingType): bool
    {
        return in_array($shippingType, ['standard', 'express']);
    }
}
