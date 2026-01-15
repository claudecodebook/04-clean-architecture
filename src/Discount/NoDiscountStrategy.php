<?php

namespace App\Discount;

/**
 * FASE 03: NoDiscountStrategy
 *
 * ✅ PATRÓN: Strategy Pattern + Null Object Pattern
 *
 * Estrategia que no aplica descuento alguno.
 * Útil como default o cuando no hay descuentos activos.
 */
class NoDiscountStrategy implements DiscountStrategyInterface
{
    public function calculate(float $subtotal, int $totalItems): float
    {
        return 0;
    }

    public function applies(float $subtotal, int $totalItems): bool
    {
        return false;
    }

    public function getName(): string
    {
        return 'no_discount';
    }
}
