<?php

namespace App\DTO;

/**
 * FASE 04: OrderItemDTO - Data Transfer Object para items de pedido
 *
 * ✅ VENTAJAS:
 * - Desacopla la capa de presentación de las entidades
 * - Solo expone los datos necesarios
 * - Facilita cambios en el modelo de dominio sin afectar API
 * - Inmutable y sin lógica de negocio
 */
readonly class OrderItemDTO
{
    public function __construct(
        public int $id,
        public int $productId,
        public string $productName,
        public int $quantity,
        public string $price,
        public string $total
    ) {
    }

    /**
     * Crea un DTO desde un array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            productId: $data['product_id'],
            productName: $data['product_name'],
            quantity: $data['quantity'],
            price: $data['price'],
            total: $data['total']
        );
    }

    /**
     * Convierte el DTO a array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->productId,
            'product_name' => $this->productName,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'total' => $this->total,
        ];
    }
}
