<?php

namespace App\Service;

use App\Discount\VolumeDiscountStrategy;

/**
 * FASE 03: DiscountCalculatorService (REFACTORIZADO)
 *
 * ✅ MEJORA: Ahora usa Strategy Pattern
 *
 * ANTES (Fase 02):
 * - Lógica de descuento hardcoded en el service
 * - Difícil añadir nuevos tipos de descuento
 *
 * DESPUÉS (Fase 03):
 * - Delega a estrategias específicas
 * - Fácil añadir nuevos tipos (cupones, descuentos estacionales, etc.)
 * - Código más limpio y extensible
 */
class DiscountCalculatorService
{
    public function __construct(
        private VolumeDiscountStrategy $volumeDiscountStrategy
    ) {
    }

    /**
     * Calcula el descuento por volumen basado en cantidad de items
     *
     * @param float $subtotal Subtotal antes del descuento
     * @param int $totalItems Cantidad total de items en el pedido
     * @return float Monto del descuento a aplicar (0 si no aplica)
     */
    public function calculateVolumeDiscount(float $subtotal, int $totalItems): float
    {
        return $this->volumeDiscountStrategy->calculate($subtotal, $totalItems);
    }

    /**
     * Calcula el subtotal después de aplicar descuentos
     *
     * @param float $subtotal Subtotal original
     * @param int $totalItems Cantidad total de items
     * @return float Subtotal después del descuento
     */
    public function applyDiscount(float $subtotal, int $totalItems): float
    {
        $discount = $this->calculateVolumeDiscount($subtotal, $totalItems);
        return $subtotal - $discount;
    }

    /**
     * Verifica si se debe aplicar descuento por volumen
     *
     * @param int $totalItems Cantidad total de items
     * @return bool True si aplica descuento
     */
    public function shouldApplyVolumeDiscount(int $totalItems): bool
    {
        return $this->volumeDiscountStrategy->applies(0, $totalItems);
    }

    /**
     * Obtiene el umbral para descuento por volumen
     *
     * @return int Cantidad mínima de items
     */
    public function getVolumeDiscountThreshold(): int
    {
        return $this->volumeDiscountStrategy->getThreshold();
    }

    /**
     * Obtiene la tasa de descuento por volumen
     *
     * @return float Tasa de descuento (0.10 = 10%)
     */
    public function getVolumeDiscountRate(): float
    {
        return $this->volumeDiscountStrategy->getDiscountRate();
    }
}
