# 📦 Guía de Instalación Rápida

## Requisitos Previos

Antes de comenzar, asegúrate de tener instalado:

- ✅ **PHP 8.1 o superior** con las siguientes extensiones:
  - pdo_mysql
  - ctype
  - iconv
  - json
  - mbstring
- ✅ **Composer** (https://getcomposer.org/)
- ✅ **MySQL 8.0** o MariaDB 10.3+

Para verificar tu versión de PHP:
```bash
php -v
```

## Instalación Paso a Paso

### 1️⃣ Navegar al directorio del proyecto
```bash
cd /home/inforob/Desktop/ClaudeBook/legacy-refactoring/00-original
```

### 2️⃣ Instalar dependencias con Composer
```bash
composer install
```

Este comando instalará:
- Symfony 6.4
- Doctrine ORM
- PHPUnit
- Doctrine Fixtures
- Y todas las dependencias necesarias

**Tiempo estimado:** 2-3 minutos

### 3️⃣ Configurar la base de datos

Edita el archivo `.env` y configura tus credenciales de MySQL:

```env
DATABASE_URL="mysql://TU_USUARIO:TU_PASSWORD@127.0.0.1:3306/db_ecommerce?serverVersion=8.0.32&charset=utf8mb4"
```

**Ejemplo:**
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/db_ecommerce?serverVersion=8.0.32&charset=utf8mb4"
```

### 4️⃣ Crear la base de datos
```bash
php bin/console doctrine:database:create
```

**Salida esperada:**
```
Created database `db_ecommerce` for connection named default
```

### 5️⃣ Crear las tablas (schema)
```bash
php bin/console doctrine:schema:create
```

**Salida esperada:**
```
ATTENTION: This operation should not be executed in a production environment.

Creating database schema...
Database schema created successfully!
```

Esto creará las siguientes tablas:
- `users`
- `products`
- `orders`
- `order_items`

### 6️⃣ Cargar datos de prueba (opcional pero recomendado)
```bash
php bin/console doctrine:fixtures:load
```

Escribe `yes` cuando te pregunte si quieres continuar.

**Salida esperada:**
```
Careful, database "db_ecommerce" will be purged. Do you want to continue? (yes/no) [no]:
> yes

  > purging database
  > loading App\DataFixtures\AppFixtures
✅ Fixtures loaded successfully!
   - 2 users created
   - 5 products created
```

### 7️⃣ Ejecutar los tests

**IMPORTANTE:** Los tests usan MySQL igual que el entorno de desarrollo. La configuración está en `phpunit.xml.dist` y usa la **misma base de datos** (`db_ecommerce`) que ya creaste en los pasos anteriores.

```bash
php bin/phpunit
```

**Salida esperada:**
```
PHPUnit 9.6.x by Sebastian Bergmann and contributors.

Testing Project Test Suite
.......                                                             7 / 7 (100%)

Time: 00:01.234, Memory: 28.00 MB

OK (7 tests, 33 assertions)
```

**Todos los tests deben pasar ✅**

**Nota:** Las deprecaciones están deshabilitadas en `phpunit.xml.dist` para tener una salida limpia. Si quieres verlas, cambia en el archivo:
```xml
<env name="SYMFONY_DEPRECATIONS_HELPER" value="disabled"/>
```
Por:
```xml
<env name="SYMFONY_DEPRECATIONS_HELPER" value="weak"/>
```

---

## ✅ Verificación de Instalación

Si todo fue bien, deberías poder:

1. **Ver los comandos disponibles:**
```bash
php bin/console list
```

2. **Verificar que las tablas existen:**
```bash
php bin/console doctrine:schema:validate
```

Salida esperada:
```
[Mapping]  OK - The mapping files are correct.
[Database] OK - The database schema is in sync with the mapping files.
```

3. **Ejecutar tests con detalles:**
```bash
php bin/phpunit --testdox
```

---

## 🧪 Probar la API (opcional)

Si quieres probar la API manualmente:

### Iniciar servidor de desarrollo
```bash
php -S localhost:8000 -t public/
```

### Probar con cURL

**Crear un pedido:**
```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "shipping_type": "standard",
    "items": [
      {"product_id": 1, "quantity": 2},
      {"product_id": 3, "quantity": 1}
    ]
  }'
```

**Obtener pedido:**
```bash
curl http://localhost:8000/api/orders/1
```

---

## 🐛 Solución de Problemas

### Problema: "Access denied for user"
**Solución:** Verifica tus credenciales de MySQL en `.env`

### Problema: "Database does not exist"
**Solución:**
```bash
php bin/console doctrine:database:create
```

### Problema: "Table doesn't exist"
**Solución:**
```bash
php bin/console doctrine:schema:create
```

### Problema: Tests fallan

**Causa común:** Los tests usan la misma base de datos que el entorno de desarrollo (`db_ecommerce`). Si los datos están corruptos o hay problemas, puedes recrear todo:

**Solución 1 - Recrear base de datos:**
```bash
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:schema:create
php bin/console doctrine:fixtures:load
php bin/phpunit
```

**Solución 2 - Solo recrear schema:**
```bash
php bin/console doctrine:schema:drop --force
php bin/console doctrine:schema:create
php bin/console doctrine:fixtures:load
php bin/phpunit
```

### Problema: "could not find driver"
**Causa:** No tienes el driver de MySQL (pdo_mysql) instalado en PHP.

**Solución en Ubuntu/Debian:**
```bash
sudo apt-get install php8.1-mysql
sudo systemctl restart apache2  # o php-fpm si usas nginx
```

**Solución en macOS:**
```bash
brew install php@8.1
# El driver pdo_mysql ya viene incluido
```

**Verificar que el driver está instalado:**
```bash
php -m | grep -i pdo_mysql
```

Deberías ver: `pdo_mysql`

### Problema: "composer: command not found"
**Solución:** Instala Composer desde https://getcomposer.org/download/

### Problema: Extensiones PHP faltantes
**Solución en Ubuntu/Debian:**
```bash
sudo apt-get install php8.1-mysql php8.1-xml php8.1-mbstring
```

**Solución en macOS:**
```bash
brew install php@8.1
```

---

## 📋 Comandos Útiles

```bash
# Ver todas las rutas disponibles
php bin/console debug:router

# Limpiar caché
php bin/console cache:clear

# Ver todas las entidades
php bin/console doctrine:mapping:info

# Ejecutar tests con coverage
php bin/phpunit --coverage-text

# Recargar fixtures (limpia y carga datos de nuevo)
php bin/console doctrine:fixtures:load --purge-with-truncate
```

---

## ✅ Checklist de Instalación

Marca cada paso cuando lo completes:

- [ ] PHP 8.1+ instalado
- [ ] Composer instalado
- [ ] MySQL corriendo
- [ ] `composer install` ejecutado
- [ ] `.env` configurado
- [ ] Base de datos creada
- [ ] Schema creado
- [ ] Fixtures cargadas
- [ ] Tests pasando
- [ ] API funcionando (opcional)

---

## 🎉 ¡Listo!

Si todos los tests pasan, el proyecto está correctamente instalado y listo para usar.

Ahora puedes:
1. Explorar el código legacy en `src/Controller/OrderController.php`
2. Revisar los tests en `tests/Controller/OrderControllerTest.php`
3. Leer el README.md para entender los problemas del código
4. Prepararte para las siguientes fases de refactorización

**¡Feliz refactorización!** 🚀
