<?php

namespace App\DTO;

/**
 * FASE 04: CreateOrderRequest - DTO para solicitud de creación de pedido
 *
 * ✅ VENTAJAS:
 * - Valida y encapsula datos de entrada
 * - Separa validación de lógica de negocio
 * - Tipo seguro para parámetros de Use Cases
 * - Facilita testing con datos de prueba
 */
readonly class CreateOrderRequest
{
    /**
     * @param OrderItemRequest[] $items
     */
    public function __construct(
        public int $userId,
        public string $shippingType,
        public array $items
    ) {
    }

    /**
     * Crea un DTO desde un array (típicamente desde Request JSON)
     *
     * @throws \InvalidArgumentException Si faltan campos requeridos
     */
    public static function fromArray(array $data): self
    {
        // Validación básica
        if (!isset($data['user_id'])) {
            throw new \InvalidArgumentException('user_id is required');
        }

        if (!isset($data['shipping_type'])) {
            throw new \InvalidArgumentException('shipping_type is required');
        }

        if (!isset($data['items']) || !is_array($data['items']) || empty($data['items'])) {
            throw new \InvalidArgumentException('items array is required');
        }

        // Convertir items
        $items = array_map(
            fn(array $itemData) => OrderItemRequest::fromArray($itemData),
            $data['items']
        );

        return new self(
            userId: (int) $data['user_id'],
            shippingType: $data['shipping_type'],
            items: $items
        );
    }

    /**
     * Convierte a array para compatibilidad
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'shipping_type' => $this->shippingType,
            'items' => array_map(fn(OrderItemRequest $item) => $item->toArray(), $this->items),
        ];
    }
}
