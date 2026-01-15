<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;

/**
 * FASE 03: ProductRepository
 *
 * ✅ PATRÓN: Repository Pattern
 *
 * Encapsula la lógica de acceso a datos de Product
 */
class ProductRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Encuentra un producto por ID
     *
     * @param int $id
     * @return Product|null
     */
    public function find(int $id): ?Product
    {
        return $this->entityManager->getRepository(Product::class)->find($id);
    }

    /**
     * Encuentra múltiples productos por IDs
     *
     * @param array<int> $ids
     * @return array<Product>
     */
    public function findByIds(array $ids): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    /**
     * Guarda un producto
     *
     * @param Product $product
     * @param bool $flush
     */
    public function save(Product $product, bool $flush = true): void
    {
        $this->entityManager->persist($product);

        if ($flush) {
            $this->entityManager->flush();
        }
    }

    /**
     * Encuentra productos con stock bajo
     *
     * @param int $threshold Umbral de stock
     * @return array<Product>
     */
    public function findLowStock(int $threshold = 10): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->where('p.stock <= :threshold')
            ->setParameter('threshold', $threshold)
            ->orderBy('p.stock', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Encuentra productos por categoría
     *
     * @param string $category
     * @return array<Product>
     */
    public function findByCategory(string $category): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->where('p.category = :category')
            ->setParameter('category', $category)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
