<?php

namespace App\Event;

use App\Entity\Order;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * FASE 03: OrderCancelledEvent
 *
 * ✅ PATRÓN: Observer Pattern (Event)
 *
 * PROPÓSITO:
 * - Se dispara cuando se cancela un pedido
 * - Permite a múltiples listeners reaccionar al evento
 *
 * EJEMPLO DE LISTENERS:
 * - SendCancellationEmail
 * - RefundPayment
 * - UpdateInventoryReports
 * - LogOrderCancellation
 */
class OrderCancelledEvent extends Event
{
    public const NAME = 'order.cancelled';

    public function __construct(
        private Order $order
    ) {
    }

    public function getOrder(): Order
    {
        return $this->order;
    }
}
