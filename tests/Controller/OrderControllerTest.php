<?php

namespace Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * FASE 01: Tests de Caracterización para OrderController LEGACY
 *
 * Estos tests documentan el comportamiento ACTUAL del código legacy,
 * incluyendo todas las reglas de negocio hardcodeadas.
 *
 * ✅ Total: 27 tests (7 originales + 20 nuevos de caracterización)
 *
 * PROPÓSITO:
 * - Capturar el comportamiento actual antes de refactorizar
 * - Documentar todas las reglas hardcodeadas (impuestos, envíos, descuentos)
 * - Crear una red de seguridad para refactorizar con confianza
 * - Identificar edge cases y validaciones
 */
class OrderControllerTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private User $testUser;
    private User $testUserFrance;
    private User $testUserUSA;
    private Product $testProduct1;
    private Product $testProduct2;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Limpiar la base de datos antes de cada test
        $this->cleanDatabase();

        // Crear datos de prueba
        $this->createTestData();
    }

    private function cleanDatabase(): void
    {
        // Limpiar en orden debido a las foreign keys
        $this->entityManager->createQuery('DELETE FROM App\Entity\OrderItem')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Order')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Product')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\User')->execute();
    }

    private function createTestData(): void
    {
        // Usuario España
        $this->testUser = new User();
        $this->testUser->setEmail('test@example.com');
        $this->testUser->setName('Test User ES');
        $this->testUser->setCountry('ES');
        $this->entityManager->persist($this->testUser);

        // Usuario Francia (Europa)
        $this->testUserFrance = new User();
        $this->testUserFrance->setEmail('france@example.com');
        $this->testUserFrance->setName('Test User FR');
        $this->testUserFrance->setCountry('FR');
        $this->entityManager->persist($this->testUserFrance);

        // Usuario USA (Internacional)
        $this->testUserUSA = new User();
        $this->testUserUSA->setEmail('usa@example.com');
        $this->testUserUSA->setName('Test User US');
        $this->testUserUSA->setCountry('US');
        $this->entityManager->persist($this->testUserUSA);

        // Productos de prueba
        $this->testProduct1 = new Product();
        $this->testProduct1->setName('Product 1');
        $this->testProduct1->setPrice('10.00');
        $this->testProduct1->setStock(100);
        $this->testProduct1->setCategory('Electronics');
        $this->entityManager->persist($this->testProduct1);

        $this->testProduct2 = new Product();
        $this->testProduct2->setName('Product 2');
        $this->testProduct2->setPrice('20.00');
        $this->testProduct2->setStock(50);
        $this->testProduct2->setCategory('Books');
        $this->entityManager->persist($this->testProduct2);

        $this->entityManager->flush();
    }

    // ========================================================================
    // TESTS BÁSICOS ORIGINALES (7 tests)
    // ========================================================================

    /**
     * Test 1: Crear un pedido exitosamente
     */
    public function testCreateOrderSuccessfully(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [
                [
                    'product_id' => $this->testProduct1->getId(),
                    'quantity' => 2,
                ],
                [
                    'product_id' => $this->testProduct2->getId(),
                    'quantity' => 1,
                ],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($orderData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verificar que se creó el pedido
        $this->assertArrayHasKey('id', $responseData);
        $this->assertArrayHasKey('total', $responseData);
        $this->assertArrayHasKey('status', $responseData);
        $this->assertEquals('pending', $responseData['status']);

        // Verificar cálculos (2 * 10 + 1 * 20 = 40)
        $expectedSubtotal = 40.00;
        $expectedTax = $expectedSubtotal * 0.21; // 21% IVA
        $expectedShipping = 5.00; // España standard
        $expectedTotal = $expectedSubtotal + $expectedTax + $expectedShipping;

        $this->assertEquals(number_format($expectedSubtotal, 2), $responseData['subtotal']);
        $this->assertEquals(number_format($expectedTax, 2), $responseData['tax']);
        $this->assertEquals(number_format($expectedShipping, 2), $responseData['shipping']);
        $this->assertEquals(number_format($expectedTotal, 2), $responseData['total']);

        // Verificar que se actualizó el stock
        $this->entityManager->refresh($this->testProduct1);
        $this->entityManager->refresh($this->testProduct2);
        $this->assertEquals(98, $this->testProduct1->getStock());
        $this->assertEquals(49, $this->testProduct2->getStock());
    }

    /**
     * Test 2: Error cuando falta user_id
     */
    public function testCreateOrderWithoutUserId(): void
    {
        $orderData = [
            'shipping_type' => 'standard',
            'items' => [
                [
                    'product_id' => $this->testProduct1->getId(),
                    'quantity' => 1,
                ],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($orderData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertEquals('user_id is required', $responseData['error']);
    }

    /**
     * Test 3: Error cuando no hay suficiente stock
     */
    public function testCreateOrderWithInsufficientStock(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [
                [
                    'product_id' => $this->testProduct1->getId(),
                    'quantity' => 200, // Más de lo disponible (stock: 100)
                ],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($orderData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertStringContainsString('Insufficient stock', $responseData['error']);
    }

    /**
     * Test 4: Obtener un pedido existente
     */
    public function testGetOrderSuccessfully(): void
    {
        // Primero creamos un pedido
        $order = new Order();
        $order->setUser($this->testUser);
        $order->setSubtotal('40.00');
        $order->setTax('8.40');
        $order->setShipping('5.00');
        $order->setTotal('53.40');

        $orderItem = new OrderItem();
        $orderItem->setProduct($this->testProduct1);
        $orderItem->setQuantity(2);
        $orderItem->setPrice('10.00');
        $orderItem->setTotal('20.00');
        $order->addItem($orderItem);

        $this->entityManager->persist($order);
        $this->entityManager->flush();

        // Ahora lo obtenemos via API
        $this->client->request('GET', '/api/orders/' . $order->getId());

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals($order->getId(), $responseData['id']);
        $this->assertEquals('40.00', $responseData['subtotal']);
        $this->assertEquals('8.40', $responseData['tax']);
        $this->assertEquals('5.00', $responseData['shipping']);
        $this->assertEquals('53.40', $responseData['total']);
        $this->assertEquals('pending', $responseData['status']);
    }

    /**
     * Test 5: Cancelar un pedido exitosamente
     */
    public function testCancelOrderSuccessfully(): void
    {
        // Crear un pedido primero
        $order = new Order();
        $order->setUser($this->testUser);
        $order->setSubtotal('20.00');
        $order->setTax('4.20');
        $order->setShipping('5.00');
        $order->setTotal('29.20');

        $orderItem = new OrderItem();
        $orderItem->setProduct($this->testProduct1);
        $orderItem->setQuantity(2);
        $orderItem->setPrice('10.00');
        $orderItem->setTotal('20.00');
        $order->addItem($orderItem);

        $this->entityManager->persist($order);
        $this->entityManager->flush();

        // Guardar stock inicial
        $initialStock = $this->testProduct1->getStock();

        // Cancelar el pedido
        $this->client->request('POST', '/api/orders/' . $order->getId() . '/cancel');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals('cancelled', $responseData['status']);
        $this->assertArrayHasKey('message', $responseData);

        // Verificar que se restauró el stock
        $this->entityManager->refresh($this->testProduct1);
        $this->assertEquals($initialStock + 2, $this->testProduct1->getStock());
    }

    /**
     * Test 6: Error al cancelar pedido ya cancelado
     */
    public function testCannotCancelAlreadyCancelledOrder(): void
    {
        // Crear un pedido cancelado
        $order = new Order();
        $order->setUser($this->testUser);
        $order->setSubtotal('20.00');
        $order->setTax('4.20');
        $order->setShipping('5.00');
        $order->setTotal('29.20');
        $order->setStatus('cancelled'); // Ya está cancelado

        $this->entityManager->persist($order);
        $this->entityManager->flush();

        // Intentar cancelar de nuevo
        $this->client->request('POST', '/api/orders/' . $order->getId() . '/cancel');

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertEquals('Order is already cancelled', $responseData['error']);
    }

    /**
     * Test 7: Aplicar descuento por volumen (más de 10 items)
     */
    public function testVolumeDiscountApplied(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [
                [
                    'product_id' => $this->testProduct1->getId(),
                    'quantity' => 11, // Más de 10 items = 10% descuento
                ],
            ],
        ];

        $this->client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($orderData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Subtotal original: 11 * 10 = 110
        // Con 10% descuento: 110 - 11 = 99
        $expectedSubtotal = 99.00;

        $this->assertEquals(number_format($expectedSubtotal, 2), $responseData['subtotal']);
    }

    // ========================================================================
    // NUEVOS TESTS DE CARACTERIZACIÓN - FASE 01 (20 tests adicionales)
    // ========================================================================

    // ------------------------------------------------------------------------
    // GRUPO 1: Tests de Costos de Envío por País y Tipo (6 tests)
    // Documenta: Reglas hardcodeadas de envío en OrderController.php:168-195
    // ------------------------------------------------------------------------

    /**
     * CARACTERIZACIÓN: España + Standard = 5€
     */
    public function testShippingCostSpainStandard(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(), // ES
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Envío España Standard = 5€ (hardcoded línea 172)
        $this->assertEquals('5.00', $responseData['shipping']);
    }

    /**
     * CARACTERIZACIÓN: España + Express = 15€
     */
    public function testShippingCostSpainExpress(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(), // ES
            'shipping_type' => 'express',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Envío España Express = 15€ (hardcoded línea 181)
        $this->assertEquals('15.00', $responseData['shipping']);
    }

    /**
     * CARACTERIZACIÓN: Francia (Europa) + Standard = 10€
     */
    public function testShippingCostEuropeStandard(): void
    {
        $orderData = [
            'user_id' => $this->testUserFrance->getId(), // FR
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Envío Europa Standard = 10€ (hardcoded línea 174)
        $this->assertEquals('10.00', $responseData['shipping']);
    }

    /**
     * CARACTERIZACIÓN: Francia (Europa) + Express = 25€
     */
    public function testShippingCostEuropeExpress(): void
    {
        $orderData = [
            'user_id' => $this->testUserFrance->getId(), // FR
            'shipping_type' => 'express',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Envío Europa Express = 25€ (hardcoded línea 183)
        $this->assertEquals('25.00', $responseData['shipping']);
    }

    /**
     * CARACTERIZACIÓN: Internacional + Standard = 25€
     */
    public function testShippingCostInternationalStandard(): void
    {
        $orderData = [
            'user_id' => $this->testUserUSA->getId(), // US
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Envío Internacional Standard = 25€ (hardcoded línea 176)
        $this->assertEquals('25.00', $responseData['shipping']);
    }

    /**
     * CARACTERIZACIÓN: Internacional + Express = 50€
     */
    public function testShippingCostInternationalExpress(): void
    {
        $orderData = [
            'user_id' => $this->testUserUSA->getId(), // US
            'shipping_type' => 'express',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Envío Internacional Express = 50€ (hardcoded línea 185)
        $this->assertEquals('50.00', $responseData['shipping']);
    }

    // ------------------------------------------------------------------------
    // GRUPO 2: Tests de Impuestos (3 tests)
    // Documenta: IVA 21% hardcoded en OrderController.php:161-165
    // ------------------------------------------------------------------------

    /**
     * CARACTERIZACIÓN: IVA siempre es 21% del subtotal
     */
    public function testTaxCalculation21Percent(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 5]], // 50€
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $subtotal = 50.00;
        $expectedTax = $subtotal * 0.21; // 10.50

        // Verifica: IVA = 21% (hardcoded línea 162)
        $this->assertEquals(number_format($expectedTax, 2), $responseData['tax']);
        $this->assertEquals('10.50', $responseData['tax']);
    }

    /**
     * CARACTERIZACIÓN: IVA se calcula sobre subtotal CON descuento aplicado
     */
    public function testTaxCalculatedAfterDiscount(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 11]], // 110€ - 10% = 99€
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $subtotalAfterDiscount = 99.00;
        $expectedTax = $subtotalAfterDiscount * 0.21; // 20.79

        // Verifica: IVA se calcula sobre 99€ (después del descuento), no sobre 110€
        $this->assertEquals(number_format($expectedTax, 2), $responseData['tax']);
    }

    /**
     * CARACTERIZACIÓN: IVA con subtotal pequeño (decimales)
     */
    public function testTaxCalculationWithDecimals(): void
    {
        // Crear producto con precio decimal
        $product = new Product();
        $product->setName('Cheap Product');
        $product->setPrice('3.33');
        $product->setStock(100);
        $product->setCategory('Test');
        $this->entityManager->persist($product);
        $this->entityManager->flush();

        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $product->getId(), 'quantity' => 3]], // 9.99€
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $subtotal = 9.99;
        $expectedTax = $subtotal * 0.21; // 2.0979 -> 2.10

        // Verifica: IVA con decimales se redondea correctamente
        $this->assertEquals(number_format($expectedTax, 2), $responseData['tax']);
    }

    // ------------------------------------------------------------------------
    // GRUPO 3: Tests de Descuentos por Volumen (4 tests)
    // Documenta: Descuento 10% si > 10 items en OrderController.php:147-151
    // ------------------------------------------------------------------------

    /**
     * CARACTERIZACIÓN: Con exactamente 10 items NO hay descuento
     */
    public function testNoDiscountWith10Items(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 10]], // Exactamente 10
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Con 10 items NO se aplica descuento (condición es > 10, no >= 10)
        $this->assertEquals('100.00', $responseData['subtotal']); // 10 * 10 = 100 (sin descuento)
    }

    /**
     * CARACTERIZACIÓN: Con 11 items (> 10) se aplica 10% descuento
     */
    public function testDiscountWith11Items(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 11]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: 110€ - 10% = 99€
        $this->assertEquals('99.00', $responseData['subtotal']);
    }

    /**
     * CARACTERIZACIÓN: Descuento se aplica a la suma total de items (múltiples productos)
     */
    public function testDiscountWithMultipleProducts(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [
                ['product_id' => $this->testProduct1->getId(), 'quantity' => 6], // 60€
                ['product_id' => $this->testProduct2->getId(), 'quantity' => 5], // 100€
            ], // Total: 11 items, 160€
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: 160€ - 10% = 144€ (descuento se aplica al total, no por producto)
        $this->assertEquals('144.00', $responseData['subtotal']);
    }

    /**
     * CARACTERIZACIÓN: Con 20 items el descuento sigue siendo 10% (no escala)
     */
    public function testDiscountWith20ItemsStillOnly10Percent(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 20]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: 200€ - 10% = 180€ (no hay descuento mayor para más items)
        $this->assertEquals('180.00', $responseData['subtotal']);
    }

    // ------------------------------------------------------------------------
    // GRUPO 4: Tests de Validaciones (4 tests)
    // Documenta: Validaciones en OrderController.php:62-102
    // ------------------------------------------------------------------------

    /**
     * CARACTERIZACIÓN: Error cuando items está vacío
     */
    public function testErrorWhenItemsEmpty(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [], // Array vacío
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('items array is required', $responseData['error']);
    }

    /**
     * CARACTERIZACIÓN: Error cuando shipping_type es inválido
     */
    public function testErrorWhenShippingTypeInvalid(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'super_fast', // Tipo inválido
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 1]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertStringContainsString('Invalid shipping_type', $responseData['error']);
    }

    /**
     * CARACTERIZACIÓN: Error cuando cantidad es 0
     */
    public function testErrorWhenQuantityIsZero(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 0]],
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertStringContainsString('Quantity must be greater than 0', $responseData['error']);
    }

    /**
     * CARACTERIZACIÓN: Error cuando producto no existe
     */
    public function testErrorWhenProductNotFound(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => 99999, 'quantity' => 1]], // Producto inexistente
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertStringContainsString('not found', $responseData['error']);
    }

    // ------------------------------------------------------------------------
    // GRUPO 5: Tests de Cálculo Total Completo (3 tests)
    // Documenta: Fórmula Total = Subtotal + Tax + Shipping (línea 201)
    // ------------------------------------------------------------------------

    /**
     * CARACTERIZACIÓN: Total = Subtotal + Tax + Shipping (sin descuento)
     */
    public function testTotalCalculationWithoutDiscount(): void
    {
        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'standard',
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 5]], // 50€
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $subtotal = 50.00;
        $tax = $subtotal * 0.21; // 10.50
        $shipping = 5.00; // España standard
        $expectedTotal = $subtotal + $tax + $shipping; // 65.50

        // Verifica: Total se calcula correctamente
        $this->assertEquals(number_format($expectedTotal, 2), $responseData['total']);
        $this->assertEquals('65.50', $responseData['total']);
    }

    /**
     * CARACTERIZACIÓN: Total con descuento, impuestos y envío caro
     */
    public function testTotalCalculationWithDiscountAndExpressShipping(): void
    {
        $orderData = [
            'user_id' => $this->testUserUSA->getId(), // USA = envío caro
            'shipping_type' => 'express', // 50€
            'items' => [['product_id' => $this->testProduct1->getId(), 'quantity' => 15]], // 150€ -> 135€ con descuento
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $subtotalAfterDiscount = 135.00; // 150 - 10%
        $tax = $subtotalAfterDiscount * 0.21; // 28.35
        $shipping = 50.00; // Internacional Express
        $expectedTotal = $subtotalAfterDiscount + $tax + $shipping; // 213.35

        // Verifica: Total complejo se calcula bien
        $this->assertEquals('135.00', $responseData['subtotal']);
        $this->assertEquals('28.35', $responseData['tax']);
        $this->assertEquals('50.00', $responseData['shipping']);
        $this->assertEquals(number_format($expectedTotal, 2), $responseData['total']);
    }

    /**
     * CARACTERIZACIÓN: Total con números decimales complejos
     */
    public function testTotalCalculationWithComplexDecimals(): void
    {
        // Producto con precio complejo
        $product = new Product();
        $product->setName('Complex Price Product');
        $product->setPrice('12.99');
        $product->setStock(100);
        $product->setCategory('Test');
        $this->entityManager->persist($product);
        $this->entityManager->flush();

        $orderData = [
            'user_id' => $this->testUser->getId(),
            'shipping_type' => 'express',
            'items' => [['product_id' => $product->getId(), 'quantity' => 7]], // 90.93€
        ];

        $this->client->request('POST', '/api/orders', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($orderData));
        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        // Verifica: Decimales se manejan correctamente
        $this->assertNotEmpty($responseData['total']);
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $responseData['total']); // Formato XX.XX
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
    }
}
