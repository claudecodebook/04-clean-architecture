<?php

namespace App\Discount;

/**
 * FASE 03: VolumeDiscountStrategy
 *
 * ✅ PATRÓN: Strategy Pattern (Implementación concreta)
 *
 * Descuento por volumen:
 * - Si items > 10 → 10% de descuento
 * - Sino → Sin descuento
 */
class VolumeDiscountStrategy implements DiscountStrategyInterface
{
    private const THRESHOLD = 10;
    private const DISCOUNT_RATE = 0.10; // 10%

    public function calculate(float $subtotal, int $totalItems): float
    {
        if (!$this->applies($subtotal, $totalItems)) {
            return 0;
        }

        return $subtotal * self::DISCOUNT_RATE;
    }

    public function applies(float $subtotal, int $totalItems): bool
    {
        return $totalItems > self::THRESHOLD;
    }

    public function getName(): string
    {
        return 'volume_discount';
    }

    /**
     * Obtiene el umbral de items para el descuento
     *
     * @return int
     */
    public function getThreshold(): int
    {
        return self::THRESHOLD;
    }

    /**
     * Obtiene la tasa de descuento
     *
     * @return float
     */
    public function getDiscountRate(): float
    {
        return self::DISCOUNT_RATE;
    }
}
