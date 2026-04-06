<x-filament-panels::page>

    {{-- Print bill trigger --}}
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-print-bill', (event) => {
                window.open('/billing/print/' + event.billNum, '_blank', 'width=800,height=600');
            });
        });
    </script>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- LEFT: Product Search + Cart --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Product Search --}}
            <x-filament::section>
                <x-slot name="heading">Buscar Producto</x-slot>

                <div class="relative">
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="text"
                            wire:model.live.debounce.300ms="productSearch"
                            placeholder="Escriba el nombre del producto..."
                            autocomplete="off"
                        />
                    </x-filament::input.wrapper>

                    @if (count($productResults) > 0)
                        <div class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
                            @foreach ($productResults as $product)
                                <button
                                    wire:click="selectProduct({{ $product['id'] }})"
                                    class="flex w-full items-center justify-between px-4 py-2 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                                >
                                    <span class="font-medium">{{ $product['name'] }}</span>
                                    <span class="text-xs text-gray-500">
                                        Lote: {{ $product['batch_no'] ?? '-' }} &nbsp;|&nbsp;
                                        Stock: {{ $product['qty'] }} &nbsp;|&nbsp;
                                        S/. {{ number_format((float)$product['price_one_piece'], 2) }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-filament::section>

            {{-- Cart Table --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center justify-between w-full">
                        <span>Carrito de Compra</span>
                        @if ($this->getCartItems()->count() > 0)
                            <x-filament::button
                                wire:click="clearCart"
                                color="danger"
                                size="sm"
                                icon="heroicon-m-trash"
                                wire:confirm="¿Limpiar todo el carrito?"
                            >
                                Limpiar
                            </x-filament::button>
                        @endif
                    </div>
                </x-slot>

                @php $cartItems = $this->getCartItems(); @endphp

                @if ($cartItems->isEmpty())
                    <p class="text-center text-sm text-gray-400 py-4">El carrito está vacío. Busque un producto arriba.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-gray-200 dark:border-gray-700 text-left text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="pb-2 pr-4">Medicamento</th>
                                    <th class="pb-2 pr-4 text-center">Cant.</th>
                                    <th class="pb-2 pr-4 text-right">Precio Unit.</th>
                                    <th class="pb-2 pr-4 text-right">Desc.%</th>
                                    <th class="pb-2 pr-4 text-right">Tax%</th>
                                    <th class="pb-2 pr-4 text-right">Total</th>
                                    <th class="pb-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($cartItems as $item)
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">{{ $item->product?->name ?? '—' }}</td>
                                        <td class="py-2 pr-4 text-center">{{ $item->quantity }}</td>
                                        <td class="py-2 pr-4 text-right">S/. {{ number_format((float)$item->price, 2) }}</td>
                                        <td class="py-2 pr-4 text-right">{{ $item->discount ?? 0 }}%</td>
                                        <td class="py-2 pr-4 text-right">{{ $item->tax ?? 0 }}%</td>
                                        <td class="py-2 pr-4 text-right font-semibold">S/. {{ number_format((float)$item->tprice, 2) }}</td>
                                        <td class="py-2">
                                            <x-filament::icon-button
                                                wire:click="removeItem({{ $item->id }})"
                                                icon="heroicon-m-trash"
                                                color="danger"
                                                size="sm"
                                                wire:confirm="¿Eliminar este ítem?"
                                            />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-gray-300 dark:border-gray-600">
                                <tr>
                                    <td colspan="5" class="pt-3 pr-4 text-right font-semibold text-gray-600 dark:text-gray-300">Subtotal:</td>
                                    <td class="pt-3 pr-4 text-right font-bold text-lg">S/. {{ number_format($subtotal, 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{-- RIGHT: Customer + Payment Panel --}}
        <div class="space-y-4">

            {{-- Customer Section --}}
            <x-filament::section>
                <x-slot name="heading">Cliente</x-slot>

                <div class="space-y-3">
                    {{-- Customer Type --}}
                    <div>
                        <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">Tipo de Cliente</label>
                        <select wire:model.live="cusType" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:bg-gray-800 dark:border-gray-600">
                            <option value="Walk-in">Walk-in (Sin ID)</option>
                            <option value="Old">Cliente Registrado</option>
                            <option value="New">Nuevo Cliente</option>
                        </select>
                    </div>

                    {{-- Member ID (only for Old/New) --}}
                    @if ($cusType !== 'Walk-in')
                        <div>
                            <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">
                                ID de Cliente
                                @if ($memberFound)
                                    <span class="ml-1 text-green-500">✓ Encontrado</span>
                                @endif
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="text"
                                    wire:model.live.debounce.500ms="memberId"
                                    placeholder="ID del cliente..."
                                />
                            </x-filament::input.wrapper>
                        </div>
                    @endif

                    {{-- Name --}}
                    <div>
                        <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">Nombre</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="customerName" placeholder="Nombre del cliente..." />
                        </x-filament::input.wrapper>
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">Teléfono</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="customerPhone" placeholder="Teléfono..." />
                        </x-filament::input.wrapper>
                    </div>

                    {{-- Doctor --}}
                    <div>
                        <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">Médico (opcional)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model="doctorName" placeholder="Nombre del médico..." />
                        </x-filament::input.wrapper>
                    </div>

                    {{-- Wallet Balance --}}
                    @if ($memberFound)
                        <div class="rounded-lg bg-green-50 dark:bg-green-900/20 px-3 py-2 text-sm">
                            <span class="text-gray-600 dark:text-gray-300">Saldo Monedero:</span>
                            <span class="font-bold text-green-700 dark:text-green-400 ml-1">S/. {{ number_format($walletBalance, 2) }}</span>
                        </div>
                    @endif
                </div>
            </x-filament::section>

            {{-- Payment Panel --}}
            <x-filament::section>
                <x-slot name="heading">Cobro</x-slot>

                <div class="space-y-3">
                    {{-- Discount % --}}
                    <div>
                        <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">Descuento Global (%)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="number"
                                wire:model.live="totalDiscount"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="0"
                                @if ($cashbackAmount > 0) disabled @endif
                            />
                        </x-filament::input.wrapper>
                    </div>

                    {{-- Tax % --}}
                    <div>
                        <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">Impuesto Global (%)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="number"
                                wire:model.live="totalTax"
                                min="0"
                                step="0.01"
                                placeholder="0"
                                @if ($cashbackAmount > 0) disabled @endif
                            />
                        </x-filament::input.wrapper>
                    </div>

                    {{-- mWallet cashback deduction --}}
                    @if ($memberFound && $walletBalance > 0)
                        <div>
                            <label class="text-xs font-medium text-gray-700 dark:text-gray-300 block mb-1">
                                Usar Monedero (S/. disponible: {{ number_format($walletBalance, 2) }})
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="number"
                                    wire:model.live="cashbackAmount"
                                    min="0"
                                    max="{{ $walletBalance }}"
                                    step="0.01"
                                    placeholder="0.00"
                                />
                            </x-filament::input.wrapper>
                        </div>
                    @endif

                    {{-- Add cashback toggle --}}
                    @if ($memberFound)
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="checkbox" wire:model="addCashback" class="rounded" />
                            <span>Acreditar cashback al monedero al finalizar</span>
                        </label>
                    @endif

                    {{-- Totals Summary --}}
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-3 space-y-1 text-sm">
                        <div class="flex justify-between text-gray-600 dark:text-gray-300">
                            <span>Subtotal:</span>
                            <span>S/. {{ number_format($subtotal, 2) }}</span>
                        </div>
                        @if ($cashbackAmount > 0)
                            <div class="flex justify-between text-amber-600">
                                <span>- Monedero:</span>
                                <span>- S/. {{ number_format($cashbackAmount, 2) }}</span>
                            </div>
                        @endif
                        @if ($totalDiscount > 0)
                            <div class="flex justify-between text-red-500">
                                <span>- Descuento ({{ $totalDiscount }}%):</span>
                                <span>- S/. {{ number_format($subtotal * $totalDiscount / 100, 2) }}</span>
                            </div>
                        @endif
                        @if ($totalTax > 0)
                            <div class="flex justify-between text-blue-500">
                                <span>+ Impuesto ({{ $totalTax }}%):</span>
                                <span>+ S/. {{ number_format($taxAmount, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between font-bold text-lg border-t border-gray-200 dark:border-gray-700 pt-2 mt-2">
                            <span>TOTAL A PAGAR:</span>
                            <span class="text-primary-600">S/. {{ number_format($paidAmount, 2) }}</span>
                        </div>
                    </div>

                    {{-- Payment Button --}}
                    <x-filament::button
                        wire:click="processPayment"
                        class="w-full"
                        size="xl"
                        icon="heroicon-m-banknotes"
                        wire:confirm="¿Confirmar la venta por S/. {{ number_format($paidAmount, 2) }}?"
                    >
                        Procesar Pago
                    </x-filament::button>
                </div>
            </x-filament::section>

        </div>
    </div>

</x-filament-panels::page>
