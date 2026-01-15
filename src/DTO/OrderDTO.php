<?php

namespace App\DTO;

/**
 * FASE 04: OrderDTO - Data Transfer Object para pedidos
 *
 * ✅ VENTAJAS:
 * - Representa el contrato de la API claramente
 * - Desacopla entidades del dominio de la presentación
 * - Facilita versionado de API (OrderDTOv2, etc.)
 * - Simplifica testing de respuestas
 */
readonly class OrderDTO
{
    /**
     * @param OrderItemDTO[] $items
     */
    public function __construct(
        public int $id,
        public UserDTO $user,
        public array $items,
        public string $subtotal,
        public string $tax,
        public string $shipping,
        public string $total,
        public string $status,
        public string $createdAt
    ) {
    }

    /**
     * Crea un DTO desde un array
     */
    public static function fromArray(array $data): self
    {
        $items = array_map(
            fn(array $itemData) => OrderItemDTO::fromArray($itemData),
            $data['items']
        );

        return new self(
            id: $data['id'],
            user: UserDTO::fromArray($data['user']),
            items: $items,
            subtotal: $data['subtotal'],
            tax: $data['tax'],
            shipping: $data['shipping'],
            total: $data['total'],
            status: $data['status'],
            createdAt: $data['created_at']
        );
    }

    /**
     * Convierte el DTO a array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user->toArray(),
            'items' => array_map(fn(OrderItemDTO $item) => $item->toArray(), $this->items),
            'subtotal' => $this->subtotal,
            'tax' => $this->tax,
            'shipping' => $this->shipping,
            'total' => $this->total,
            'status' => $this->status,
            'created_at' => $this->createdAt,
        ];
    }
}
