<?php

namespace App\Event;

use App\Entity\Order;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * FASE 03: OrderCreatedEvent
 *
 * ✅ PATRÓN: Observer Pattern (Event)
 *
 * PROPÓSITO:
 * - Se dispara cuando se crea un nuevo pedido
 * - Permite a múltiples listeners reaccionar al evento
 * - Desacopla la lógica de "qué hacer después de crear un pedido"
 *
 * EJEMPLO DE LISTENERS:
 * - SendOrderConfirmationEmail
 * - NotifyWarehouse
 * - UpdateAnalytics
 * - LogOrderCreation
 */
class OrderCreatedEvent extends Event
{
    public const NAME = 'order.created';

    public function __construct(
        private Order $order
    ) {
    }

    public function getOrder(): Order
    {
        return $this->order;
    }
}
