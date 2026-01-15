<?php

namespace App\Discount;

/**
 * FASE 03: DiscountStrategyInterface
 *
 * ✅ PATRÓN: Strategy Pattern
 *
 * PROPÓSITO:
 * - Define el contrato para diferentes estrategias de descuento
 * - Permite añadir nuevas reglas de descuento sin modificar código existente
 * - Hace testeable cada estrategia de forma aislada
 *
 * EJEMPLOS DE FUTURAS ESTRATEGIAS:
 * - FirstTimeBuyerDiscount (10% para nuevos clientes)
 * - SeasonalDiscount (descuentos por temporada)
 * - CouponDiscount (códigos de descuento)
 * - LoyaltyDiscount (descuento por fidelidad)
 */
interface DiscountStrategyInterface
{
    /**
     * Calcula el descuento a aplicar
     *
     * @param float $subtotal Subtotal antes del descuento
     * @param int $totalItems Cantidad total de items
     * @return float Monto del descuento
     */
    public function calculate(float $subtotal, int $totalItems): float;

    /**
     * Verifica si este descuento aplica
     *
     * @param float $subtotal Subtotal del pedido
     * @param int $totalItems Cantidad de items
     * @return bool True si aplica el descuento
     */
    public function applies(float $subtotal, int $totalItems): bool;

    /**
     * Obtiene el nombre de la estrategia
     *
     * @return string Nombre del descuento
     */
    public function getName(): string;
}
