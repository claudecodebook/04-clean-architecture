<?php

namespace App\DTO;

/**
 * FASE 04: OrderItemRequest - DTO para solicitud de item de pedido
 *
 * ✅ VENTAJAS:
 * - Valida estructura de cada item
 * - Tipo seguro
 * - Facilita validaciones adicionales
 */
readonly class OrderItemRequest
{
    public function __construct(
        public int $productId,
        public int $quantity
    ) {
    }

    /**
     * Crea un DTO desde un array
     *
     * @throws \InvalidArgumentException Si faltan campos requeridos
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['product_id']) || !isset($data['quantity'])) {
            throw new \InvalidArgumentException('Each item must have product_id and quantity');
        }

        $quantity = (int) $data['quantity'];
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than 0');
        }

        return new self(
            productId: (int) $data['product_id'],
            quantity: $quantity
        );
    }

    /**
     * Convierte a array para compatibilidad
     */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
        ];
    }
}
