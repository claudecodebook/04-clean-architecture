<?php

namespace App\UseCase;

use App\DTO\OrderDTO;
use App\Mapper\OrderMapper;
use App\Repository\OrderRepository;

/**
 * FASE 04: GetOrderUseCase - Caso de uso para obtener un pedido
 *
 * ✅ VENTAJAS:
 * - Responsabilidad única: obtener y transformar pedido
 * - Retorna DTO en lugar de entidad
 * - Fácil de testear
 * - Desacopla presentación de dominio
 */
class GetOrderUseCase
{
    public function __construct(
        private OrderRepository $orderRepository,
        private OrderMapper $orderMapper
    ) {
    }

    /**
     * Ejecuta el caso de uso de obtener pedido
     *
     * @param int $orderId ID del pedido
     * @return OrderDTO|null DTO del pedido o null si no existe
     */
    public function execute(int $orderId): ?OrderDTO
    {
        $order = $this->orderRepository->find($orderId);

        if (!$order) {
            return null;
        }

        return $this->orderMapper->toDTO($order);
    }
}
