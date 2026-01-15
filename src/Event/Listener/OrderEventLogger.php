<?php

namespace App\Event\Listener;

use App\Event\OrderCancelledEvent;
use App\Event\OrderCreatedEvent;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * FASE 03: OrderEventLogger
 *
 * ✅ PATRÓN: Observer Pattern (Listener/Observer)
 *
 * PROPÓSITO:
 * - Escucha eventos de pedidos y los registra en logs
 * - Ejemplo de cómo los listeners reaccionan a eventos
 *
 * NOTA: En esta fase usa NullLogger para no requerir configuración.
 * En producción se usaría un logger real (Monolog, etc.)
 */
#[AsEventListener(event: OrderCreatedEvent::class)]
#[AsEventListener(event: OrderCancelledEvent::class)]
class OrderEventLogger
{
    private LoggerInterface $logger;

    public function __construct(?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Maneja el evento de pedido creado
     */
    public function __invoke(OrderCreatedEvent|OrderCancelledEvent $event): void
    {
        if ($event instanceof OrderCreatedEvent) {
            $this->onOrderCreated($event);
        } elseif ($event instanceof OrderCancelledEvent) {
            $this->onOrderCancelled($event);
        }
    }

    private function onOrderCreated(OrderCreatedEvent $event): void
    {
        $order = $event->getOrder();

        $this->logger->info('Order created', [
            'order_id' => $order->getId(),
            'user_id' => $order->getUser()->getId(),
            'total' => $order->getTotal(),
            'status' => $order->getStatus(),
        ]);
    }

    private function onOrderCancelled(OrderCancelledEvent $event): void
    {
        $order = $event->getOrder();

        $this->logger->info('Order cancelled', [
            'order_id' => $order->getId(),
            'user_id' => $order->getUser()->getId(),
            'total' => $order->getTotal(),
        ]);
    }
}
