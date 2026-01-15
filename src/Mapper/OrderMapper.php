<?php

namespace App\Mapper;

use App\DTO\OrderDTO;
use App\DTO\OrderItemDTO;
use App\DTO\UserDTO;
use App\Entity\Order;
use App\Entity\OrderItem;

/**
 * FASE 04: OrderMapper - Mapper para convertir entidades a DTOs
 *
 * ✅ VENTAJAS:
 * - Elimina duplicación de código de mapeo
 * - Centraliza la lógica de transformación Entity -> DTO
 * - Fácil de testear independientemente
 * - Single Responsibility: solo se encarga de mapear
 * - Facilita cambios en la estructura de DTOs
 */
class OrderMapper
{
    /**
     * Mapea una entidad Order a OrderDTO
     */
    public function toDTO(Order $order): OrderDTO
    {
        $user = $order->getUser();

        $userDTO = new UserDTO(
            id: $user->getId(),
            name: $user->getName(),
            email: $user->getEmail(),
            country: $user->getCountry()
        );

        $itemsDTO = array_map(
            fn(OrderItem $item) => $this->orderItemToDTO($item),
            $order->getItems()->toArray()
        );

        return new OrderDTO(
            id: $order->getId(),
            user: $userDTO,
            items: $itemsDTO,
            subtotal: $order->getSubtotal(),
            tax: $order->getTax(),
            shipping: $order->getShipping(),
            total: $order->getTotal(),
            status: $order->getStatus(),
            createdAt: $order->getCreatedAt()->format('Y-m-d H:i:s')
        );
    }

    /**
     * Mapea un OrderItem a OrderItemDTO
     */
    private function orderItemToDTO(OrderItem $item): OrderItemDTO
    {
        return new OrderItemDTO(
            id: $item->getId(),
            productId: $item->getProduct()->getId(),
            productName: $item->getProduct()->getName(),
            quantity: $item->getQuantity(),
            price: $item->getPrice(),
            total: $item->getTotal()
        );
    }
}
