<?php

namespace App\Service;

/**
 * FASE 02: TaxCalculatorService
 *
 * ✅ MEJORA: Extrae el cálculo de impuestos del Controller
 *
 * ANTES (Controller):
 * - IVA 21% hardcoded en línea 162
 * - Lógica mezclada con otras responsabilidades
 *
 * DESPUÉS (Service):
 * - Responsabilidad única: calcular impuestos
 * - Testeable de forma aislada
 * - Fácil de cambiar (ej: diferentes tasas por país)
 *
 * NOTA: Por ahora mantiene el 21% hardcoded para que los tests sigan pasando.
 * En fases futuras se podría hacer configurable.
 */
class TaxCalculatorService
{
    /**
     * Tasa de IVA por defecto (21%)
     * TODO: En futuras fases, hacer esto configurable por país
     */
    private const DEFAULT_TAX_RATE = 0.21;

    /**
     * Calcula el impuesto (IVA) sobre un subtotal
     *
     * @param float $subtotal Subtotal sobre el que calcular el impuesto
     * @return float Monto del impuesto calculado
     */
    public function calculate(float $subtotal): float
    {
        return $subtotal * self::DEFAULT_TAX_RATE;
    }

    /**
     * Obtiene la tasa de impuesto actual
     *
     * @return float Tasa de impuesto (0.21 = 21%)
     */
    public function getTaxRate(): float
    {
        return self::DEFAULT_TAX_RATE;
    }
}
