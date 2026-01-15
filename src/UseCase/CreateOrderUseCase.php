<?php

namespace App\UseCase;

use App\DTO\CreateOrderRequest;
use App\DTO\OrderDTO;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Event\OrderCreatedEvent;
use App\Mapper\OrderMapper;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Service\DiscountCalculatorService;
use App\Service\ShippingCalculatorService;
use App\Service\StockService;
use App\Service\TaxCalculatorService;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * FASE 04: CreateOrderUseCase - Caso de uso para crear pedidos
 *
 * ✅ VENTAJAS:
 * - Encapsula toda la lógica del caso de uso "Crear Pedido"
 * - Desacopla el Controller de la lógica de negocio
 * - Entrada y salida mediante DTOs (tipo seguro)
 * - Fácil de testear de forma aislada
 * - Un solo punto de verdad para esta operación
 *
 * ANTES (OrderService): Método general con múltiples responsabilidades
 * DESPUÉS (UseCase): Caso de uso específico con responsabilidad única
 */
class CreateOrderUseCase
{
    public function __construct(
        private UserRepository $userRepository,
        private ProductRepository $productRepository,
        private OrderRepository $orderRepository,
        private TaxCalculatorService $taxCalculator,
        private ShippingCalculatorService $shippingCalculator,
        private DiscountCalculatorService $discountCalculator,
        private StockService $stockService,
        private EventDispatcherInterface $eventDispatcher,
        private OrderMapper $orderMapper
    ) {
    }

    /**
     * Ejecuta el caso de uso de creación de pedido
     *
     * @param CreateOrderRequest $request Datos de la solicitud
     * @return OrderDTO DTO del pedido creado
     * @throws \RuntimeException Si hay errores de validación o negocio
     */
    public function execute(CreateOrderRequest $request): OrderDTO
    {
        // 1. Obtener usuario
        $user = $this->userRepository->find($request->userId);
        if (!$user) {
            throw new \RuntimeException('User not found');
        }

        // 2. Crear la orden
        $order = new Order();
        $order->setUser($user);

        // 3. Procesar items y calcular subtotal
        $subtotal = 0;
        $totalItems = 0;

        foreach ($request->items as $itemRequest) {
            $product = $this->productRepository->find($itemRequest->productId);

            if (!$product) {
                throw new \RuntimeException("Product {$itemRequest->productId} not found");
            }

            // Validar stock ANTES de reservar
            if (!$this->stockService->hasStock($product, $itemRequest->quantity)) {
                throw new \RuntimeException("Insufficient stock for product {$product->getName()}");
            }

            // Crear order item
            $price = (float) $product->getPrice();
            $itemTotal = $price * $itemRequest->quantity;

            $orderItem = new OrderItem();
            $orderItem->setProduct($product);
            $orderItem->setQuantity($itemRequest->quantity);
            $orderItem->setPrice(number_format($price, 2, '.', ''));
            $orderItem->setTotal(number_format($itemTotal, 2, '.', ''));

            $order->addItem($orderItem);

            $subtotal += $itemTotal;
            $totalItems += $itemRequest->quantity;

            // Reservar stock
            $this->stockService->reserve($product, $itemRequest->quantity);
        }

        // 4. Aplicar descuento por volumen
        $subtotalAfterDiscount = $this->discountCalculator->applyDiscount($subtotal, $totalItems);
        $order->setSubtotal(number_format($subtotalAfterDiscount, 2, '.', ''));

        // 5. Calcular impuestos (sobre subtotal CON descuento)
        $tax = $this->taxCalculator->calculate($subtotalAfterDiscount);
        $order->setTax(number_format($tax, 2, '.', ''));

        // 6. Calcular envío
        $shippingCost = $this->shippingCalculator->calculate($user->getCountry(), $request->shippingType);
        $order->setShipping(number_format($shippingCost, 2, '.', ''));

        // 7. Calcular total
        $total = $subtotalAfterDiscount + $tax + $shippingCost;
        $order->setTotal(number_format($total, 2, '.', ''));

        // 8. Persistir
        $this->orderRepository->save($order);

        // 9. Disparar evento
        $this->eventDispatcher->dispatch(
            new OrderCreatedEvent($order),
            OrderCreatedEvent::NAME
        );

        // 10. Retornar DTO
        return $this->orderMapper->toDTO($order);
    }
}
