<?php

namespace App\DTO;

/**
 * FASE 04: UserDTO - Data Transfer Object para usuarios
 *
 * ✅ VENTAJAS:
 * - No expone información sensible (passwords, tokens, etc.)
 * - Solo datos relevantes para el contexto
 * - Facilita serialización/deserialización
 */
readonly class UserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $country
    ) {
    }

    /**
     * Crea un DTO desde un array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            email: $data['email'],
            country: $data['country']
        );
    }

    /**
     * Convierte el DTO a array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'country' => $this->country,
        ];
    }
}
