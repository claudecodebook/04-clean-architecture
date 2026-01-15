<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * FASE 03: OrderRepository
 *
 * ✅ PATRÓN: Repository Pattern
 *
 * PROPÓSITO:
 * - Encapsula la lógica de acceso a datos de Order
 * - Proporciona métodos específicos del dominio
 * - Abstrae Doctrine del resto de la aplicación
 *
 * ANTES (Fase 02):
 * - Queries directas con $entityManager->getRepository(Order::class)
 * - Lógica de queries dispersa en services
 *
 * DESPUÉS (Fase 03):
 * - Queries centralizadas en el Repository
 * - Métodos expresivos: findActiveByUser(), findRecentOrders(), etc.
 */
class OrderRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Encuentra un pedido por ID
     *
     * @param int $id
     * @return Order|null
     */
    public function find(int $id): ?Order
    {
        return $this->entityManager->getRepository(Order::class)->find($id);
    }

    /**
     * Guarda un pedido
     *
     * @param Order $order
     * @param bool $flush Si debe hacer flush inmediatamente
     */
    public function save(Order $order, bool $flush = true): void
    {
        $this->entityManager->persist($order);

        if ($flush) {
            $this->entityManager->flush();
        }
    }

    /**
     * Encuentra pedidos activos de un usuario
     *
     * @param User $user
     * @return array<Order>
     */
    public function findActiveByUser(User $user): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->where('o.user = :user')
            ->andWhere('o.status NOT IN (:statuses)')
            ->setParameter('user', $user)
            ->setParameter('statuses', ['cancelled', 'delivered'])
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Encuentra pedidos recientes
     *
     * @param int $limit Cantidad máxima de resultados
     * @return array<Order>
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Cuenta pedidos por estado
     *
     * @param string $status
     * @return int
     */
    public function countByStatus(string $status): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from(Order::class, 'o')
            ->where('o.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
