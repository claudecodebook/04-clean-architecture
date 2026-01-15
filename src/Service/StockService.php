<?php

namespace App\Service;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;

/**
 * FASE 02: StockService
 *
 * ✅ MEJORA: Extrae la gestión de inventario del Controller
 *
 * ANTES (Controller):
 * - Actualización de stock mezclada en líneas 131-134
 * - Validación de stock en líneas 106-113
 * - Restauración de stock en líneas 318-322
 * - Lógica repetida y dispersa
 *
 * DESPUÉS (Service):
 * - Responsabilidad única: gestionar inventario
 * - Métodos claros: reserve(), restore(), hasStock()
 * - Testeable de forma aislada
 */
class StockService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Verifica si hay suficiente stock de un producto
     *
     * @param Product $product Producto a verificar
     * @param int $quantity Cantidad requerida
     * @return bool True si hay stock suficiente
     */
    public function hasStock(Product $product, int $quantity): bool
    {
        return $product->getStock() >= $quantity;
    }

    /**
     * Reserva (reduce) stock de un producto
     *
     * @param Product $product Producto del que reservar stock
     * @param int $quantity Cantidad a reservar
     * @throws \RuntimeException Si no hay stock suficiente
     */
    public function reserve(Product $product, int $quantity): void
    {
        if (!$this->hasStock($product, $quantity)) {
            throw new \RuntimeException(
                sprintf(
                    'Insufficient stock for product %s. Available: %d, Requested: %d',
                    $product->getName(),
                    $product->getStock(),
                    $quantity
                )
            );
        }

        $newStock = $product->getStock() - $quantity;
        $product->setStock($newStock);

        $this->entityManager->persist($product);
    }

    /**
     * Restaura (incrementa) stock de un producto
     *
     * Usado cuando se cancela un pedido
     *
     * @param Product $product Producto al que restaurar stock
     * @param int $quantity Cantidad a restaurar
     */
    public function restore(Product $product, int $quantity): void
    {
        $newStock = $product->getStock() + $quantity;
        $product->setStock($newStock);

        $this->entityManager->persist($product);
    }

    /**
     * Reserva stock para múltiples productos de una vez
     *
     * @param array $items Array de ['product' => Product, 'quantity' => int]
     * @throws \RuntimeException Si algún producto no tiene stock suficiente
     */
    public function reserveMultiple(array $items): void
    {
        // Primero validar que todos tienen stock
        foreach ($items as $item) {
            if (!$this->hasStock($item['product'], $item['quantity'])) {
                throw new \RuntimeException(
                    sprintf(
                        'Insufficient stock for product %s',
                        $item['product']->getName()
                    )
                );
            }
        }

        // Si todos tienen stock, reservar
        foreach ($items as $item) {
            $this->reserve($item['product'], $item['quantity']);
        }
    }
}
