# Guía de Estudio — Sistema de Farmacia Laravel

> Guía práctica para entender el flujo completo del sistema, saber cómo tocar cada parte, y conocer qué mejorar.

---

## 1. Mapa Mental del Proyecto

```
Navegador
   │
   ▼
routes/web.php                 ← Solo 2 rutas: "/" y "/billing/print/{id}"
   │
   ▼
Filament (Panel /admin)        ← Todo lo demás vive aquí
   ├── Resources/              ← CRUDs (Productos, Miembros, Usuarios, etc.)
   ├── Pages/                  ← Páginas custom (POS, Reportes, Configuración)
   └── Widgets/                ← Dashboard (estadísticas, gráficas)
        │
        ▼
   Services/                   ← Lógica de negocio real
   ├── BillingService.php      ← Carrito + Checkout
   ├── StockService.php        ← Inventario
   └── ReturnService.php       ← Devoluciones
        │
        ▼
   Models/                     ← Eloquent ORM → PostgreSQL
```

---

## 2. Cómo Fluye Cada Clic (Filament + Livewire)

Filament está construido sobre **Livewire**. Esto significa que cada clic no recarga la página — hace una petición AJAX al servidor y actualiza solo lo que cambió.

### Flujo de un clic normal en una tabla (ej: "Editar Producto")

```
1. Usuario hace clic en "Editar"
2. Livewire envía POST a /livewire/update  (AJAX, no recarga)
3. Laravel ejecuta el método del componente Livewire
4. Filament renderiza solo el fragmento HTML que cambió
5. El DOM se actualiza sin recargar la página
```

### Flujo del POS (el más complejo)

```
Usuario escribe en el buscador
   │
   ▼
updatedProductSearch()               ← método en PointOfSale.php (se llama automáticamente)
   │  Livewire detecta que cambió $productSearch
   ▼
Product::where('name', 'like', ...)  ← consulta a DB
   │
   ▼
$productResults = [...]              ← propiedad pública reactiva
   │  Livewire re-renderiza el dropdown
   ▼
Usuario selecciona un producto
   │
   ▼
selectProduct($productId)            ← método en PointOfSale.php
   │
   ▼
BillingService::addToCart()          ← Service Layer
   │  DB::transaction: lockForUpdate, descuenta stock, crea Cart
   ▼
refreshTotals()                      ← recalcula subtotal, tax, total
   │
   ▼
La vista se actualiza (Livewire re-renderiza)
```

---

## 3. Dev Tools — Cómo Debuggear el Sistema

### 3.1 Inspeccionar peticiones Livewire

1. Abre Chrome DevTools → pestaña **Network**
2. Filtra por `livewire` o `XHR`
3. Cada acción (clic, escritura) genera un POST a `/livewire/update`
4. Haz clic en la petición → **Payload** para ver qué método se llamó
5. **Response** para ver el HTML que se retornó

```
Request Payload:
{
  "components": [{
    "calls": [{ "method": "selectProduct", "params": [3] }]
  }]
}
```

Esto te dice exactamente qué método PHP se ejecutó con qué parámetros.

### 3.2 Ver el estado interno de Livewire

En la pestaña Network → Response de una petición Livewire verás:
```json
{
  "components": [{
    "snapshot": {
      "data": {
        "productSearch": "acetam",
        "subtotal": 7000,
        "paidAmount": 6650
      }
    }
  }]
}
```
Esto es el "snapshot" — todas las propiedades públicas del componente en ese momento.

### 3.3 Plugin de Livewire para DevTools

Instala la extensión **Livewire DevTools** para Chrome/Firefox:
- Te muestra todos los componentes Livewire activos en la página
- Puedes ver y editar propiedades en tiempo real
- Muestra el árbol de componentes

### 3.4 Laravel Telescope (para desarrollo)

Agrega Telescope para ver todas las queries SQL, jobs, logs y más:
```bash
composer require laravel/telescope --dev
php artisan telescope:install
php artisan migrate
```
Luego visita `/telescope` — verás cada query que se ejecutó, cuánto tardó, y los parámetros.

### 3.5 Debug rápido con dd() y dump()

Dentro de cualquier método de un Resource o Page, usa:
```php
dd($variable);          // Detiene la ejecución y muestra el valor
dump($variable);        // Muestra sin detener
ray($variable);         // Si usas Ray (recomendado)
\Log::info($variable);  // Lo guarda en storage/logs/laravel.log
```

Para ver el log en tiempo real:
```bash
php artisan pail        # ya está configurado en composer run dev
```

---

## 4. Cómo Quitar Funcionalidades

### Quitar un ítem del menú de navegación

En el Resource o Page correspondiente, agrega:
```php
protected static bool $shouldRegisterNavigation = false;
```
O usa `navigationGroup` para reorganizarlos.

### Quitar una columna de una tabla

En el método `table()` del Resource, simplemente borra el `TextColumn` correspondiente:
```php
// En ProductResource.php, método table()
// Borra esta línea para ocultar la columna "supplier":
Tables\Columns\TextColumn::make('supplier.name')->sortable(),
```

### Quitar un campo de un formulario

En el método `form()` del Resource, borra el componente:
```php
// En ProductResource.php, método form()
// Borra esto para quitar el campo "rack":
Forms\Components\Select::make('rack_id')
    ->relationship('rack', 'name')
    ->searchable(),
```

### Quitar un widget del Dashboard

En `app/Providers/Filament/AdminPanelProvider.php`:
```php
->widgets([
    StatsOverviewWidget::class,
    MonthlySalesChart::class,       // ← borra esta línea
    MonthlyPurchasesChart::class,   // ← o esta
    Widgets\AccountWidget::class,
])
```

### Quitar permisos/acceso a un Resource

Agrega en el Resource:
```php
public static function canCreate(): bool { return false; }
public static function canEdit(Model $record): bool { return false; }
public static function canDelete(Model $record): bool { return false; }
```

---

## 5. Cómo Agregar Funcionalidades

### Agregar una columna nueva a una tabla

```php
// En cualquier Resource, dentro de table()->columns([...])
Tables\Columns\TextColumn::make('invoice_no')
    ->label('N° Factura')
    ->searchable()
    ->sortable(),

// Columna con badge de color:
Tables\Columns\BadgeColumn::make('status')
    ->colors([
        'success' => 'Active',
        'danger'  => 'Suspend',
    ]),
```

### Agregar un filtro a una tabla

```php
// Dentro de table()->filters([...])
Tables\Filters\SelectFilter::make('category')
    ->relationship('category', 'name'),

Tables\Filters\Filter::make('low_stock')
    ->label('Stock bajo')
    ->query(fn (Builder $query) => $query->where('qty', '<=', 10)),
```

### Agregar un nuevo campo al formulario del POS

1. Agrega la propiedad pública en `PointOfSale.php`:
```php
public string $nuevoCampo = '';
```
2. Agrega el input en la vista `resources/views/filament/pages/point-of-sale.blade.php`:
```html
<input type="text" wire:model.live="nuevoCampo" />
```
3. Usa el valor en `processPayment()` o en `selectProduct()`.

### Crear un nuevo Resource (CRUD completo)

```bash
php artisan make:filament-resource NombreModelo --generate
php artisan shield:generate --panel=admin --resource=NombreModelo
```
El flag `--generate` crea automáticamente el formulario y la tabla basándose en las columnas de la migración.

### Agregar una acción a una fila de tabla

```php
// Dentro de table()->actions([...])
Tables\Actions\Action::make('imprimir')
    ->label('Imprimir')
    ->icon('heroicon-o-printer')
    ->url(fn (Product $record) => route('mi.ruta', $record))
    ->openUrlInNewTab(),

// Acción con confirmación:
Tables\Actions\Action::make('archivar')
    ->requiresConfirmation()
    ->action(fn (Product $record) => $record->update(['status' => 'archived'])),
```

### Agregar una notificación de alerta

```php
// Desde cualquier método de Filament:
Notification::make()
    ->title('Operación exitosa')
    ->body('El producto fue actualizado.')
    ->success()   // o ->danger(), ->warning(), ->info()
    ->send();
```

---

## 6. El Flujo de la Venta (POS) Paso a Paso

Este es el flujo más complejo del sistema. Cada flecha es una transacción de DB.

```
[1] Buscar producto
    updatedProductSearch() → SELECT products WHERE name LIKE ?

[2] Agregar al carrito
    selectProduct($id) → BillingService::addToCart()
    ├── BEGIN TRANSACTION
    ├── SELECT products FOR UPDATE (bloqueo para evitar race conditions)
    ├── Validar qty > 0
    ├── products.qty -= cantidad         ← STOCK RESERVADO AQUÍ
    ├── INSERT INTO carts
    └── COMMIT

[3] Recalcular totales (en memoria, sin DB writes)
    getCartTotals() → SELECT carts WHERE user_id = ?

[4] Proceso de pago
    processPayment() → BillingService::processPayment()
    ├── BEGIN TRANSACTION
    ├── SELECT carts (items del carrito)
    ├── Si cliente nuevo: INSERT members
    ├── INSERT INTO final_billings (todos los items a la vez)
    ├── INSERT INTO sold_billings (copia exacta)
    ├── Si hay cashback a acreditar: INSERT mwallet_histories (CR)
    ├── Si se usó cashback: INSERT mwallet_histories (DR)
    ├── DELETE carts WHERE user_id = ?   ← limpia el carrito
    └── COMMIT

[5] Imprimir factura
    dispatch('open-print-bill') → JavaScript abre /billing/print/{billNum}
```

**Punto clave:** El stock se descuenta en el paso 2 (addToCart), NO en el paso 4.
Si el cajero agrega un item al carrito y cierra el sistema sin pagar, el stock queda descontado pero no hay venta registrada. Esto es una deuda técnica actual.

---

## 7. Áreas de Mejora Identificadas

### 7.1 Filament: ¿Vale la pena? ¿Será lento en producción?

**¿Es bueno?** Sí, para un sistema interno de farmacia es una elección correcta. Te da:
- CRUD con validación, búsqueda, filtros, paginación → gratis
- Permisos por rol → ya configurado con Shield
- UI responsive y accesible → ya incluida

**¿Será lento en producción?** Depende de lo que hagas:

| Problema | Solución |
|---|---|
| Livewire hace 1 request AJAX por cada interacción | Normal y aceptable para admin interno |
| El Dashboard hace N queries sin caché | Añadir `cacheFor(60)` en StatsOverviewWidget |
| Filament no compila assets por defecto | Correr `npm run build` + `artisan filament:optimize` |
| N+1 queries en tablas con relaciones | Usar `->with(['category', 'supplier'])` en el query del Resource |

Para producción, el deploy script ya corre `filament:optimize`. El mayor riesgo real es el N+1 en tablas con muchos registros.

### 7.2 Bug: Carrito huérfano si el servidor se cae

**Problema:** El stock se deduce en `addToCart()`. Si el proceso de pago nunca llega (sesión expirada, crash), el stock queda descontado sin venta.

**Solución recomendada:** Un comando artisan que corra cada hora limpiando carritos viejos:
```php
// app/Console/Commands/CleanStaleCartsCommand.php
Cart::where('created_at', '<', now()->subHours(2))
    ->each(fn($cart) => app(BillingService::class)->removeFromCart($cart->id));
```

### 7.3 N+1 Queries en tablas de Filament

**Problema:** Cada fila de la tabla de Productos lanza queries extra para cargar `category`, `supplier`, `rack`.

**Dónde está:** `ProductResource.php` en el método `table()`.

**Solución:** Agregar `->modifyQueryUsing()` o usar el hook `getEloquentQuery()`:
```php
// En ProductResource.php
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()->with(['category', 'supplier', 'rack']);
}
```

### 7.4 bill_num generado con rand() — puede colisionar

**Problema actual en `PointOfSale.php`:**
```php
'bill_num' => (string) rand(1000000, 9999999),
```
Con suficientes ventas habrá colisiones (7 dígitos = 9 millones de posibles valores).

**Solución:**
```php
'bill_num' => now()->format('Ymd') . str_pad(SoldBilling::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT),
// Genera: 202604050001, 202604050002, etc.
```

### 7.5 UI: Cómo mejorar la apariencia de Filament

Filament permite personalización visual sin tocar CSS directamente:

**a) Cambiar el color primario** (actualmente Amber) en `AdminPanelProvider.php`:
```php
->colors([
    'primary' => Color::Blue,   // o Color::Indigo, Color::Emerald, etc.
])
```

**b) Agregar logo de la farmacia:**
```php
->brandLogo(asset('images/logo.png'))
->brandLogoHeight('2rem')
```

**c) Modo oscuro:**
```php
->darkMode(true)   // lo activa
```

**d) Personalizar la pantalla de login:**
```php
->loginPage(CustomLogin::class)   // crea tu propia página
```

**e) Agregar colores a filas de tabla según stock:**
```php
Tables\Columns\TextColumn::make('qty')
    ->color(fn ($state) => $state <= 10 ? 'danger' : 'success'),
```

### 7.6 No hay soft-delete recuperable en la UI

Los modelos usan `SoftDeletes` pero ningún Resource de Filament tiene el filtro de papelera activado.

**Solución:** En cualquier Resource, en `table()->filters([...])`:
```php
Tables\Filters\TrashedFilter::make(),
```
Y en `getEloquentQuery()`:
```php
return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
```

### 7.7 Sin índices de base de datos en columnas críticas

Las columnas más consultadas no tienen índices declarados explícitamente en las migraciones.

**Columnas a indexar** (crear nueva migración):
```php
// sold_billings: bill_num se usa en casi todas las consultas
$table->index('bill_num');
$table->index('created_at');

// products: qty se filtra constantemente
$table->index('qty');

// carts: user_id se consulta en cada operación del POS
$table->index('user_id');
```

### 7.8 Reportes sin paginación — riesgo con datos grandes

**Problema:** `ReportsPage.php` carga todos los registros en memoria con `.get()`.

**Solución a corto plazo:** Añadir `.limit(500)` mientras no haya paginación real.
**Solución real:** Usar `LazyCollection` o exportar directamente a CSV sin cargar en memoria:
```php
SoldBilling::whereBetween(...)->lazy()->each(fn($row) => fputcsv($fp, [...]));
```

---

## 8. Referencia Rápida: ¿Dónde está cada cosa?

| Quiero cambiar... | Archivo |
|---|---|
| El menú de navegación | `navigationLabel`, `navigationIcon`, `navigationSort` en cada Resource/Page |
| Los colores y logo del panel | `app/Providers/Filament/AdminPanelProvider.php` |
| Los campos del formulario de producto | `app/Filament/Resources/ProductResource.php` → `form()` |
| Las columnas de la tabla de productos | `app/Filament/Resources/ProductResource.php` → `table()` |
| La lógica del carrito/cobro | `app/Services/BillingService.php` |
| La pantalla del POS | `app/Filament/Pages/PointOfSale.php` + `resources/views/filament/pages/point-of-sale.blade.php` |
| Las estadísticas del Dashboard | `app/Filament/Widgets/StatsOverviewWidget.php` |
| La configuración de la farmacia | `app/Filament/Pages/SettingsPage.php` |
| Los permisos por rol | `php artisan shield:generate --panel=admin` |
| La vista de impresión de factura | `resources/views/billing/print-bill.blade.php` |
| Los datos de prueba | `database/seeders/` |
