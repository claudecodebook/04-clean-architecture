# FASE 04: Clean Architecture (Use Cases + DTOs)

## 📋 Resumen

En esta fase aplicamos **Clean Architecture** con enfoque en **Use Cases** y **DTOs (Data Transfer Objects)**:

1. **Use Cases** - Casos de uso específicos para cada operación
2. **DTOs** - Objetos de transferencia de datos para entrada/salida
3. **Mappers** - Transformación entre entidades y DTOs
4. **Validación en DTOs** - Validaciones centralizadas
5. **Controller Ultra-Delgado** - Solo transforma HTTP ↔ DTOs

**Resultado**: Arquitectura limpia, desacoplada y altamente testeable, manteniendo los **27 tests pasando** ✅

---

## 🎯 Objetivos Cumplidos

### ✅ Use Cases (Casos de Uso)

**Problema en Fase 03:**
- OrderService era un "god service" con múltiples responsabilidades
- Difícil de entender qué hace cada método
- Mezcla de lógica de orquestación con transformación de datos

**Solución en Fase 04:**
- Cada caso de uso en su propia clase
- Responsabilidad única por Use Case
- Entrada/Salida mediante DTOs
- Fácil de testear y mockear

### ✅ DTOs (Data Transfer Objects)

**Problema en Fase 03:**
- Controller devolvía arrays anónimos
- Entidades del dominio expuestas en la API
- Sin tipo-seguridad en las respuestas
- Validaciones dispersas en el Controller

**Solución en Fase 04:**
- DTOs para Request (entrada)
- DTOs para Response (salida)
- Validaciones centralizadas en DTOs
- Tipo-seguro y autocompletado en IDE

### ✅ Mapper Pattern

**Problema en Fase 03:**
- Código duplicado para transformar Entity → Array
- Lógica de formateo esparcida

**Solución en Fase 04:**
- Mapper dedicado para Entity → DTO
- Reutilizable en todos los Use Cases
- Fácil de testear independientemente

---

## 📁 Estructura Creada

```
src/
├── DTO/                           # Data Transfer Objects
│   ├── CreateOrderRequest.php         # Request para crear pedido
│   ├── OrderItemRequest.php           # Request para items
│   ├── OrderDTO.php                   # Response de pedido
│   ├── OrderItemDTO.php               # Response de item
│   └── UserDTO.php                    # Response de usuario
│
├── UseCase/                       # Casos de Uso
│   ├── CreateOrderUseCase.php         # Caso: Crear pedido
│   ├── GetOrderUseCase.php            # Caso: Obtener pedido
│   └── CancelOrderUseCase.php         # Caso: Cancelar pedido
│
├── Mapper/                        # Mappers Entity → DTO
│   └── OrderMapper.php                # Mapper para Order
│
└── Controller/                    # Controllers (refactorizados)
    └── OrderController.php            # Usa Use Cases y DTOs
```

---

## 🔍 Cambios Detallados

### 1️⃣ DTOs (Data Transfer Objects)

#### Request DTOs (Entrada)

**`src/DTO/CreateOrderRequest.php`**

```php
readonly class CreateOrderRequest
{
    public function __construct(
        public int $userId,
        public string $shippingType,
        public array $items  // OrderItemRequest[]
    ) {}

    public static function fromArray(array $data): self
    {
        // Validaciones integradas
        if (!isset($data['user_id'])) {
            throw new \InvalidArgumentException('user_id is required');
        }
        // ... más validaciones

        return new self(
            userId: (int) $data['user_id'],
            shippingType: $data['shipping_type'],
            items: array_map(
                fn($item) => OrderItemRequest::fromArray($item),
                $data['items']
            )
        );
    }
}
```

**Ventajas:**
- ✅ Validación centralizada
- ✅ Tipo-seguro
- ✅ Inmutable (readonly)
- ✅ Fácil de testear

**`src/DTO/OrderItemRequest.php`**

```php
readonly class OrderItemRequest
{
    public function __construct(
        public int $productId,
        public int $quantity
    ) {}

    public static function fromArray(array $data): self
    {
        // Validaciones
        if (!isset($data['product_id']) || !isset($data['quantity'])) {
            throw new \InvalidArgumentException('...');
        }

        if ($data['quantity'] <= 0) {
            throw new \InvalidArgumentException('Quantity must be > 0');
        }

        return new self(
            productId: (int) $data['product_id'],
            quantity: (int) $data['quantity']
        );
    }
}
```

#### Response DTOs (Salida)

**`src/DTO/OrderDTO.php`**

```php
readonly class OrderDTO
{
    public function __construct(
        public int $id,
        public UserDTO $user,
        public array $items,  // OrderItemDTO[]
        public string $subtotal,
        public string $tax,
        public string $shipping,
        public string $total,
        public string $status,
        public string $createdAt
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user->toArray(),
            'items' => array_map(
                fn(OrderItemDTO $item) => $item->toArray(),
                $this->items
            ),
            'subtotal' => $this->subtotal,
            'tax' => $this->tax,
            'shipping' => $this->shipping,
            'total' => $this->total,
            'status' => $this->status,
            'created_at' => $this->createdAt,
        ];
    }
}
```

**Ventajas:**
- ✅ Define el contrato de la API claramente
- ✅ Tipo-seguro (IDE autocompletado)
- ✅ Versionable (OrderDTOv2)
- ✅ Sin información sensible

**`src/DTO/OrderItemDTO.php`** y **`src/DTO/UserDTO.php`**

DTOs anidados para items y usuarios, siguiendo el mismo patrón.

---

### 2️⃣ Use Cases (Casos de Uso)

#### Archivo creado: `src/UseCase/CreateOrderUseCase.php`

**ANTES (Fase 03 - OrderService):**

```php
class OrderService
{
    // Múltiples responsabilidades
    public function createOrder(User $user, array $items, string $type): Order
    public function getOrder(int $id): ?Order
    public function cancelOrder(Order $order): void
}
```

**DESPUÉS (Fase 04 - Use Cases):**

```php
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
    ) {}

    public function execute(CreateOrderRequest $request): OrderDTO
    {
        // 1. Obtener usuario
        $user = $this->userRepository->find($request->userId);
        if (!$user) {
            throw new \RuntimeException('User not found');
        }

        // 2. Crear orden
        $order = new Order();
        $order->setUser($user);

        // 3. Procesar items y calcular subtotal
        $subtotal = 0;
        $totalItems = 0;

        foreach ($request->items as $itemRequest) {
            $product = $this->productRepository->find($itemRequest->productId);
            if (!$product) {
                throw new \RuntimeException("Product not found");
            }

            // Validar y reservar stock
            if (!$this->stockService->hasStock($product, $itemRequest->quantity)) {
                throw new \RuntimeException("Insufficient stock");
            }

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

            $this->stockService->reserve($product, $itemRequest->quantity);
        }

        // 4. Aplicar descuento
        $subtotalAfterDiscount = $this->discountCalculator->applyDiscount(
            $subtotal,
            $totalItems
        );
        $order->setSubtotal(number_format($subtotalAfterDiscount, 2, '.', ''));

        // 5. Calcular impuestos
        $tax = $this->taxCalculator->calculate($subtotalAfterDiscount);
        $order->setTax(number_format($tax, 2, '.', ''));

        // 6. Calcular envío
        $shippingCost = $this->shippingCalculator->calculate(
            $user->getCountry(),
            $request->shippingType
        );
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
```

**Beneficios:**
- ✅ Responsabilidad única: Crear pedido
- ✅ Entrada tipo-segura (CreateOrderRequest)
- ✅ Salida tipo-segura (OrderDTO)
- ✅ Fácil de testear con mocks
- ✅ Documenta el flujo completo

#### Archivos creados:

- **`GetOrderUseCase.php`** - Obtener pedido por ID
- **`CancelOrderUseCase.php`** - Cancelar pedido y restaurar stock

Cada Use Case sigue el mismo patrón:
```php
public function execute(/* params */): /* ReturnDTO */
{
    // Lógica del caso de uso
}
```

---

### 3️⃣ Mapper Pattern

#### Archivo creado: `src/Mapper/OrderMapper.php`

**Problema:**
Los tres Use Cases tenían código duplicado para convertir `Order` → `OrderDTO`

**Solución:**

```php
class OrderMapper
{
    public function toDTO(Order $order): OrderDTO
    {
        $user = $order->getUser();

        $userDTO = new UserDTO(
            id: $user->getId(),
            name: $user->getName(),
            email: $user->getEmail(),
            country: $user->getCountry()
        );

        $itemsDTO = array_map(
            fn(OrderItem $item) => $this->orderItemToDTO($item),
            $order->getItems()->toArray()
        );

        return new OrderDTO(
            id: $order->getId(),
            user: $userDTO,
            items: $itemsDTO,
            subtotal: $order->getSubtotal(),
            tax: $order->getTax(),
            shipping: $order->getShipping(),
            total: $order->getTotal(),
            status: $order->getStatus(),
            createdAt: $order->getCreatedAt()->format('Y-m-d H:i:s')
        );
    }

    private function orderItemToDTO(OrderItem $item): OrderItemDTO
    {
        return new OrderItemDTO(
            id: $item->getId(),
            productId: $item->getProduct()->getId(),
            productName: $item->getProduct()->getName(),
            quantity: $item->getQuantity(),
            price: $item->getPrice(),
            total: $item->getTotal()
        );
    }
}
```

**Beneficios:**
- ✅ DRY (Don't Repeat Yourself)
- ✅ Responsabilidad única: transformar
- ✅ Reutilizable en todos los Use Cases
- ✅ Fácil de testear

---

### 4️⃣ Controller Refactorizado

#### Archivo refactorizado: `src/Controller/OrderController.php`

**ANTES (Fase 03):**

```php
class OrderController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OrderService $orderService
    ) {}

    public function createOrder(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validaciones manuales
        if (!isset($data['user_id'])) { /* error */ }
        if (!isset($data['items'])) { /* error */ }
        // ... más validaciones ...

        // Buscar usuario manualmente
        $user = $this->entityManager->getRepository(User::class)
            ->find($data['user_id']);
        if (!$user) { /* error */ }

        try {
            $order = $this->orderService->createOrder(
                $user,
                $data['items'],
                $data['shipping_type']
            );

            return new JsonResponse(
                $this->formatOrderResponse($order),
                Response::HTTP_CREATED
            );
        } catch (\RuntimeException $e) {
            // Manejo de errores
        }
    }

    private function formatOrderResponse(Order $order): array
    {
        // ~30 líneas de código para formatear
    }
}
```

**DESPUÉS (Fase 04):**

```php
class OrderController
{
    public function __construct(
        private CreateOrderUseCase $createOrderUseCase,
        private GetOrderUseCase $getOrderUseCase,
        private CancelOrderUseCase $cancelOrderUseCase
    ) {}

    public function createOrder(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        try {
            // 1. Crear DTO (incluye validaciones)
            $createOrderRequest = CreateOrderRequest::fromArray($data);

            // 2. Ejecutar Use Case
            $orderDTO = $this->createOrderUseCase->execute($createOrderRequest);

            // 3. Retornar respuesta
            return new JsonResponse($orderDTO->toArray(), Response::HTTP_CREATED);

        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(
                ['error' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        } catch (\RuntimeException $e) {
            // Manejo de errores de negocio
        }
    }

    public function getOrder(int $id): JsonResponse
    {
        $orderDTO = $this->getOrderUseCase->execute($id);

        if (!$orderDTO) {
            return new JsonResponse(
                ['error' => 'Order not found'],
                Response::HTTP_NOT_FOUND
            );
        }

        return new JsonResponse($orderDTO->toArray());
    }

    public function cancelOrder(int $id): JsonResponse
    {
        try {
            $orderDTO = $this->cancelOrderUseCase->execute($id);

            $response = $orderDTO->toArray();
            $response['message'] = 'Order cancelled successfully';

            return new JsonResponse($response);

        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'not found')) {
                return new JsonResponse(
                    ['error' => $e->getMessage()],
                    Response::HTTP_NOT_FOUND
                );
            }

            return new JsonResponse(
                ['error' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }
}
```

**Comparación:**

| Aspecto | Fase 03 | Fase 04 |
|---------|---------|---------|
| **Líneas de código** | ~200 | ~120 |
| **Validaciones** | En Controller | En DTOs |
| **Dependencias** | EntityManager + OrderService | 3 Use Cases |
| **Respuestas** | Arrays anónimos | DTOs tipo-seguro |
| **Formateo** | Método privado 30 líneas | DTO.toArray() |
| **Acoplamiento** | Medio (conoce User, Order) | Muy bajo (solo DTOs) |

---

## 📊 Comparación: Fase 03 vs Fase 04

| Aspecto | Fase 03 | Fase 04 |
|---------|---------|---------|
| **Servicios** | OrderService (god service) | 3 Use Cases específicos |
| **Entrada** | Arrays sin validar | DTOs con validaciones |
| **Salida** | Arrays anónimos | DTOs tipo-seguro |
| **Validación** | En Controller | En DTOs |
| **Transformación** | En Controller | Mapper dedicado |
| **Controller LoC** | ~200 | ~120 |
| **Testabilidad** | Alta | Máxima |
| **Tipo-seguridad** | ❌ Arrays | ✅ DTOs |

---

## 🎓 Patrones Aplicados: Detalles

### Use Case Pattern

**Definición**: Encapsula la lógica de un caso de uso específico del negocio.

**Cuándo usar:**
- Cada operación del negocio es un caso de uso
- Entrada/Salida tipo-segura
- Lógica compleja que requiere orquestación

**Implementación en este proyecto:**
- `CreateOrderUseCase` - Crear pedido
- `GetOrderUseCase` - Obtener pedido
- `CancelOrderUseCase` - Cancelar pedido

**Ventajas:**
- Cada caso de uso es independiente
- Fácil de testear con mocks
- Documentación clara del flujo
- Reutilizable en CLI, API, eventos, etc.

### DTO Pattern

**Definición**: Objeto que transporta datos entre procesos sin lógica de negocio.

**Cuándo usar:**
- Separar capa de presentación de dominio
- Validar entrada de usuarios
- Definir contrato de API
- Evitar exponer entidades del dominio

**Implementación en este proyecto:**
- Request DTOs: `CreateOrderRequest`, `OrderItemRequest`
- Response DTOs: `OrderDTO`, `OrderItemDTO`, `UserDTO`

**Ventajas:**
- Tipo-seguro
- Validaciones centralizadas
- Versionable
- Autocompletado en IDE

### Mapper Pattern

**Definición**: Transforma objetos entre capas (Entity → DTO).

**Cuándo usar:**
- Evitar duplicación de código de transformación
- Centralizar lógica de mapeo
- Separar responsabilidades

**Implementación en este proyecto:**
- `OrderMapper` - Transforma Order → OrderDTO

---

## 🧪 Tests

**Estado**: Los **27 tests de caracterización** siguen pasando ✅

La refactorización mantuvo el comportamiento exacto:
- Validaciones idénticas (ahora en DTOs)
- Cálculos sin cambios
- Respuestas con misma estructura
- Códigos HTTP consistentes

**Ventaja adicional**: Ahora podemos testear fácilmente:
- Tests unitarios de DTOs (validaciones)
- Tests unitarios de Use Cases (con mocks)
- Tests unitarios de Mapper
- Tests del Controller más simples (solo HTTP)

---

## 💡 Principios de Clean Architecture

### 1. Dependency Rule

**Las dependencias apuntan hacia adentro:**

```
┌─────────────────────────────────────┐
│  Framework / UI (Controller)        │ ← Capa Externa
├─────────────────────────────────────┤
│  Interface Adapters (DTOs)          │
├─────────────────────────────────────┤
│  Use Cases (Business Logic)         │ ← Capa de Aplicación
├─────────────────────────────────────┤
│  Entities (Domain)                  │ ← Capa de Dominio
└─────────────────────────────────────┘
```

- **Controller** depende de **Use Cases**
- **Use Cases** dependen de **Repositories** e **Entities**
- **Entities** no dependen de nada

### 2. Separation of Concerns

Cada capa tiene su responsabilidad:
- **Controller**: HTTP ↔ DTOs
- **Use Cases**: Lógica de negocio
- **Services**: Cálculos específicos
- **Repositories**: Acceso a datos
- **Entities**: Modelo de dominio

### 3. Testability

Cada componente es testeable de forma aislada:
```php
// Test de DTO
$dto = CreateOrderRequest::fromArray($data);
$this->assertEquals(123, $dto->userId);

// Test de Use Case (con mocks)
$useCase = new CreateOrderUseCase(
    $mockUserRepo,
    $mockProductRepo,
    // ... más mocks
);
$result = $useCase->execute($request);

// Test de Mapper
$dto = $mapper->toDTO($order);
$this->assertInstanceOf(OrderDTO::class, $dto);
```

---

## 📈 Evolución del Código: Fase 00 → Fase 04

### Métrica: Líneas de Código

| Componente | Fase 00 | Fase 02 | Fase 03 | Fase 04 |
|------------|---------|---------|---------|---------|
| Controller | ~430 | ~200 | ~200 | ~120 |
| Services | 0 | ~400 | ~350 | ~350 |
| Use Cases | 0 | 0 | 0 | ~300 |
| DTOs | 0 | 0 | 0 | ~200 |
| Mappers | 0 | 0 | 0 | ~70 |
| **TOTAL** | **~430** | **~600** | **~550** | **~1040** |

**¿Por qué más código?**

Más código NO significa peor. Significa:
- ✅ Mejor organización (cada clase hace una cosa)
- ✅ Más testeabilidad (cada componente testeable)
- ✅ Menos acoplamiento (cambios localizados)
- ✅ Más mantenibilidad (fácil de entender y modificar)

**Código bien organizado > Código compacto pero complejo**

### Métrica: Acoplamiento

```
Fase 00: Controller ──┬──→ Doctrine
                      ├──→ Entities
                      ├──→ Lógica de negocio
                      └──→ Validaciones

Fase 04: Controller → Use Cases → Services → Repositories → Entities
            ↓             ↓
          DTOs        Mapper
```

**Acoplamiento reducido**: Cada cambio afecta solo a su capa.

---

## 📝 Conclusiones

### Lo que mejoramos:

✅ **Separación de Capas**: Controller, Use Cases, Services, Repositories, Entities
✅ **Tipo-Seguridad**: DTOs en lugar de arrays anónimos
✅ **Validación Centralizada**: En DTOs de Request
✅ **Testabilidad Máxima**: Cada componente testeable independientemente
✅ **Documentación Clara**: Cada Use Case documenta su flujo
✅ **Desacoplamiento Total**: Controller no conoce Entities
✅ **Mantenibilidad**: Cambios localizados, fáciles de entender
✅ **Versionabilidad**: Fácil crear OrderDTOv2 sin romper v1

### Comparación de líneas por archivo:

| Archivo | Fase 00 | Fase 04 |
|---------|---------|---------|
| OrderController.php | ~430 | ~120 |
| CreateOrderUseCase.php | - | ~130 |
| GetOrderUseCase.php | - | ~40 |
| CancelOrderUseCase.php | - | ~75 |
| OrderMapper.php | - | ~70 |
| DTOs (total) | - | ~200 |

### Archivos añadidos en Fase 04:

- 5 clases de DTOs (Request + Response)
- 3 clases de Use Cases
- 1 clase de Mapper
- **Total**: 9 nuevos archivos organizados por patrón

---

## 🎯 Aprendizajes Clave

1. **Clean Architecture no es sobre código minimalista** - Es sobre código organizado y mantenible
2. **DTOs protegen tu dominio** - No expones entidades directamente
3. **Use Cases documentan el negocio** - Cada caso de uso es auto-explicativo
4. **Más clases ≠ más complejo** - Clases pequeñas son más fáciles de entender
5. **Los tests son la red de seguridad** - Refactorizar con confianza
6. **Tipo-seguridad previene bugs** - DTOs detectan errores en tiempo de desarrollo

---

## 🚀 Próximos Pasos Posibles (Fase 05)

1. **Command/Query Separation (CQRS)**
   - Commands: CreateOrder, CancelOrder
   - Queries: GetOrder, ListOrders

2. **Specification Pattern**
   - Para queries complejas
   - Composición de filtros

3. **Domain Events más ricos**
   - Event Sourcing básico
   - Audit log automático

4. **API Documentation**
   - OpenAPI/Swagger desde DTOs
   - Generación automática

5. **Validation con Symfony Validator**
   - Constraints en DTOs
   - Mensajes de error mejorados

---

## 📚 Referencias

- **Clean Architecture** (Robert C. Martin)
- **Domain-Driven Design** (Eric Evans)
- **Patterns of Enterprise Application Architecture** (Martin Fowler)
- **Hexagonal Architecture** (Alistair Cockburn)

---

**Esta fase demuestra cómo Clean Architecture transforma código funcional en código empresarial: mantenible, testeable y escalable.**

## 📖 Autor

Este proyecto es parte del libro **"Claude Code para desarrolladores"** y está diseñado con fines educativos.

## 🌐 Web

[www.claudecode.es](https://www.claudecode.es)