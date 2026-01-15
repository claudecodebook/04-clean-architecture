<?php

namespace App\UseCase;

use App\DTO\OrderDTO;
use App\Event\OrderCancelledEvent;
use App\Mapper\OrderMapper;
use App\Repository\OrderRepository;
use App\Service\StockService;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * FASE 04: CancelOrderUseCase - Caso de uso para cancelar pedidos
 *
 * ✅ VENTAJAS:
 * - Encapsula lógica de cancelación
 * - Maneja restauración de stock
 * - Dispara eventos apropiados
 * - Retorna DTO consistente
 */
class CancelOrderUseCase
{
    public function __construct(
        private OrderRepository $orderRepository,
        private StockService $stockService,
        private EventDispatcherInterface $eventDispatcher,
        private OrderMapper $orderMapper
    ) {
    }

    /**
     * Ejecuta el caso de uso de cancelar pedido
     *
     * @param int $orderId ID del pedido a cancelar
     * @return OrderDTO DTO del pedido cancelado
     * @throws \RuntimeException Si el pedido no existe o no se puede cancelar
     */
    public function execute(int $orderId): OrderDTO
    {
        // 1. Obtener pedido
        $order = $this->orderRepository->find($orderId);

        if (!$order) {
            throw new \RuntimeException('Order not found');
        }

        // 2. Validar que se puede cancelar
        if ($order->getStatus() === 'cancelled') {
            throw new \RuntimeException('Order is already cancelled');
        }

        if (in_array($order->getStatus(), ['shipped', 'delivered'])) {
            throw new \RuntimeException('Cannot cancel order that is already shipped or delivered');
        }

        // 3. Restaurar stock de todos los items
        foreach ($order->getItems() as $item) {
            $this->stockService->restore($item->getProduct(), $item->getQuantity());
        }

        // 4. Marcar como cancelado
        $order->setStatus('cancelled');

        // 5. Persistir
        $this->orderRepository->save($order);

        // 6. Disparar evento
        $this->eventDispatcher->dispatch(
            new OrderCancelledEvent($order),
            OrderCancelledEvent::NAME
        );

        // 7. Retornar DTO
        return $this->orderMapper->toDTO($order);
    }
}
