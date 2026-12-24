<x-layouts.base title="Self-Ordering Kiosk">
    @push('head')
        <style>
            /* Keep transient messages clear of the assistant and the checkout action. */
            #flash-toasts-data + [aria-live="polite"] {
                bottom: 10rem;
                max-width: min(24rem, 100vw - 2rem);
                pointer-events: none;
            }
            #flash-toasts-data + [aria-live="polite"] button {
                pointer-events: auto;
            }
        </style>
    @endpush

    <script type="application/json" id="kiosk-initial-data">
        {!! json_encode([
            'device' => $device,
            'isLocalDemo' => $isLocalDemo,
            'settings' => $settings,
            'categories' => $categories,
        ], JSON_HEX_TAG) !!}
    </script>

    <div
        x-data="kioskApp('kiosk-initial-data')"
        class="kiosk-shell relative flex min-h-screen flex-col bg-background text-foreground select-none"
    >
        {{-- 1. WELCOME SCREEN --}}
        <template x-if="screen === 'welcome'">
            <div class="relative flex min-h-dvh flex-col items-center justify-between gap-8 p-6 md:p-10">
                <div class="flex w-full max-w-6xl items-center justify-between text-xs text-muted-foreground">
                    <button
                        type="button"
                        @click="registerTopLeftTap()"
                        class="rounded-lg px-2 py-1 text-left opacity-70 hover:opacity-100"
                        title="Ketuk 5x untuk keluar mode Kiosk"
                    >
                        <span x-text="device.name || 'Kiosk'"></span>
                    </button>
                    <span>Self-Ordering Kiosk</span>
                </div>

                <div class="kiosk-intro flex max-w-md flex-col items-center text-center">
                    <div class="mb-5 flex size-20 items-center justify-center rounded-2xl bg-crema text-white shadow-xl">
                        <x-icon name="coffee" class="size-10" />
                    </div>
                    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl" x-text="settings.cafe_name"></h1>
                    <p class="mt-3 text-base text-muted-foreground">
                        Pesan kopi favorit Anda dengan cepat tanpa antre di kasir.
                    </p>
                    <button
                        type="button"
                        @click="startOrdering()"
                        class="mt-8 inline-flex min-h-14 items-center justify-center rounded-2xl bg-crema px-10 py-4 text-lg font-bold text-white shadow-lg transition hover:bg-crema/90 active:scale-95"
                    >
                        Mulai Pesan
                    </button>
                </div>

                <p class="max-w-[60%] text-center text-xs text-muted-foreground">
                    Ketuk tombol di atas untuk memulai pesanan Anda
                </p>
            </div>
        </template>

        {{-- 2. ORDER TYPE SCREEN --}}
        <template x-if="screen === 'order_type'">
            <div class="flex min-h-dvh flex-col items-center justify-center px-4 py-12">
                <div class="kiosk-intro w-full max-w-2xl text-center">
                    <h2 class="text-3xl font-extrabold tracking-tight">Mau nikmati di mana?</h2>
                    <p class="mt-2 text-sm text-muted-foreground">Masukkan nama jika ingin dipanggil, lalu pilih tipe pesanan.</p>

                    <div class="mx-auto mt-6 max-w-sm rounded-2xl border border-border bg-card p-4 text-left">
                        <label for="kiosk_customer_name" class="block text-xs font-semibold text-foreground">
                            Nama Panggilan untuk Antrean (Opsional)
                        </label>
                        <input
                            id="kiosk_customer_name"
                            type="text"
                            x-model="customerName"
                            maxlength="80"
                            placeholder="Contoh: Rafi"
                            class="mt-2 flex h-11 w-full rounded-xl border border-input bg-background px-3.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    </div>

                    <div class="kiosk-types mt-6 grid grid-cols-2 gap-3 sm:gap-4">
                        <button
                            type="button"
                            @click="chooseOrderType('dine_in')"
                            class="group flex flex-col items-center justify-center rounded-2xl border border-border bg-card px-2 py-5 text-center sm:p-8 transition hover:border-amber-500/60 hover:bg-card/80 active:scale-[0.98]"
                        >
                            <div class="mb-4 flex size-14 items-center justify-center rounded-2xl bg-muted text-foreground group-hover:bg-crema group-hover:text-white transition">
                                <x-icon name="store" class="size-7" />
                            </div>
                            <div class="text-xl font-bold">Dine-In</div>
                            <div class="mt-1 text-xs text-muted-foreground">Makan di tempat</div>
                        </button>

                        <button
                            type="button"
                            @click="chooseOrderType('takeaway')"
                            class="group flex flex-col items-center justify-center rounded-2xl border border-border bg-card px-2 py-5 text-center sm:p-8 transition hover:border-amber-500/60 hover:bg-card/80 active:scale-[0.98]"
                        >
                            <div class="mb-4 flex size-14 items-center justify-center rounded-2xl bg-muted text-foreground group-hover:bg-crema group-hover:text-white transition">
                                <x-icon name="shopping-bag" class="size-7" />
                            </div>
                            <div class="text-xl font-bold">Takeaway</div>
                            <div class="mt-1 text-xs text-muted-foreground">Bawa pulang</div>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="screen = 'welcome'"
                        class="mt-6 inline-flex h-11 items-center justify-center rounded-xl border border-border bg-card px-6 text-sm font-semibold hover:bg-muted"
                    >
                        Kembali
                    </button>
                </div>
            </div>
        </template>

        {{-- 3. MENU & CART SCREEN --}}
        <template x-if="screen === 'menu'">
            <div class="flex h-dvh flex-col overflow-hidden">
                {{-- Top Header --}}
                <header class="sticky top-0 z-30 flex items-center justify-between gap-2 border-b border-border bg-card/95 px-3 sm:px-5 py-3 backdrop-blur-md">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                        <button
                            type="button"
                            @click="screen = 'order_type'"
                            aria-label="Kembali ke tipe pesanan" class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-background hover:bg-muted"
                        >
                            <x-icon name="arrow-left" class="size-5" />
                        </button>
                        <div class="min-w-0 truncate">
                            <div class="truncate text-sm font-bold" x-text="settings.cafe_name"></div>
                            <div class="truncate text-xs text-muted-foreground">
                                <span x-text="orderType === 'dine_in' ? 'Dine-In' : 'Takeaway'"></span>
                                <template x-if="customerName.trim()">
                                    <span> · <span x-text="customerName.trim()"></span></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="cartOpen = true"
                        class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl bg-crema px-3 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-crema/90 active:scale-95"
                    >
                        <x-icon name="shopping-bag" class="size-4" />
                        <span><span class="max-sm:sr-only">Keranjang </span>(<span x-text="cartCount"></span>)</span>
                        <span class="font-money" x-text="window.ocFormatRupiah(cartSubtotal)"></span>
                    </button>
                </header>

                {{-- Body: Category Rail + Menu Grid --}}
                <div class="flex min-h-0 flex-1 flex-col overflow-hidden md:flex-row">
                    <aside class="grid shrink-0 grid-cols-2 gap-1 border-b border-border bg-card/40 p-2 sm:grid-cols-4 md:flex md:w-36 md:flex-col md:gap-2 md:overflow-y-auto md:border-r md:border-b-0 md:p-3">
                        <template x-for="cat in categories" :key="cat.id">
                            <button
                                type="button"
                                @click="activeCategoryId = cat.id; $refs.menuList.scrollTop = 0"
                                :aria-pressed="activeCategoryId === cat.id"
                                :class="activeCategoryId === cat.id
                                    ? 'bg-crema text-white shadow-sm'
                                    : 'bg-transparent text-muted-foreground hover:bg-muted hover:text-foreground'"
                                class="flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl px-1 py-2 text-center text-xs font-semibold transition md:flex-col md:py-4 md:text-sm"
                            >
                                @foreach (['sparkles', 'coffee', 'cup-soda', 'croissant'] as $icon)
                                    <span x-show="(cat.icon || 'coffee') === '{{ $icon }}'" aria-hidden="true">
                                        <x-icon :name="$icon" class="size-4 md:size-5" />
                                    </span>
                                @endforeach
                                <span class="leading-tight" x-text="cat.name"></span>
                            </button>
                        </template>
                    </aside>

                    <main x-ref="menuList" class="min-w-0 flex-1 overflow-y-auto px-4 pt-4 pb-24 md:px-6 md:pt-6">
                        <template x-if="activeCategory">
                            <div class="mx-auto max-w-6xl">
                                <h2 class="mb-4 text-xl font-bold" x-text="activeCategory.name"></h2>
                                <div class="grid grid-cols-1 gap-4 min-[540px]:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                                    <template x-for="(item, index) in activeCategory.items" :key="item.id">
                                        <button
                                            type="button"
                                            @click="openItemSheet(item)"
                                            :style="{ '--step': index }"
                                            :disabled="!item.is_available"
                                            class="kiosk-product group relative flex flex-col overflow-hidden rounded-2xl border border-border bg-card text-left transition hover:border-amber-500/50 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-55"
                                        >
                                            <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-muted">
                                                <img
                                                    :src="item.image_url"
                                                    :alt="item.name"
                                                    class="absolute inset-0 size-full object-cover object-center"
                                                />
                                                <template x-if="item.badge">
                                                    <span
                                                        class="absolute top-2.5 left-2.5 rounded-lg px-2 py-0.5 text-[11px] font-bold shadow-xs"
                                                        :class="item.badge === 'best_seller' ? 'bg-crema text-white' : 'bg-espresso/85 text-white'"
                                                        x-text="item.badge === 'best_seller' ? 'Best Seller' : 'New'"
                                                    ></span>
                                                </template>
                                                <template x-if="!item.is_available">
                                                    <div class="absolute inset-0 flex items-center justify-center bg-black/65 backdrop-blur-[1px]">
                                                        <span class="rounded-lg bg-red-600 px-3 py-1 text-xs font-bold text-white uppercase">
                                                            Habis
                                                        </span>
                                                    </div>
                                                </template>
                                            </div>
                                            <div class="flex w-full flex-1 flex-col justify-between p-4">
                                                <div>
                                                    <h3 class="text-base font-bold text-foreground" x-text="item.name"></h3>
                                                    <p class="mt-1 text-sm leading-relaxed text-muted-foreground" x-text="item.description"></p>
                                                </div>
                                                <div class="mt-3 flex items-center justify-between">
                                                    <span class="font-money text-base font-bold text-crema dark:text-amber-400" x-text="window.ocFormatRupiah(item.price)"></span>
                                                    <span x-show="!item.is_available && item.unavailable_reason" class="text-[11px] text-red-400" x-text="item.unavailable_reason"></span>
                                                </div>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </main>
                </div>
            </div>
        </template>

        {{-- 4. CONFIRMATION SCREEN --}}
        <template x-if="screen === 'confirmation'">
            <div class="flex min-h-dvh flex-col items-center justify-center px-4 py-12 text-center">
                <div class="kiosk-panel w-full max-w-md rounded-3xl border border-border bg-card p-8 shadow-2xl">
                    <div class="mx-auto mb-4 flex size-16 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-500">
                        <x-icon name="check-circle-2" class="size-10" />
                    </div>
                    <h2 class="text-2xl font-extrabold">Pesanan Diterima!</h2>
                    <p class="mt-1 text-sm text-muted-foreground" x-text="confirmationMethod === 'qris'
                        ? 'Pembayaran QRIS berhasil dikonfirmasi. Pesanan sedang diteruskan ke barista.'
                        : 'Silakan lakukan pembayaran di kasir sambil menyebutkan nomor antrean Anda.'"></p>

                    <div class="my-6 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-5">
                        <div class="text-xs font-semibold tracking-wider text-amber-400 uppercase">Nomor Antrean</div>
                        <div class="mt-1 font-money text-5xl font-extrabold text-crema dark:text-amber-400" x-text="currentOrder?.queue_number"></div>
                        <div class="mt-2 font-money text-xs text-muted-foreground" x-text="currentOrder?.order_number"></div>
                    </div>

                    <p class="text-xs text-muted-foreground">
                        Layar akan kembali otomatis dalam <span class="font-money font-bold text-foreground" x-text="confirmationCountdown"></span> detik
                    </p>
                    <button
                        type="button"
                        @click="resetSession()"
                        class="mt-5 inline-flex h-12 w-full items-center justify-center rounded-xl bg-crema px-6 text-sm font-bold text-white hover:bg-crema/90"
                    >
                        Pesan Lagi Sekarang
                    </button>
                </div>
            </div>
        </template>

        {{-- CART DRAWER --}}
        <div
            x-show="cartOpen"
            @click.self="cartOpen = false"
            x-cloak
            class="fixed inset-0 z-40 flex justify-end bg-black/70 backdrop-blur-xs"
        >
            <div class="kiosk-drawer flex h-full w-full max-w-md flex-col border-l border-border bg-card shadow-2xl">
                <div class="flex items-center justify-between border-b border-border p-5">
                    <div>
                        <h3 class="text-lg font-bold">Keranjang Pesanan</h3>
                        <p class="text-xs text-muted-foreground" x-text="orderType === 'dine_in' ? 'Dine-In' : 'Takeaway'"></p>
                    </div>
                    <button type="button" @click="cartOpen = false" aria-label="Tutup keranjang" class="rounded-full p-2 hover:bg-muted">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="flex-1 space-y-3 overflow-y-auto p-5">
                    <template x-if="cart.length === 0">
                        <div class="py-12 text-center text-sm text-muted-foreground">
                            Keranjang masih kosong. Silakan pilih menu terlebih dahulu.
                        </div>
                    </template>

                    <template x-for="(item, index) in cart" :key="item.signature">
                        <div class="rounded-2xl border border-border bg-background/70 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="font-semibold" x-text="item.name"></div>
                                    <div class="mt-1 space-y-0.5 text-xs text-muted-foreground">
                                        <template x-for="opt in item.selected_options" :key="opt.group_name + opt.option_name">
                                            <div>• <span x-text="opt.group_name"></span>: <span x-text="opt.option_name"></span></div>
                                        </template>
                                        <template x-if="item.notes">
                                            <div class="break-all italic text-crema dark:text-amber-400">Catatan: <span x-text="item.notes"></span></div>
                                        </template>
                                    </div>
                                </div>
                                <div class="font-money shrink-0 text-sm font-bold text-crema dark:text-amber-400" x-text="window.ocFormatRupiah(item.unitTotal * item.quantity)"></div>
                            </div>

                            <div class="mt-3 flex items-center justify-end gap-2">
                                <button type="button" @click="updateCartQty(index, -1)" aria-label="Kurangi jumlah" class="flex size-11 items-center justify-center rounded-lg border border-border bg-card hover:bg-muted">
                                    <x-icon name="minus" class="size-4" />
                                </button>
                                <span class="w-8 text-center font-money text-sm font-bold" x-text="item.quantity"></span>
                                <button type="button" @click="updateCartQty(index, 1)" aria-label="Tambah jumlah" class="flex size-11 items-center justify-center rounded-lg border border-border bg-card hover:bg-muted">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="border-t border-border p-5 space-y-4">
                    <div class="flex items-center justify-between text-base font-bold">
                        <span>Total Tagihan</span>
                        <span class="font-money text-xl text-crema dark:text-amber-400" x-text="window.ocFormatRupiah(cartSubtotal)"></span>
                    </div>
                    <button
                        type="button"
                        @click="openPaymentModal()"
                        :disabled="cart.length === 0"
                        class="flex h-13 w-full items-center justify-center rounded-xl bg-crema text-base font-bold text-white shadow-sm hover:bg-crema/90 disabled:opacity-40"
                    >
                        Lanjut Pembayaran
                    </button>
                </div>
            </div>
        </div>

        {{-- PAYMENT METHOD & QRIS MODAL --}}
        <div
            x-show="paymentModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-xs"
        >
            <div class="kiosk-panel max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-3xl border border-border bg-card p-5 shadow-2xl">
                <template x-if="paymentMode === 'select'">
                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="text-xl font-bold">Pilih Pembayaran</h3>
                            <button type="button" @click="paymentModalOpen = false" aria-label="Tutup pembayaran" class="rounded-full p-2 hover:bg-muted">
                                <x-icon name="x" class="size-5" />
                            </button>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Total tagihan: <span class="font-money font-bold text-crema dark:text-amber-400" x-text="window.ocFormatRupiah(cartSubtotal)"></span>
                        </p>

                        <p x-show="checkoutError" x-text="checkoutError" class="mt-3 rounded-lg bg-red-500/15 p-2.5 text-xs text-red-400"></p>

                        <div class="mt-5 space-y-3">
                            <button
                                type="button"
                                @click="submitCheckout('qris')"
                                :disabled="checkoutBusy"
                                class="flex w-full items-center justify-between gap-3 rounded-2xl border border-border bg-background p-4 text-left transition hover:border-amber-500 disabled:opacity-50"
                            >
                                <div>
                                    <div class="font-bold">QRIS Instant</div>
                                    <div class="text-xs text-muted-foreground">Scan QR dengan GoPay, OVO, Dana, ShopeePay, BCA</div>
                                </div>
                                <x-icon name="arrow-right" class="size-5 shrink-0 text-crema dark:text-amber-400" />
                            </button>

                            <button
                                type="button"
                                @click="submitCheckout('cashier')"
                                :disabled="checkoutBusy"
                                class="flex w-full items-center justify-between gap-3 rounded-2xl border border-border bg-background p-4 text-left transition hover:border-amber-500 disabled:opacity-50"
                            >
                                <div>
                                    <div class="font-bold">Bayar di Kasir</div>
                                    <div class="text-xs text-muted-foreground">Bayar tunai atau kartu debit/kredit di meja kasir</div>
                                </div>
                                <x-icon name="banknote" class="size-5 shrink-0 text-crema dark:text-amber-400" />
                            </button>
                        </div>
                    </div>
                </template>

                <template x-if="paymentMode === 'qris'">
                    <div class="text-center">
                        <h3 class="text-xl font-bold">Scan QRIS untuk Membayar</h3>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Pesanan <span class="font-money font-semibold" x-text="currentOrder?.order_number"></span>
                        </p>

                        <div class="my-5 flex justify-center [&_svg]:max-w-full [&_svg]:h-auto" x-html="qrisSvg"></div>

                        <div class="font-money text-2xl font-extrabold text-crema dark:text-amber-400" x-text="window.ocFormatRupiah(currentOrder?.total_amount)"></div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Berlaku dalam <span class="font-money font-bold text-foreground" x-text="qrisCountdown"></span> detik
                        </p>

                        <p x-show="checkoutError" x-text="checkoutError" class="mt-3 rounded-lg bg-red-500/15 p-2 text-xs text-red-400"></p>

                        <div class="mt-5 space-y-2.5">
                            <template x-if="isLocalDemo">
                                <button
                                    type="button"
                                    @click="simulateQrisPaid()"
                                    :disabled="simulatingPaid"
                                    class="flex h-11 w-full items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white hover:bg-emerald-500 disabled:opacity-50"
                                >
                                    <span x-show="!simulatingPaid">Simulasi Bayar Lunas (Demo)</span>
                                    <span x-show="simulatingPaid">Memproses...</span>
                                </button>
                            </template>

                            <template x-if="qrisCountdown === 0">
                                <button
                                    type="button"
                                    @click="regenerateQris()"
                                    class="flex h-11 w-full items-center justify-center rounded-xl bg-crema text-sm font-bold text-white hover:bg-crema/90"
                                >
                                    Buat Ulang QRIS
                                </button>
                            </template>

                            <button
                                type="button"
                                @click="resetSession()"
                                class="flex h-10 w-full items-center justify-center rounded-xl border border-border text-xs font-semibold text-muted-foreground hover:bg-muted"
                            >
                                Batalkan Pesanan
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- IDLE TIMEOUT WARNING MODAL --}}
        <div
            x-show="idleWarningOpen"
            x-cloak
            class="fixed inset-0 z-[65] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-sm rounded-3xl border border-amber-500/40 bg-card p-6 text-center shadow-2xl">
                <x-icon name="clock" class="mx-auto size-10 text-crema dark:text-amber-400" />
                <h3 class="mt-3 text-xl font-bold">Masih di sana?</h3>
                <p class="mt-1 text-sm text-muted-foreground">
                    Sesi Kiosk akan direset otomatis dalam
                    <span class="font-money font-bold text-foreground" x-text="Math.max(0, settings.idle_timeout_seconds - idleSeconds)"></span> detik.
                </p>
                <div class="mt-5 flex gap-3">
                    <button
                        type="button"
                        @click="resetSession()"
                        class="flex h-11 flex-1 items-center justify-center rounded-xl border border-border text-sm font-semibold hover:bg-muted"
                    >
                        Reset
                    </button>
                    <button
                        type="button"
                        @click="continueAfterIdle()"
                        class="flex h-11 flex-1 items-center justify-center rounded-xl bg-crema text-sm font-bold text-white hover:bg-crema/90"
                    >
                        Lanjut Pesan
                    </button>
                </div>
            </div>
        </div>

        @include('kiosk.partials.modifier-sheet')
        @include('kiosk.partials.pin-exit-modal')

        {{-- AI CHAT WIDGET --}}
        <div x-data="kioskChat()" x-show="!cartOpen && !modifierItem && !paymentModalOpen && !idleWarningOpen" @kiosk-reset.window="resetChat()" class="fixed bottom-6 right-6 z-40">
            <svg aria-hidden="true" class="absolute size-0" xmlns="http://www.w3.org/2000/svg">
                <symbol id="kiosk-assistant-mark" viewBox="0 0 32 32">
                    <g fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8.5 7V4.5M14 7V3M19.5 7V4.5" />
                        <path d="M4 11h20v7a7 7 0 0 1-7 7h-3.5L8 29v-4.7A7 7 0 0 1 4 18Z" />
                        <path d="M24 12h1.5a4 4 0 0 1 0 8H24" />
                    </g>
                </symbol>
            </svg>

            {{-- Chat Toggle Button --}}
            <button
                type="button"
                @click="toggleChat()"
                :class="chatOpen ? 'hidden' : 'flex'"
                class="flex size-14 items-center justify-center rounded-2xl bg-crema text-white shadow-xl hover:bg-crema/90 active:scale-95 transition z-50 overflow-hidden"
                aria-label="Buka asisten virtual"
                :aria-expanded="chatOpen"
            >
                <svg class="size-8" aria-hidden="true"><use href="#kiosk-assistant-mark" /></svg>
                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold" x-show="unreadCount > 0" x-text="unreadCount"></span>
            </button>

            {{-- Chat Window --}}
            <div
                x-show="chatOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="fixed bottom-3 right-3 w-[calc(100vw-1.5rem)] max-w-sm sm:bottom-6 sm:right-6 sm:max-w-md lg:max-w-lg"
            >
                <div class="flex max-h-[calc(100dvh-3rem)] flex-col rounded-2xl border border-border bg-card shadow-2xl overflow-y-auto">
                    {{-- Header --}}
                    <div class="flex items-center justify-between border-b border-border bg-background p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex size-10 items-center justify-center rounded-xl bg-crema text-white">
                                <svg class="size-6" aria-hidden="true"><use href="#kiosk-assistant-mark" /></svg>
                            </div>
                            <div>
                                <div class="font-bold text-foreground">Our Assistant</div>
                                <div class="text-[11px] text-muted-foreground">Asisten virtual</div>
                            </div>
                        </div>
                        <button type="button" @click="toggleChat()" aria-label="Tutup asisten virtual" class="rounded-xl p-2 hover:bg-muted">
                            <x-icon name="x" class="size-5" />
                        </button>
                    </div>

                    {{-- Messages --}}
                    <div
                        x-ref="messagesContainer"
                        class="flex-1 overflow-y-auto p-4 space-y-4 max-h-[400px]"
                    >
                        <template x-for="(msg, idx) in messages" :key="idx">
                            <div class="flex gap-3" :class="msg.role === 'user' ? 'justify-end' : 'justify-start'">
                                <template x-if="msg.role === 'assistant'">
                                    <div class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-crema text-white" role="img" aria-label="Our Assistant">
                                        <svg class="size-5" aria-hidden="true"><use href="#kiosk-assistant-mark" /></svg>
                                    </div>
                                </template>
                                <div
                                    class="max-w-[75%] rounded-2xl p-3 text-sm leading-relaxed"
                                    :class="msg.role === 'user'
                                        ? 'bg-crema text-white rounded-br-md'
                                        : 'bg-background border border-border rounded-bl-md'"
                                >
                                    <div x-html="formatMessage(msg.content)"></div>
                                    <div class="mt-1 text-[10px] opacity-60 text-right" x-text="formatTime(msg.timestamp)"></div>
                                </div>
                                <template x-if="msg.role === 'user'">
                                    <div class="flex size-7 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-crema dark:text-amber-400">
                                        <x-icon name="user" class="size-3.5" />
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="isTyping">
                            <div class="flex gap-3 justify-start">
                                <div class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-crema text-white" role="img" aria-label="Our Assistant">
                                    <svg class="size-5" aria-hidden="true"><use href="#kiosk-assistant-mark" /></svg>
                                </div>
                                <div class="flex gap-1 items-center p-3 bg-background border border-border rounded-2xl rounded-bl-md">
                                    <span class="size-1.5 rounded-full bg-crema animate-bounce" style="animation-delay: 0ms"></span>
                                    <span class="size-1.5 rounded-full bg-crema animate-bounce" style="animation-delay: 150ms"></span>
                                    <span class="size-1.5 rounded-full bg-crema animate-bounce" style="animation-delay: 300ms"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Human Handoff Banner --}}
                    <div x-show="showHumanBanner" x-transition class="border-t border-amber-500/30 bg-amber-500/10 p-3">
                        <div class="flex items-start gap-2">
                            <x-icon name="alert-triangle" class="size-5 text-crema dark:text-amber-400 shrink-0 mt-0.5" />
                            <div class="text-xs text-crema dark:text-amber-400">
                                <span class="font-semibold">Butuh bantuan lebih lanjut?</span>
                                Staf kami siap membantu di meja kasir.
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="requestHumanHelp()"
                            class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-crema px-3 py-2 text-sm font-bold text-white hover:bg-crema/90"
                        >
                            <x-icon name="user-cog" class="size-4" />
                            Cara mendapatkan bantuan
                        </button>
                    </div>

                    {{-- Input --}}
                    <div class="border-t border-border bg-background p-3">
                        <div class="flex gap-2">
                            <input
                                type="text"
                                x-model="inputMessage" maxlength="500"
                                @keydown.enter.prevent="sendMessage()"
                                placeholder="Tanyakan menu, bahan, rekomendasi..."
                                class="min-w-0 flex-1 h-10 rounded-xl border border-input bg-background px-3.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                aria-label="Pesan ke asisten"
                            />
                            <button
                                type="button"
                                @click="sendMessage()"
                                :disabled="inputMessage.trim() === '' || isTyping"
                                class="flex h-10 min-w-10 items-center justify-center rounded-xl bg-crema text-white hover:bg-crema/90 disabled:opacity-40 disabled:cursor-not-allowed transition"
                                aria-label="Kirim pesan"
                            >
                                <x-icon name="arrow-right" class="size-5" />
                            </button>
                        </div>
                        <p class="mt-1.5 text-[10px] text-center text-muted-foreground">
                            Contoh: "Kopi paling manis?", "Apa beda Oat & Almond milk?", "Alergen kacang?"
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.base>
