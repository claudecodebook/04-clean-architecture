<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * FASE 03: UserRepository
 *
 * ✅ PATRÓN: Repository Pattern
 *
 * Encapsula la lógica de acceso a datos de User
 */
class UserRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Encuentra un usuario por ID
     *
     * @param int $id
     * @return User|null
     */
    public function find(int $id): ?User
    {
        return $this->entityManager->getRepository(User::class)->find($id);
    }

    /**
     * Encuentra un usuario por email
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        return $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => $email]);
    }

    /**
     * Guarda un usuario
     *
     * @param User $user
     * @param bool $flush
     */
    public function save(User $user, bool $flush = true): void
    {
        $this->entityManager->persist($user);

        if ($flush) {
            $this->entityManager->flush();
        }
    }

    /**
     * Encuentra usuarios por país
     *
     * @param string $country
     * @return array<User>
     */
    public function findByCountry(string $country): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.country = :country')
            ->setParameter('country', $country)
            ->orderBy('u.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
