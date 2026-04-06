# Mejoras Sistema de Farmacia — Plan de Implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Corregir 8 áreas críticas del sistema: bugs de integridad de datos, performance, y personalización visual del panel Filament.

**Architecture:** Las correcciones se aplican en capas — primero bugs que pueden perder datos en producción (bill_num, índices, carritos), luego calidad de UI (soft-delete, eager loading), luego rendimiento en escala (reportes, tipos de columnas), y finalmente presentación visual de Filament.

**Tech Stack:** Laravel 11, Filament v3, PostgreSQL, Spatie Permission, Heroicons.

---

## Mapa de Archivos

| Archivo | Acción | Tarea |
|---|---|---|
| `app/Console/Commands/CleanStaleCartsCommand.php` | Crear | T1 |
| `routes/console.php` | Modificar | T1 |
| `app/Filament/Pages/PointOfSale.php` | Modificar (línea 199) | T2 |
| `database/migrations/xxxx_add_performance_indexes.php` | Crear | T3 |
| `app/Filament/Resources/ProductResource.php` | Modificar | T4, T5, T6 |
| `app/Filament/Resources/CategoryResource.php` | Modificar | T4, T6 |
| `app/Filament/Resources/RackResource.php` | Modificar | T4, T6 |
| `app/Filament/Resources/SupplierResource.php` | Modificar | T4, T6 |
| `app/Filament/Resources/MemberResource.php` | Modificar | T4, T6 |
| `app/Filament/Resources/UserResource.php` | Modificar | T4, T6 |
| `app/Filament/Resources/MedicineResource.php` | Modificar | T4, T6 |
| `app/Filament/Resources/ActivityLogResource.php` | Modificar | T4, T6 |
| `app/Filament/Pages/ReportsPage.php` | Modificar | T5 |
| `app/Filament/Widgets/StatsOverviewWidget.php` | Modificar | T5, T8 |
| `app/Providers/Filament/AdminPanelProvider.php` | Modificar | T7 |
| `database/migrations/xxxx_convert_money_columns_to_decimal.php` | Crear | T8 |

---

## Tarea 1: Comando de Limpieza de Carritos Vencidos

**Problema:** Stock se descuenta al agregar al carrito (no al cobrar). Si la sesión expira o el usuario cierra el navegador, el stock queda descontado sin venta registrada.

**Archivos:**
- Crear: `app/Console/Commands/CleanStaleCartsCommand.php`
- Modificar: `routes/console.php`

- [ ] **Paso 1: Crear el comando**

```php
<?php
// app/Console/Commands/CleanStaleCartsCommand.php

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
        $hours  = (int) $this->option('hours');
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

- [ ] **Paso 2: Verificar que el comando funciona manualmente**

```bash
php artisan carts:clean --hours=0
```

Salida esperada: `No hay carritos vencidos.` (si el carrito está vacío) o `Se limpiaron X items de carritos vencidos.`

- [ ] **Paso 3: Registrar en el scheduler**

Reemplazar el contenido de `routes/console.php`:

```php
<?php

use App\Console\Commands\CleanStaleCartsCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(CleanStaleCartsCommand::class)->hourly();
```

- [ ] **Paso 4: Verificar que el scheduler lista la tarea**

```bash
php artisan schedule:list
```

Salida esperada: ver `carts:clean` en la lista con frecuencia `Every hour`.

- [ ] **Paso 5: Commit**

```bash
git add app/Console/Commands/CleanStaleCartsCommand.php routes/console.php
git commit -m "feat: add carts:clean command to restore stock from abandoned carts"
```

---

## Tarea 2: Reemplazar rand() en bill_num

**Problema:** `rand(1000000, 9999999)` puede generar colisiones a partir de ~3000 ventas, rompiendo historial de ventas, impresión de facturas y devoluciones.

**Archivos:**
- Modificar: `app/Filament/Pages/PointOfSale.php` (línea 199)

- [ ] **Paso 1: Localizar la línea exacta**

Buscar en `app/Filament/Pages/PointOfSale.php` la línea:
```php
'bill_num' => (string) rand(1000000, 9999999),
```
Está dentro del método `processPayment()`, aprox. línea 199.

- [ ] **Paso 2: Reemplazar la generación de bill_num**

Cambiar esa línea por:

```php
'bill_num' => now()->format('Ymd') . '-' . str_pad(
    \App\Models\SoldBilling::whereDate('created_at', today())
        ->selectRaw('COUNT(DISTINCT bill_num) as cnt')
        ->value('cnt') + 1,
    4, '0', STR_PAD_LEFT
),
```

Esto genera facturas con formato `20260405-0001`, `20260405-0002`, etc. — únicos por día, ordenados, legibles.

- [ ] **Paso 3: Verificar visualmente**

Abrir el POS en el navegador, agregar un producto y procesar un pago de prueba. Verificar en la tabla `sold_billings` que `bill_num` tiene el formato `YYYYMMDD-NNNN`.

```bash
php artisan tinker --execute="echo \App\Models\SoldBilling::latest()->value('bill_num');"
```

- [ ] **Paso 4: Commit**

```bash
git add app/Filament/Pages/PointOfSale.php
git commit -m "fix: replace rand() with sequential date-based bill_num to prevent collisions"
```

---

## Tarea 3: Migración de Índices de Performance

**Problema:** Sin índices en columnas críticas (`user_id` en carts, `bill_num`/`created_at`/`member_id` en sold_billings/final_billings), PostgreSQL hace full table scan. Imperceptible ahora, lento con 100k+ registros.

**Archivos:**
- Crear: `database/migrations/` (nueva migración)

- [ ] **Paso 1: Crear la migración**

```bash
php artisan make:migration add_performance_indexes
```

Editar el archivo generado:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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
            $table->index(['member_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('carts', fn ($t) => $t->dropIndex(['user_id']));
        Schema::table('sold_billings', function (Blueprint $table) {
            $table->dropIndex(['bill_num']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['member_id']);
        });
        Schema::table('final_billings', function (Blueprint $table) {
            $table->dropIndex(['bill_num']);
            $table->dropIndex(['member_id']);
            $table->dropIndex(['created_at']);
        });
        Schema::table('products', fn ($t) => $t->dropIndex(['qty']));
        Schema::table('mwallet_histories', fn ($t) => $t->dropIndex(['member_id', 'type']));
    }
};
```

- [ ] **Paso 2: Ejecutar la migración**

```bash
php artisan migrate
```

Salida esperada: `Running migrations... DONE`.

- [ ] **Paso 3: Commit**

```bash
git add database/migrations/
git commit -m "perf: add missing indexes on carts, sold_billings, final_billings, products, mwallet_histories"
```

---

## Tarea 4: Eager Loading en Resources (N+1 Queries)

**Problema:** ProductResource carga `category`, `supplier` y `rack` con N+1 queries (101 queries para 50 productos). Igual en otros resources con relaciones.

**Archivos:**
- Modificar: `app/Filament/Resources/ProductResource.php`

- [ ] **Paso 1: Agregar getEloquentQuery() en ProductResource**

En `app/Filament/Resources/ProductResource.php`, después de la línea `protected static ?string $navigationIcon`:

```php
public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
{
    return parent::getEloquentQuery()
        ->with(['category', 'supplier', 'rack'])
        ->withoutGlobalScopes([\Illuminate\Database\Eloquent\SoftDeletingScope::class]);
}
```

> Nota: El `withoutGlobalScopes` aquí es necesario porque en la Tarea 6 agregaremos el `TrashedFilter` — si no se hace esto, el filtro de papelera no funciona.

- [ ] **Paso 2: Verificar con Tinker que no lanza N+1**

```bash
php artisan tinker --execute="\DB::enableQueryLog(); \App\Models\Product::with(['category','supplier','rack'])->paginate(50); \$log = \DB::getQueryLog(); echo count(\$log) . ' queries';"
```

Salida esperada: `3 queries` (products + categories + suppliers o similar), no 101.

- [ ] **Paso 3: Commit**

```bash
git add app/Filament/Resources/ProductResource.php
git commit -m "perf: add eager loading to ProductResource to fix N+1 queries"
```

---

## Tarea 5: Lazy Collection en Exportación de Reportes

**Problema:** `ReportsPage::getSalesRows()` usa `.get()` que carga todo en RAM. Con 50k–200k filas, puede agotar `memory_limit` de PHP.

**Archivos:**
- Modificar: `app/Filament/Pages/ReportsPage.php`
- Modificar: `app/Filament/Widgets/StatsOverviewWidget.php` (caché de stats)

- [ ] **Paso 1: Localizar el método exportCsv en ReportsPage**

```bash
grep -n "exportCsv\|->get()\|lazy()" "app/Filament/Pages/ReportsPage.php"
```

- [ ] **Paso 2: Reemplazar la exportación de ventas para usar lazy()**

En `app/Filament/Pages/ReportsPage.php`, dentro del método que genera el CSV de ventas, reemplazar el bloque que usa `.get()->map()` por streaming con `.lazy()`:

```php
public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
{
    $data = $this->form->getState();
    $this->reportType = $data['reportType'];
    $this->dateFrom   = $data['dateFrom'];
    $this->dateTo     = $data['dateTo'];

    $filename = 'reporte_' . $this->reportType . '_' . now()->format('Ymd') . '.csv';

    return response()->streamDownload(function () {
        $fp = fopen('php://output', 'w');
        fputs($fp, "\xEF\xBB\xBF"); // BOM para Excel con UTF-8

        if ($this->reportType === 'sales') {
            fputcsv($fp, ['Fecha', 'N° Factura', 'Producto', 'Cantidad', 'Precio Unit.', 'Total']);

            \App\Models\SoldBilling::whereBetween('created_at', [
                $this->dateFrom . ' 00:00:00',
                $this->dateTo . ' 23:59:59',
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
        }

        fclose($fp);
    }, $filename);
}
```

> **Nota:** Si el método exportCsv original maneja múltiples tipos de reporte (sales, cashflow, returns), agregar los otros bloques con `.lazy()` siguiendo el mismo patrón.

- [ ] **Paso 3: Agregar caché al StatsOverviewWidget**

En `app/Filament/Widgets/StatsOverviewWidget.php`, reemplazar el método `getStats()` completo:

```php
protected static ?string $pollingInterval = null; // desactiva el auto-refresh de Livewire

protected function getStats(): array
{
    $today      = now()->toDateString();
    $monthStart = now()->startOfMonth()->toDateString();

    $salesToday = \Illuminate\Support\Facades\Cache::remember(
        'stats_sales_today_' . $today,
        300,
        fn () => \App\Models\SoldBilling::whereDate('created_at', $today)
            ->whereNotNull('finaltotal')
            ->whereRaw("finaltotal != ''")
            ->select(
                \Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT bill_num) as bills'),
                \Illuminate\Support\Facades\DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")
            )
            ->first()
    );

    $salesMonth = \Illuminate\Support\Facades\Cache::remember(
        'stats_sales_month_' . $monthStart,
        300,
        fn () => \App\Models\SoldBilling::whereBetween('created_at', [$monthStart, now()])
            ->whereNotNull('finaltotal')
            ->whereRaw("finaltotal != ''")
            ->select(
                \Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT bill_num) as bills'),
                \Illuminate\Support\Facades\DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")
            )
            ->first()
    );

    $totalStock   = \App\Models\Product::sum('qty');
    $lowStock     = \App\Models\Product::where('qty', '<=', 10)->where('qty', '>', 0)->count();
    $totalClients = \App\Models\Member::where('status', 'Active')->count();
    $returnsMonth = \App\Models\ReturnMedicine::whereBetween('created_at', [$monthStart, now()])->count();

    return [
        Stat::make('Ventas Hoy', 'S/. ' . number_format((float) ($salesToday->total ?? 0), 2))
            ->description(($salesToday->bills ?? 0) . ' facturas emitidas hoy')
            ->descriptionIcon('heroicon-m-shopping-bag')
            ->color('success'),

        Stat::make('Ventas del Mes', 'S/. ' . number_format((float) ($salesMonth->total ?? 0), 2))
            ->description(($salesMonth->bills ?? 0) . ' facturas este mes')
            ->descriptionIcon('heroicon-m-chart-bar')
            ->color('primary'),

        Stat::make('Productos en Stock', number_format($totalStock))
            ->description($lowStock > 0 ? "{$lowStock} productos con stock bajo (≤10)" : 'Todo el stock en buen nivel')
            ->descriptionIcon('heroicon-m-archive-box')
            ->color($lowStock > 0 ? 'warning' : 'success'),

        Stat::make('Clientes Registrados', number_format($totalClients))
            ->description('Clientes activos')
            ->descriptionIcon('heroicon-m-users')
            ->color('info'),

        Stat::make('Devoluciones del Mes', number_format($returnsMonth))
            ->description('Devoluciones de clientes')
            ->descriptionIcon('heroicon-m-arrow-uturn-left')
            ->color($returnsMonth > 0 ? 'warning' : 'gray'),
    ];
}
```

- [ ] **Paso 4: Verificar que el Dashboard carga sin errores**

```bash
php artisan serve
```

Abrir `http://localhost:8000/admin` y verificar que los widgets del Dashboard se cargan.

- [ ] **Paso 5: Commit**

```bash
git add app/Filament/Pages/ReportsPage.php app/Filament/Widgets/StatsOverviewWidget.php
git commit -m "perf: use lazy() for CSV export and cache dashboard stats (5min TTL)"
```

---

## Tarea 6: Soft-Delete con UI de Recuperación

**Problema:** Product, Category, Rack, Supplier, Member, User tienen soft-delete pero sin UI para ver/restaurar registros eliminados. Los cajeros no pueden deshacer borrados accidentales.

**Archivos:**
- Modificar: `app/Filament/Resources/ProductResource.php`
- Modificar: `app/Filament/Resources/CategoryResource.php`
- Modificar: `app/Filament/Resources/RackResource.php`
- Modificar: `app/Filament/Resources/SupplierResource.php`
- Modificar: `app/Filament/Resources/MemberResource.php`
- Modificar: `app/Filament/Resources/UserResource.php`

- [ ] **Paso 1: Agregar TrashedFilter y RestoreAction en ProductResource**

En `app/Filament/Resources/ProductResource.php`, dentro del método `table()`:

Reemplazar el bloque `->filters([])` por:

```php
->filters([
    Tables\Filters\TrashedFilter::make()
        ->label('Registros eliminados')
        ->placeholder('Activos')
        ->trueLabel('Solo eliminados')
        ->falseLabel('Incluir eliminados'),
])
```

Reemplazar el bloque `->actions([Tables\Actions\EditAction::make()])` por:

```php
->actions([
    Tables\Actions\EditAction::make(),
    Tables\Actions\RestoreAction::make(),
    Tables\Actions\ForceDeleteAction::make(),
])
```

Reemplazar el bloque `->bulkActions(...)` por:

```php
->bulkActions([
    Tables\Actions\BulkActionGroup::make([
        Tables\Actions\DeleteBulkAction::make(),
        Tables\Actions\RestoreBulkAction::make(),
        Tables\Actions\ForceDeleteBulkAction::make(),
    ]),
])
```

> **Nota:** `getEloquentQuery()` ya fue agregado en Tarea 4 con `withoutGlobalScopes([SoftDeletingScope::class])` — eso permite que el `TrashedFilter` funcione. Sin eso, el filtro de papelera no mostraría los eliminados.

- [ ] **Paso 2: Repetir el mismo patrón en CategoryResource**

En `app/Filament/Resources/CategoryResource.php`:

1. Agregar `getEloquentQuery()`:

```php
public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
{
    return parent::getEloquentQuery()
        ->withoutGlobalScopes([\Illuminate\Database\Eloquent\SoftDeletingScope::class]);
}
```

2. Reemplazar `->filters([])` por:

```php
->filters([
    Tables\Filters\TrashedFilter::make()
        ->label('Registros eliminados')
        ->placeholder('Activos')
        ->trueLabel('Solo eliminados')
        ->falseLabel('Incluir eliminados'),
])
```

3. Reemplazar `->actions([Tables\Actions\EditAction::make()])` por:

```php
->actions([
    Tables\Actions\EditAction::make(),
    Tables\Actions\RestoreAction::make(),
    Tables\Actions\ForceDeleteAction::make(),
])
```

4. Reemplazar bulkActions por:

```php
->bulkActions([
    Tables\Actions\BulkActionGroup::make([
        Tables\Actions\DeleteBulkAction::make(),
        Tables\Actions\RestoreBulkAction::make(),
        Tables\Actions\ForceDeleteBulkAction::make(),
    ]),
])
```

- [ ] **Paso 3: Repetir en RackResource, SupplierResource, MemberResource, UserResource**

Aplicar exactamente el mismo patrón de los Pasos 1–2 en:
- `app/Filament/Resources/RackResource.php`
- `app/Filament/Resources/SupplierResource.php`
- `app/Filament/Resources/MemberResource.php`
- `app/Filament/Resources/UserResource.php`

Cada uno necesita:
1. `getEloquentQuery()` con `withoutGlobalScopes([SoftDeletingScope::class])`
2. `TrashedFilter` en `->filters([])`
3. `RestoreAction` + `ForceDeleteAction` en `->actions([])`
4. `RestoreBulkAction` + `ForceDeleteBulkAction` en `->bulkActions()`

- [ ] **Paso 4: Verificar en el browser**

Abrir `/admin/products`, borrar un producto, luego usar el filtro "Solo eliminados" para verlo y restaurarlo.

- [ ] **Paso 5: Commit**

```bash
git add app/Filament/Resources/ProductResource.php \
        app/Filament/Resources/CategoryResource.php \
        app/Filament/Resources/RackResource.php \
        app/Filament/Resources/SupplierResource.php \
        app/Filament/Resources/MemberResource.php \
        app/Filament/Resources/UserResource.php
git commit -m "feat: add trash filter and restore actions to Resources with soft-delete"
```

---

## Tarea 7: Personalización Visual de Filament (UI/UX)

**Problema:** El panel usa configuración mínima — solo color Amber, sin marca, sin dark mode, sin grupos de navegación organizados, iconos genéricos `heroicon-o-rectangle-stack` en todos los resources.

**Archivos:**
- Modificar: `app/Providers/Filament/AdminPanelProvider.php`
- Modificar: `app/Filament/Resources/ProductResource.php`
- Modificar: `app/Filament/Resources/CategoryResource.php`
- Modificar: `app/Filament/Resources/RackResource.php`
- Modificar: `app/Filament/Resources/SupplierResource.php`
- Modificar: `app/Filament/Resources/MemberResource.php`
- Modificar: `app/Filament/Resources/UserResource.php`
- Modificar: `app/Filament/Resources/MedicineResource.php`
- Modificar: `app/Filament/Resources/ActivityLogResource.php`

### Sub-tarea 7a: AdminPanelProvider — colores, marca, dark mode y nav groups

- [ ] **Paso 1: Actualizar AdminPanelProvider**

Reemplazar el bloque completo del método `panel()` en `app/Providers/Filament/AdminPanelProvider.php`:

```php
public function panel(Panel $panel): Panel
{
    return $panel
        ->default()
        ->id('admin')
        ->path('admin')
        ->login()
        ->profile()

        // ── Marca ────────────────────────────────────────────────────────
        ->brandName('Farmacia')

        // ── Colores (verde = farmacia, salud) ────────────────────────────
        ->colors([
            'primary' => Color::Emerald,
            'danger'  => Color::Rose,
            'warning' => Color::Amber,
            'success' => Color::Green,
            'info'    => Color::Blue,
            'gray'    => Color::Slate,
        ])

        // ── Modo oscuro (el usuario puede alternar) ──────────────────────
        ->darkMode(true)

        // ── Grupos de navegación (orden del menú lateral) ────────────────
        ->navigationGroups([
            'Inventario',
            'Clientes',
            'Devoluciones',
            'Auditoría',
            'Administración',
        ])

        ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
        ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
        ->pages([
            Pages\Dashboard::class,
        ])
        ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
        ->widgets([
            StatsOverviewWidget::class,
            MonthlySalesChart::class,
            MonthlyPurchasesChart::class,
            Widgets\AccountWidget::class,
        ])
        ->middleware([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
            DisableBladeIconComponents::class,
            DispatchServingFilamentEvent::class,
        ])
        ->plugins([
            FilamentShieldPlugin::make(),
        ])
        ->authMiddleware([
            Authenticate::class,
        ]);
}
```

### Sub-tarea 7b: Grupos y iconos de navegación en cada Resource

- [ ] **Paso 2: ProductResource — grupo Inventario, icono y badge de stock**

En `app/Filament/Resources/ProductResource.php`, reemplazar las propiedades de navegación y la columna `qty`:

```php
protected static ?string $model = Product::class;
protected static ?string $navigationIcon  = 'heroicon-o-archive-box';
protected static ?string $navigationGroup = 'Inventario';
protected static ?string $navigationLabel = 'Productos';
protected static ?int    $navigationSort  = 10;
```

Dentro de `table()->columns([])`, reemplazar la columna `qty`:

```php
Tables\Columns\TextColumn::make('qty')
    ->label('Stock')
    ->numeric()
    ->sortable()
    ->badge()
    ->color(fn (int $state): string => match (true) {
        $state === 0  => 'danger',
        $state <= 10  => 'warning',
        default       => 'success',
    }),
```

- [ ] **Paso 3: MedicineResource — grupo Inventario**

En `app/Filament/Resources/MedicineResource.php`:

```php
protected static ?string $model = Medicine::class;
protected static ?string $navigationIcon  = 'heroicon-o-beaker';
protected static ?string $navigationGroup = 'Inventario';
protected static ?string $navigationLabel = 'Medicamentos';
protected static ?int    $navigationSort  = 11;
```

- [ ] **Paso 4: CategoryResource — grupo Inventario, ocultar user_id**

En `app/Filament/Resources/CategoryResource.php`:

```php
protected static ?string $model = Category::class;
protected static ?string $navigationIcon  = 'heroicon-o-tag';
protected static ?string $navigationGroup = 'Inventario';
protected static ?string $navigationLabel = 'Categorías';
protected static ?int    $navigationSort  = 12;
```

En el método `table()->columns([])`, reemplazar la columna `user_id` (que muestra un número crudo) con una columna oculta:

```php
// Eliminar completamente la columna user_id del table()
// Queda solo: name + deleted_at + created_at + updated_at
```

En el form, reemplazar el campo `user_id` por uno oculto que se auto-rellena:

```php
Forms\Components\Hidden::make('user_id')
    ->default(auth()->id()),
```

- [ ] **Paso 5: RackResource — grupo Inventario, ocultar user_id**

En `app/Filament/Resources/RackResource.php`:

```php
protected static ?string $model = Rack::class;
protected static ?string $navigationIcon  = 'heroicon-o-squares-2x2';
protected static ?string $navigationGroup = 'Inventario';
protected static ?string $navigationLabel = 'Estantes';
protected static ?int    $navigationSort  = 13;
```

En `table()->columns([])`: eliminar la columna `user_id`.

En `form()->schema([])`: reemplazar `TextInput::make('user_id')->numeric()` por:

```php
Forms\Components\Hidden::make('user_id')
    ->default(auth()->id()),
```

- [ ] **Paso 6: SupplierResource — grupo Inventario, ocultar user_id**

En `app/Filament/Resources/SupplierResource.php`:

```php
protected static ?string $model = Supplier::class;
protected static ?string $navigationIcon  = 'heroicon-o-truck';
protected static ?string $navigationGroup = 'Inventario';
protected static ?string $navigationLabel = 'Proveedores';
protected static ?int    $navigationSort  = 14;
```

En `table()->columns([])`: eliminar la columna `user_id`.

En `form()->schema([])`: reemplazar `TextInput::make('user_id')->numeric()` por:

```php
Forms\Components\Hidden::make('user_id')
    ->default(auth()->id()),
```

- [ ] **Paso 7: MemberResource — grupo Clientes**

En `app/Filament/Resources/MemberResource.php`:

```php
protected static ?string $model = Member::class;
protected static ?string $navigationIcon  = 'heroicon-o-user-group';
protected static ?string $navigationGroup = 'Clientes';
protected static ?string $navigationLabel = 'Clientes';
protected static ?int    $navigationSort  = 30;
```

En `table()->columns([])`, ocultar columnas de debug (`photo`, `ip_address`, `login_ip`, `otp`, `reg_code`):

```php
Tables\Columns\TextColumn::make('member_id')
    ->label('ID')
    ->searchable(),
Tables\Columns\TextColumn::make('name')
    ->label('Nombre')
    ->searchable(),
Tables\Columns\TextColumn::make('mobile')
    ->label('Teléfono')
    ->searchable(),
Tables\Columns\TextColumn::make('email')
    ->searchable(),
Tables\Columns\TextColumn::make('status')
    ->label('Estado')
    ->badge()
    ->color(fn (string $state): string => match ($state) {
        'Active'  => 'success',
        'Pending' => 'warning',
        default   => 'gray',
    }),
Tables\Columns\TextColumn::make('last_login')
    ->label('Último Login')
    ->dateTime('d/m/Y H:i')
    ->sortable()
    ->toggleable(isToggledHiddenByDefault: true),
Tables\Columns\TextColumn::make('created_at')
    ->label('Registrado')
    ->dateTime('d/m/Y')
    ->sortable()
    ->toggleable(isToggledHiddenByDefault: true),
```

- [ ] **Paso 8: UserResource — grupo Administración**

En `app/Filament/Resources/UserResource.php`:

```php
protected static ?string $model = User::class;
protected static ?string $navigationIcon  = 'heroicon-o-users';
protected static ?string $navigationGroup = 'Administración';
protected static ?string $navigationLabel = 'Usuarios del sistema';
protected static ?int    $navigationSort  = 50;
```

En `table()->columns([])`, agregar badge al status:

```php
Tables\Columns\TextColumn::make('name')
    ->searchable(),
Tables\Columns\TextColumn::make('username')
    ->searchable(),
Tables\Columns\TextColumn::make('email')
    ->searchable(),
Tables\Columns\TextColumn::make('mobile')
    ->searchable(),
Tables\Columns\TextColumn::make('status')
    ->badge()
    ->color(fn (string $state): string => match ($state) {
        'Active'   => 'success',
        'Inactive' => 'danger',
        default    => 'gray',
    }),
Tables\Columns\TextColumn::make('created_at')
    ->dateTime('d/m/Y')
    ->sortable()
    ->toggleable(isToggledHiddenByDefault: true),
```

- [ ] **Paso 9: ActivityLogResource — grupo Administración**

En `app/Filament/Resources/ActivityLogResource.php`:

```php
protected static ?string $model = ActivityLog::class;
protected static ?string $navigationIcon  = 'heroicon-o-clipboard-document-list';
protected static ?string $navigationGroup = 'Administración';
protected static ?string $navigationLabel = 'Registro de Actividad';
protected static ?int    $navigationSort  = 51;
```

- [ ] **Paso 10: Verificar que el menú lateral tiene la estructura correcta**

Abrir `/admin` en el navegador. El menú lateral debe mostrar:
- POS (sin grupo, arriba de todo, sort 1)
- **Inventario**: Productos, Medicamentos, Categorías, Estantes, Proveedores
- **Clientes**: Clientes
- **Devoluciones**: Devoluciones de Clientes, Devoluciones a Proveedores
- **Auditoría**: Historial de Ventas, Historial Devoluciones Clientes, Historial Devoluciones Proveedores
- **Administración**: Usuarios del sistema, Registro de Actividad
- Reportes (sin grupo, sort 30)

- [ ] **Paso 11: Commit**

```bash
git add app/Providers/Filament/AdminPanelProvider.php \
        app/Filament/Resources/ProductResource.php \
        app/Filament/Resources/MedicineResource.php \
        app/Filament/Resources/CategoryResource.php \
        app/Filament/Resources/RackResource.php \
        app/Filament/Resources/SupplierResource.php \
        app/Filament/Resources/MemberResource.php \
        app/Filament/Resources/UserResource.php \
        app/Filament/Resources/ActivityLogResource.php
git commit -m "feat: Filament UI — emerald theme, dark mode, nav groups, icons, stock badges"
```

---

## Tarea 8: Migración de Columnas Monetarias a DECIMAL

**Problema:** Todos los campos de dinero (`mrp`, `price`, `finaltotal`, etc.) son `string` en PostgreSQL. Causa ordenamiento lexicográfico incorrecto y requiere `NULLIF(col, '')::numeric` en cada query de agregación.

> **Advertencia:** Esta migración altera tipos de columnas con datos en producción. Hacer backup de la DB antes de ejecutar en producción.

**Archivos:**
- Crear: `database/migrations/` (nueva migración)
- Modificar: `app/Filament/Widgets/StatsOverviewWidget.php` (simplificar queries post-migración)

- [ ] **Paso 1: Crear la migración**

```bash
php artisan make:migration convert_money_columns_to_decimal
```

Editar el archivo generado:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Limpiar strings vacíos antes de cambiar el tipo
        DB::statement("UPDATE products SET mrp = NULL WHERE mrp = ''");
        DB::statement("UPDATE products SET price = NULL WHERE price = ''");
        DB::statement("UPDATE products SET price_one_piece = NULL WHERE price_one_piece = ''");
        DB::statement("UPDATE products SET onlyprice = NULL WHERE onlyprice = ''");
        DB::statement("UPDATE products SET discount = NULL WHERE discount = ''");
        DB::statement("UPDATE products SET tax = NULL WHERE tax = ''");

        DB::statement("UPDATE sold_billings SET unitprice = NULL WHERE unitprice = ''");
        DB::statement("UPDATE sold_billings SET finaldiscount = NULL WHERE finaldiscount = ''");
        DB::statement("UPDATE sold_billings SET finaltax = NULL WHERE finaltax = ''");
        DB::statement("UPDATE sold_billings SET finaltotal = NULL WHERE finaltotal = ''");
        DB::statement("UPDATE sold_billings SET cashback = NULL WHERE cashback = ''");
        DB::statement("UPDATE sold_billings SET price = NULL WHERE price = ''");

        DB::statement("UPDATE final_billings SET unitprice = NULL WHERE unitprice = ''");
        DB::statement("UPDATE final_billings SET finaldiscount = NULL WHERE finaldiscount = ''");
        DB::statement("UPDATE final_billings SET finaltax = NULL WHERE finaltax = ''");
        DB::statement("UPDATE final_billings SET finaltotal = NULL WHERE finaltotal = ''");
        DB::statement("UPDATE final_billings SET cashback = NULL WHERE cashback = ''");
        DB::statement("UPDATE final_billings SET price = NULL WHERE price = ''");

        DB::statement("UPDATE carts SET tprice = NULL WHERE tprice = ''");
        DB::statement("UPDATE carts SET price = NULL WHERE price = ''");
        DB::statement("UPDATE carts SET discount = NULL WHERE discount = ''");
        DB::statement("UPDATE carts SET tax = NULL WHERE tax = ''");

        // Convertir tipos con USING para PostgreSQL
        DB::statement("ALTER TABLE products ALTER COLUMN mrp TYPE decimal(12,2) USING mrp::decimal");
        DB::statement("ALTER TABLE products ALTER COLUMN price TYPE decimal(12,2) USING price::decimal");
        DB::statement("ALTER TABLE products ALTER COLUMN price_one_piece TYPE decimal(12,4) USING price_one_piece::decimal");
        DB::statement("ALTER TABLE products ALTER COLUMN onlyprice TYPE decimal(12,2) USING onlyprice::decimal");
        DB::statement("ALTER TABLE products ALTER COLUMN discount TYPE decimal(5,2) USING discount::decimal");
        DB::statement("ALTER TABLE products ALTER COLUMN tax TYPE decimal(5,2) USING tax::decimal");

        foreach (['sold_billings', 'final_billings'] as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN unitprice TYPE decimal(12,2) USING unitprice::decimal");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN finaldiscount TYPE decimal(5,2) USING finaldiscount::decimal");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN finaltax TYPE decimal(5,2) USING finaltax::decimal");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN finaltotal TYPE decimal(12,2) USING finaltotal::decimal");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN cashback TYPE decimal(12,2) USING cashback::decimal");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN price TYPE decimal(12,2) USING price::decimal");
        }

        DB::statement("ALTER TABLE carts ALTER COLUMN tprice TYPE decimal(12,2) USING tprice::decimal");
        DB::statement("ALTER TABLE carts ALTER COLUMN price TYPE decimal(12,2) USING price::decimal");
        DB::statement("ALTER TABLE carts ALTER COLUMN discount TYPE decimal(5,2) USING discount::decimal");
        DB::statement("ALTER TABLE carts ALTER COLUMN tax TYPE decimal(5,2) USING tax::decimal");
    }

    public function down(): void
    {
        // Revertir a string (solo si es necesario hacer rollback)
        DB::statement("ALTER TABLE products ALTER COLUMN mrp TYPE varchar(200) USING mrp::text");
        DB::statement("ALTER TABLE products ALTER COLUMN price TYPE varchar(150) USING price::text");
        DB::statement("ALTER TABLE products ALTER COLUMN price_one_piece TYPE varchar(255) USING price_one_piece::text");
        DB::statement("ALTER TABLE products ALTER COLUMN onlyprice TYPE varchar(255) USING onlyprice::text");
        DB::statement("ALTER TABLE products ALTER COLUMN discount TYPE varchar(200) USING discount::text");
        DB::statement("ALTER TABLE products ALTER COLUMN tax TYPE varchar(200) USING tax::text");
    }
};
```

- [ ] **Paso 2: Ejecutar en entorno de test primero**

```bash
php artisan migrate --database=pgsql_test 2>/dev/null || php artisan migrate
```

Verificar que no haya errores de conversión:

```bash
php artisan tinker --execute="\App\Models\SoldBilling::selectRaw('SUM(COALESCE(finaltotal,0)) as total')->value('total');"
```

Salida esperada: un número decimal, no un error de tipo.

- [ ] **Paso 3: Simplificar las queries en StatsOverviewWidget**

Después de confirmar que la migración funcionó, en `app/Filament/Widgets/StatsOverviewWidget.php` reemplazar los raw SQL que usan `NULLIF`:

```php
// ANTES:
DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")

// DESPUÉS (ya es decimal, no necesita cast):
DB::raw('SUM(COALESCE(finaltotal, 0)) as total')
```

Aplicar este mismo cambio en cualquier otro lugar del código que use `NULLIF(finaltotal, '')::numeric` o `NULLIF(price, '')::numeric`. Buscar con:

```bash
grep -rn "NULLIF" app/
```

- [ ] **Paso 4: Correr los tests**

```bash
php artisan test
```

Salida esperada: todos los tests pasan.

- [ ] **Paso 5: Commit**

```bash
git add database/migrations/ app/Filament/Widgets/StatsOverviewWidget.php
git commit -m "fix: convert money columns from string to decimal(12,2) in products, carts, billings"
```

---

## Orden de Ejecución Recomendado

```
SPRINT 1 — Antes de producción (bugs críticos):
  Tarea 2: bill_num sin colisiones           ~30 min
  Tarea 3: Índices de performance            ~1 hora
  Tarea 1: Limpieza de carritos vencidos     ~1 hora

SPRINT 2 — Calidad de UI:
  Tarea 6: Soft-delete con UI de recuperación  ~1.5 horas
  Tarea 4: Eager loading N+1                   ~30 min

SPRINT 3 — Rendimiento en escala:
  Tarea 5: Lazy collection + caché de stats    ~1.5 horas
  Tarea 8: Migración tipos monetarios          ~2-4 horas (con pruebas)

SPRINT 4 — Presentación visual:
  Tarea 7: Personalización visual Filament     ~2 horas
```
