# Áreas de Mejora — Sistema de Farmacia

> Análisis técnico detallado basado en el código actual. Cada área incluye el problema exacto, dónde está en el código, el impacto real, y el código de solución listo para implementar.

---

## Índice

| # | Área | Severidad | Esfuerzo |
|---|---|---|---|
| 1 | [Carrito huérfano — stock perdido sin venta](#1-carrito-huérfano--stock-perdido-sin-venta) | 🔴 Alta | Medio |
| 2 | [bill_num con rand() — colisiones de factura](#2-bill_num-con-rand--colisiones-de-factura) | 🔴 Alta | Bajo |
| 3 | [Columnas monetarias como STRING en la DB](#3-columnas-monetarias-como-string-en-la-db) | 🔴 Alta | Alto |
| 4 | [N+1 Queries en tablas de Filament](#4-n1-queries-en-tablas-de-filament) | 🟡 Media | Bajo |
| 5 | [Sin índices en columnas críticas](#5-sin-índices-en-columnas-críticas) | 🟡 Media | Bajo |
| 6 | [Reportes cargan todo en memoria](#6-reportes-cargan-todo-en-memoria) | 🟡 Media | Medio |
| 7 | [Soft-delete sin UI para recuperar registros](#7-soft-delete-sin-ui-para-recuperar-registros) | 🟢 Baja | Bajo |
| 8 | [UI y personalización visual de Filament](#8-ui-y-personalización-visual-de-filament) | 🟢 Estética | Bajo |

---

## 1. Carrito Huérfano — Stock Perdido sin Venta

### El problema

En `BillingService::addToCart()` (línea ~25), el stock se descuenta **en el momento de agregar al carrito**, no al finalizar la venta:

```php
// BillingService.php — addToCart()
$product->qty -= $quantity;   // ← stock descontado AQUÍ
$product->save();
Cart::create([...]);           // ← pero la venta no existe aún
```

Si el cajero agrega productos al carrito y luego:
- Cierra el navegador
- La sesión expira (por defecto en 2 horas en Laravel)
- El servidor se reinicia
- Navega a otra sección sin cobrar

Los productos quedan con stock descontado en `products.qty` pero **no hay ningún registro en `sold_billings` ni `final_billings`**. El stock desaparece "de la nada". Con el tiempo, el inventario queda incorrecto sin que nadie lo note.

### Impacto real

- Inventario desincronizado silenciosamente
- El mismo producto puede quedar con `qty = -3` o simplemente nunca volver a aparecer como disponible
- Difícil de auditar: no hay forma de saber cuánto stock se perdió así

### Solución: Comando de limpieza de carritos vencidos

**Paso 1 — Crear el comando:**

```php
// app/Console/Commands/CleanStaleCartsCommand.php
<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanStaleCartsCommand extends Command
{
    protected $signature   = 'carts:clean {--hours=2 : Horas de antigüedad para considerar un carrito vencido}';
    protected $description = 'Restaura el stock de carritos abandonados y los elimina';

    public function handle(): void
    {
        $hours = (int) $this->option('hours');
        $cutoff = now()->subHours($hours);

        $staleCarts = Cart::where('created_at', '<', $cutoff)->get();

        if ($staleCarts->isEmpty()) {
            $this->info('No hay carritos vencidos.');
            return;
        }

        DB::transaction(function () use ($staleCarts) {
            foreach ($staleCarts as $cart) {
                if ($cart->product_id && $cart->quantity > 0) {
                    Product::where('id', $cart->product_id)
                        ->lockForUpdate()
                        ->increment('qty', $cart->quantity);
                }
                $cart->delete();
            }
        });

        $this->info("Se limpiaron {$staleCarts->count()} items de carritos vencidos.");
    }
}
```

**Paso 2 — Registrar en el scheduler** (`routes/console.php`):

```php
use App\Console\Commands\CleanStaleCartsCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(CleanStaleCartsCommand::class)->hourly();
```

**Paso 3 — Activar el scheduler en producción** (agregar al crontab del servidor):

```bash
* * * * * cd /var/www/sistema-farmacia && php artisan schedule:run >> /dev/null 2>&1
```

---

## 2. bill_num con rand() — Colisiones de Factura

### El problema

En `PointOfSale.php`, el número de factura se genera así:

```php
// PointOfSale.php — processPayment()
'bill_num' => (string) rand(1000000, 9999999),
```

`rand(1000000, 9999999)` tiene **9 millones de posibles valores**. Con probabilidades estadísticas (problema del cumpleaños), la primera colisión esperada ocurre aproximadamente a las **3,000 ventas**. Una farmacia mediana puede alcanzar eso en un año.

Una colisión significa que dos ventas distintas tendrían el mismo número de factura. Esto rompe:
- `ManageSoldResource` (agrupa por `bill_num`)
- La impresión de factura en `/billing/print/{billNum}`
- Cualquier devolución que busque por `bill_num`
- Los reportes de ventas

### La solución correcta

Reemplazar la línea en `PointOfSale::processPayment()`:

```php
// ANTES (problemático):
'bill_num' => (string) rand(1000000, 9999999),

// DESPUÉS (sin colisiones, legible, ordenado por fecha):
'bill_num' => now()->format('Ymd') . '-' . str_pad(
    \App\Models\SoldBilling::whereDate('created_at', today())
        ->selectRaw('COUNT(DISTINCT bill_num) as cnt')
        ->value('cnt') + 1,
    4, '0', STR_PAD_LEFT
),
// Genera: 20260405-0001, 20260405-0002, etc.
```

O con un enfoque más simple y robusto usando una secuencia por año:

```php
'bill_num' => 'FAC-' . now()->format('Y') . '-' . str_pad(
    \App\Models\SoldBilling::whereYear('created_at', now()->year)
        ->selectRaw('COUNT(DISTINCT bill_num) as cnt')
        ->value('cnt') + 1,
    5, '0', STR_PAD_LEFT
),
// Genera: FAC-2026-00001, FAC-2026-00002, etc.
```

---

## 3. Columnas Monetarias como STRING en la DB

### El problema

Este es el problema más profundo del sistema. Prácticamente **todos los campos de dinero están declarados como `string` en las migraciones**:

```php
// create_products_table.php
$table->string('mrp', 200)->nullable();
$table->string('discount', 200)->nullable();
$table->string('tax', 200)->nullable();
$table->string('price', 150)->nullable();
$table->string('price_one_piece', 255)->nullable();

// create_sold_billings_table.php
$table->string('unitprice', 200)->nullable();
$table->string('finaldiscount', 150)->nullable();
$table->string('finaltax', 150)->nullable();
$table->string('finaltotal', 150)->nullable();
$table->string('cashback', 200)->nullable();

// create_carts_table.php
$table->string('tprice', 255)->nullable();
$table->string('price', 255)->nullable();
```

Esto explica por qué en todo el código hay `NULLIF(finaltotal, '')::numeric` — es necesario para que PostgreSQL no falle al hacer sumas:

```php
// StatsOverviewWidget.php — síntoma del problema
DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")
```

### Consecuencias actuales

- **Ordenamiento incorrecto:** `ORDER BY price` ordenaría '9' antes que '10' (orden lexicográfico)
- **Sumas menos eficientes:** PostgreSQL hace un cast en cada fila
- **Posibles datos corruptos:** nada impide guardar `'hola'` en `finaltotal`
- **Código más frágil:** cada consulta de agregación necesita los wrappers `NULLIF/COALESCE`

### La solución (migración de cambio de tipo)

Crear una nueva migración para convertir las columnas críticas a `decimal`:

```php
// database/migrations/xxxx_convert_money_columns_to_decimal.php
public function up(): void
{
    // products
    Schema::table('products', function (Blueprint $table) {
        $table->decimal('mrp', 12, 2)->nullable()->change();
        $table->decimal('price', 12, 2)->nullable()->change();
        $table->decimal('price_one_piece', 12, 4)->nullable()->change();
        $table->decimal('onlyprice', 12, 2)->nullable()->change();
        $table->decimal('discount', 5, 2)->default(0)->change();
        $table->decimal('tax', 5, 2)->default(0)->change();
    });

    // sold_billings y final_billings
    foreach (['sold_billings', 'final_billings'] as $tableName) {
        Schema::table($tableName, function (Blueprint $table) {
            $table->decimal('unitprice', 12, 2)->nullable()->change();
            $table->decimal('finaldiscount', 5, 2)->nullable()->change();
            $table->decimal('finaltax', 5, 2)->nullable()->change();
            $table->decimal('finaltotal', 12, 2)->nullable()->change();
            $table->decimal('cashback', 12, 2)->nullable()->change();
            $table->decimal('price', 12, 2)->nullable()->change();
        });
    }

    // carts
    Schema::table('carts', function (Blueprint $table) {
        $table->decimal('tprice', 12, 2)->nullable()->change();
        $table->decimal('price', 12, 2)->nullable()->change();
        $table->decimal('discount', 5, 2)->nullable()->change();
        $table->decimal('tax', 5, 2)->nullable()->change();
    });
}
```

> **Nota:** PostgreSQL puede hacer este `ALTER COLUMN TYPE` con `USING column::numeric` automáticamente si los datos son válidos. Requener el paquete `doctrine/dbal` o usar raw SQL si falla.

Después de migrar, **simplificar las queries** eliminando los wrappers:

```php
// ANTES (necesario con strings):
DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")

// DESPUÉS (limpio con decimal):
DB::raw("SUM(COALESCE(finaltotal, 0)) as total")
```

---

## 4. N+1 Queries en Tablas de Filament

### El problema

En `ProductResource.php`, la tabla muestra columnas de relaciones:

```php
// ProductResource.php — table()
TextColumn::make('category.name')->sortable(),
TextColumn::make('supplier.name')->sortable(),
```

Sin eager loading, Filament lanza una query extra por cada fila para obtener `category` y otra para `supplier`. Con 50 productos en pantalla (paginación por defecto), eso son **101 queries** en lugar de 3.

Puedes verificarlo instalando Telescope y viendo la pestaña "Queries" al cargar la lista de productos.

### Solución: Eager loading en el Resource

Agregar el método `getEloquentQuery()` en `ProductResource.php`:

```php
// app/Filament/Resources/ProductResource.php
use Illuminate\Database\Eloquent\Builder;

public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->with(['category', 'supplier', 'rack']);
}
```

Hacer lo mismo en cualquier Resource que muestre columnas de relaciones (`MemberResource`, `ManageSoldResource`, etc.).

### Solución para StatsOverviewWidget — caché

El widget del Dashboard hace 5 queries pesadas cada vez que alguien carga la página. Con múltiples usuarios activos, esto escala mal.

```php
// app/Filament/Widgets/StatsOverviewWidget.php
protected static ?string $pollingInterval = null; // desactiva polling automático

// Envolver cada consulta costosa:
use Illuminate\Support\Facades\Cache;

$salesToday = Cache::remember('stats_sales_today_' . today(), 300, function () {
    return SoldBilling::whereDate('created_at', today())
        ->whereNotNull('finaltotal')
        ->whereRaw("finaltotal != ''")
        ->selectRaw('COUNT(DISTINCT bill_num) as bills, SUM(COALESCE(NULLIF(finaltotal,\'\')::numeric,0)) as total')
        ->first();
});
```

El `300` son 5 minutos de caché — las estadísticas del día no necesitan ser exactas al segundo.

---

## 5. Sin Índices en Columnas Críticas

### El problema

Las migraciones no declaran índices en las columnas más consultadas del sistema. PostgreSQL hace **full table scan** en cada una de estas consultas frecuentes:

| Tabla | Columna sin índice | Usada en |
|---|---|---|
| `carts` | `user_id` | Cada operación del POS |
| `sold_billings` | `bill_num` | Historial de ventas, impresión de factura |
| `sold_billings` | `created_at` | Todos los reportes y el Dashboard |
| `final_billings` | `bill_num` | Devoluciones |
| `final_billings` | `member_id` | Búsqueda de historial de clientes |
| `products` | `qty` | Filtro de stock bajo en el Dashboard |
| `mwallet_histories` | `member_id` | Balance de monedero (se llama en cada búsqueda de miembro en POS) |

### Impacto

Con menos de 10,000 registros, la diferencia es imperceptible. Con 100,000+ registros (2-3 años de operación), las queries del Dashboard y los reportes empezarán a tardar segundos.

### Solución: Nueva migración de índices

```php
// database/migrations/xxxx_add_performance_indexes.php
public function up(): void
{
    Schema::table('carts', function (Blueprint $table) {
        $table->index('user_id');
    });

    Schema::table('sold_billings', function (Blueprint $table) {
        $table->index('bill_num');
        $table->index('created_at');
        $table->index('member_id');
    });

    Schema::table('final_billings', function (Blueprint $table) {
        $table->index('bill_num');
        $table->index('member_id');
        $table->index('created_at');
    });

    Schema::table('products', function (Blueprint $table) {
        $table->index('qty');
    });

    Schema::table('mwallet_histories', function (Blueprint $table) {
        $table->index(['member_id', 'type']); // índice compuesto para balanceFor()
    });
}

public function down(): void
{
    Schema::table('carts', fn($t) => $t->dropIndex(['user_id']));
    Schema::table('sold_billings', fn($t) => $t->dropIndex(['bill_num']));
    // etc.
}
```

---

## 6. Reportes Cargan Todo en Memoria

### El problema

`ReportsPage::getSalesRows()` carga todos los registros de ventas del período en un array PHP:

```php
// ReportsPage.php — getSalesRows()
return SoldBilling::whereBetween('created_at', [...])
    ->select('bill_num', 'medicine_name', 'quantity', ...)
    ->orderBy('bill_num')
    ->get()           // ← carga TODO en memoria RAM
    ->map(function ($r) { return [...]; })
    ->toArray();
```

Con 3 años de operación, un reporte anual de ventas podría traer 50,000-200,000 filas a memoria. Esto puede:
- Agotar el `memory_limit` de PHP (por defecto 128MB o 256MB)
- Hacer que el servidor tarde 30+ segundos en responder
- Causar un timeout de Livewire (que por defecto es 120 segundos)

### Solución A — Lazy Collection para CSV (sin cambiar la UI)

En `ReportsPage.php`, reemplazar `.get()` por `.lazy()` en la exportación CSV:

```php
// ReportsPage.php — exportCsv()
public function exportCsv(): StreamedResponse
{
    // ... código existente para determinar tipo ...

    return response()->streamDownload(function () {
        $fp = fopen('php://output', 'w');
        fputs($fp, "\xEF\xBB\xBF"); // BOM para Excel
        fputcsv($fp, ['Fecha', 'N° Factura', 'Producto', 'Cantidad', 'Precio Unit.', 'Total']);

        // lazy() procesa en chunks de 1000, nunca carga todo en RAM
        SoldBilling::whereBetween('created_at', [
            $this->dateFrom . ' 00:00:00',
            $this->dateTo . ' 23:59:59'
        ])
        ->orderBy('bill_num')
        ->lazy()
        ->each(function ($row) use ($fp) {
            fputcsv($fp, [
                $row->created_at?->format('d/m/Y H:i'),
                $row->bill_num,
                $row->medicine_name,
                $row->quantity,
                $row->unitprice,
                $row->finaltotal,
            ]);
        });

        fclose($fp);
    }, 'reporte_ventas_' . now()->format('Ymd') . '.csv');
}
```

### Solución B — Limitar el resumen en pantalla

Para la vista en pantalla (no CSV), agregar un límite razonable con total en el query:

```php
// ReportsPage.php — getSalesSummary()
// Agregar al query agrupado:
->limit(365)   // máximo un año de días
```

---

## 7. Soft-Delete sin UI para Recuperar Registros

### El problema

Estos modelos usan `SoftDeletes`:

```
Product, Category, Rack, Supplier, Member, User, SoldBilling, FinalBilling
```

Cuando un cajero borra un producto por accidente, el registro no se elimina físicamente (queda con `deleted_at` en la DB), pero **no hay ninguna forma desde la UI de verlo ni restaurarlo**. El administrador necesitaría acceso directo a la base de datos.

### Solución: Activar el filtro de papelera en Filament

En cualquier Resource que lo necesite, dentro del método `table()`:

```php
// Ejemplo en ProductResource.php
->filters([
    Tables\Filters\TrashedFilter::make()
        ->label('Registros eliminados')
        ->placeholder('Sin eliminados')
        ->trueLabel('Solo eliminados')
        ->falseLabel('Con eliminados'),
])
->actions([
    Tables\Actions\EditAction::make(),
    Tables\Actions\RestoreAction::make(),   // ← aparece solo en registros borrados
    Tables\Actions\DeleteAction::make(),
    Tables\Actions\ForceDeleteAction::make(),
])
```

Y agregar el scope para que la query incluya soft-deleted cuando el filtro está activo:

```php
// En ProductResource.php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->withoutGlobalScopes([SoftDeletingScope::class]);
}
```

Esto aplica a: `ProductResource`, `CategoryResource`, `SupplierResource`, `MemberResource`, `UserResource`.

---

## 8. UI y Personalización Visual de Filament

### Estado actual

El panel usa la configuración mínima — color Amber, sin logo, sin personalización. Filament v3 incluye muchas opciones de presentación que no requieren tocar CSS.

### Cambios en `AdminPanelProvider.php`

```php
// app/Providers/Filament/AdminPanelProvider.php
return $panel
    ->default()
    ->id('admin')
    ->path('admin')
    ->login()
    ->profile()

    // ── Marca ────────────────────────────────────────────────────────
    ->brandName('Farmacia San Rafael')
    ->brandLogo(asset('images/logo.png'))        // poner logo en public/images/
    ->brandLogoHeight('2.5rem')
    ->favicon(asset('images/favicon.ico'))

    // ── Colores ──────────────────────────────────────────────────────
    ->colors([
        'primary'   => Color::Emerald,   // verde = farmacia
        'danger'    => Color::Rose,
        'warning'   => Color::Amber,
        'success'   => Color::Green,
        'info'      => Color::Blue,
        'gray'      => Color::Slate,
    ])

    // ── Modo oscuro ──────────────────────────────────────────────────
    ->darkMode(true)    // el usuario puede alternar entre claro/oscuro

    // ── Navegación ───────────────────────────────────────────────────
    ->navigationGroups([
        'Inventario',
        'Ventas',
        'Clientes',
        'Auditoría',
        'Administración',
    ])

    // ... resto de la configuración
```

### Agrupar el menú de navegación

Actualmente todos los ítems del menú aparecen sueltos. Agregar grupos en cada Resource:

```php
// ProductResource.php
protected static ?string $navigationGroup = 'Inventario';
protected static ?string $navigationIcon  = 'heroicon-o-archive-box';

// MemberResource.php
protected static ?string $navigationGroup = 'Clientes';

// ManageSoldResource.php
protected static ?string $navigationGroup = 'Ventas';

// UserResource.php
protected static ?string $navigationGroup = 'Administración';
```

### Indicadores visuales de stock bajo en tabla

```php
// ProductResource.php — dentro de table()->columns([])
Tables\Columns\TextColumn::make('qty')
    ->label('Stock')
    ->sortable()
    ->badge()
    ->color(fn (int $state): string => match(true) {
        $state === 0   => 'danger',
        $state <= 10   => 'warning',
        default        => 'success',
    }),
```

### Estadísticas con tendencia (sparkline)

```php
// StatsOverviewWidget.php — dentro de getStats()
Stat::make('Ventas Hoy', 'S/. ' . number_format($salesToday->total ?? 0, 2))
    ->description(($salesToday->bills ?? 0) . ' facturas')
    ->descriptionIcon('heroicon-m-shopping-bag')
    ->color('success')
    ->chart([
        // últimos 7 días para el mini-gráfico
        ...SoldBilling::selectRaw("SUM(COALESCE(NULLIF(finaltotal,'')::numeric,0)) as t")
            ->whereDate('created_at', '>=', now()->subDays(6))
            ->groupByRaw("DATE(created_at)")
            ->orderByRaw("DATE(created_at)")
            ->pluck('t')
            ->map(fn($v) => round((float)$v, 2))
            ->toArray()
    ]),
```

---

## Prioridad de Implementación Sugerida

```
SPRINT 1 (correcciones críticas — hacer antes de producción):
  ✅ Área 2: Reemplazar rand() en bill_num           — 30 minutos
  ✅ Área 5: Migración de índices                    — 1 hora
  ✅ Área 1: Comando de limpieza de carritos          — 2 horas

SPRINT 2 (calidad de datos):
  ✅ Área 7: Activar soft-delete en Resources        — 1 hora
  ✅ Área 4: Eager loading en Resources              — 1 hora

SPRINT 3 (rendimiento y escala):
  ✅ Área 6: Lazy collection en exportaciones        — 2 horas
  ✅ Área 3: Migración de tipos monetarios           — 1 día (requiere pruebas)

SPRINT 4 (presentación):
  ✅ Área 8: Personalización visual de Filament      — 2 horas
```
