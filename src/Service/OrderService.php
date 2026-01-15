<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Event\OrderCancelledEvent;
use App\Event\OrderCreatedEvent;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * FASE 03: OrderService (REFACTORIZADO)
 *
 * ✅ MEJORA: Ahora usa Repository Pattern y Observer Pattern
 *
 * ANTES (Fase 02):
 * - Usaba EntityManager directamente
 * - Sin eventos para notificar acciones importantes
 *
 * DESPUÉS (Fase 03):
 * - Usa Repositories para acceso a datos (más expresivo)
 * - Dispara eventos cuando se crean/cancelan pedidos
 * - Mejor separación de responsabilidades
 * - Más fácil de testear con mocks
 */
class OrderService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private ProductRepository $productRepository,
        private TaxCalculatorService $taxCalculator,
        private ShippingCalculatorService $shippingCalculator,
        private DiscountCalculatorService $discountCalculator,
        private StockService $stockService,
        private EventDispatcherInterface $eventDispatcher
    ) {
    }

    /**
     * Crea un nuevo pedido
     *
     * @param User $user Usuario que realiza el pedido
     * @param array $itemsData Array de items: [['product_id' => X, 'quantity' => Y], ...]
     * @param string $shippingType Tipo de envío: 'standard' o 'express'
     * @return Order Pedido creado
     * @throws \RuntimeException Si hay problemas de stock o validación
     */
    public function createOrder(User $user, array $itemsData, string $shippingType): Order
    {
        // Crear la orden
        $order = new Order();
        $order->setUser($user);

        // Procesar items y calcular subtotal
        $subtotal = 0;
        $totalItems = 0;

        foreach ($itemsData as $itemData) {
            // Usar ProductRepository en lugar de EntityManager
            $product = $this->productRepository->find($itemData['product_id']);

            if (!$product) {
                throw new \RuntimeException("Product {$itemData['product_id']} not found");
            }

            $quantity = $itemData['quantity'];

            // Validar stock ANTES de reservar
            if (!$this->stockService->hasStock($product, $quantity)) {
                throw new \RuntimeException("Insufficient stock for product {$product->getName()}");
            }

            // Crear order item
            $price = (float) $product->getPrice();
            $itemTotal = $price * $quantity;

            $orderItem = new OrderItem();
            $orderItem->setProduct($product);
            $orderItem->setQuantity($quantity);
            $orderItem->setPrice(number_format($price, 2, '.', ''));
            $orderItem->setTotal(number_format($itemTotal, 2, '.', ''));

            $order->addItem($orderItem);

            $subtotal += $itemTotal;
            $totalItems += $quantity;

            // Reservar stock
            $this->stockService->reserve($product, $quantity);
        }

        // Aplicar descuento por volumen
        $subtotalAfterDiscount = $this->discountCalculator->applyDiscount($subtotal, $totalItems);
        $order->setSubtotal(number_format($subtotalAfterDiscount, 2, '.', ''));

        // Calcular impuestos (sobre subtotal CON descuento)
        $tax = $this->taxCalculator->calculate($subtotalAfterDiscount);
        $order->setTax(number_format($tax, 2, '.', ''));

        // Calcular envío
        $shippingCost = $this->shippingCalculator->calculate($user->getCountry(), $shippingType);
        $order->setShipping(number_format($shippingCost, 2, '.', ''));

        // Calcular total
        $total = $subtotalAfterDiscount + $tax + $shippingCost;
        $order->setTotal(number_format($total, 2, '.', ''));

        // Persistir usando OrderRepository
        $this->orderRepository->save($order);

        // Disparar evento (Observer Pattern)
        $this->eventDispatcher->dispatch(new OrderCreatedEvent($order), OrderCreatedEvent::NAME);

        return $order;
    }

    /**
     * Cancela un pedido y restaura el stock
     *
     * @param Order $order Pedido a cancelar
     * @throws \RuntimeException Si el pedido no se puede cancelar
     */
    public function cancelOrder(Order $order): void
    {
        // Validar que se puede cancelar
        if ($order->getStatus() === 'cancelled') {
            throw new \RuntimeException('Order is already cancelled');
        }

        if (in_array($order->getStatus(), ['shipped', 'delivered'])) {
            throw new \RuntimeException('Cannot cancel order that is already shipped or delivered');
        }

        // Restaurar stock de todos los items
        foreach ($order->getItems() as $item) {
            $this->stockService->restore($item->getProduct(), $item->getQuantity());
        }

        // Marcar como cancelado
        $order->setStatus('cancelled');

        // Persistir usando OrderRepository
        $this->orderRepository->save($order);

        // Disparar evento (Observer Pattern)
        $this->eventDispatcher->dispatch(new OrderCancelledEvent($order), OrderCancelledEvent::NAME);
    }

    /**
     * Obtiene un pedido por ID
     *
     * @param int $orderId ID del pedido
     * @return Order|null
     */
    public function getOrder(int $orderId): ?Order
    {
        // Usar OrderRepository en lugar de EntityManager
        return $this->orderRepository->find($orderId);
    }
}
