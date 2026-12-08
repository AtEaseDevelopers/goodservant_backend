@extends('portal.layouts.app')

@section('title', 'Order')
@php($navActive = 'order')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Order</h1>
        <p class="mt-1 text-sm text-slate-500">Browse products and add them to your cart.</p>
    </div>

    {{-- Search --}}
    <div class="relative mb-6 max-w-xl">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m1.6-5.4a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/></svg>
        </span>
        <input id="product-search" type="text" autocomplete="off" placeholder="Search products"
               class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
    </div>

    {{-- Product grid. First batch is server-rendered; more load on scroll. --}}
    <div id="product-grid"
         data-endpoint="{{ route('portal.products') }}"
         data-next-page="2"
         data-has-more="{{ $hasMore ? '1' : '0' }}"
         class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 lg:gap-4">
        @include('portal._products', ['products' => $products])
    </div>

    {{-- Infinite-scroll sentinel + loading spinner --}}
    <div id="load-sentinel" class="h-8"></div>
    <div id="load-spinner" class="hidden items-center justify-center py-6 text-slate-400">
        <svg class="h-6 w-6 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
    </div>

    {{-- Empty state --}}
    <p id="no-results" class="hidden py-12 text-center text-sm text-slate-500">No products found.</p>

    {{-- Added-to-cart toast --}}
    <div id="cart-toast"
         class="pointer-events-none fixed bottom-24 left-1/2 z-50 -translate-x-1/2 translate-y-2 rounded-full bg-slate-900 px-4 py-2 text-sm font-medium text-white opacity-0 shadow-lg transition-all duration-200 md:bottom-6">
        Added to cart
    </div>

    {{-- App-style quantity keypad. Tapping a product opens this; type a quantity
         and press OK to add that many to the cart. Hidden until a product is chosen. --}}
    <div id="qty-modal" class="fixed inset-0 z-40 hidden">
        <div id="qty-backdrop" class="absolute inset-0 bg-slate-900/40 transition-opacity"></div>

        <div class="absolute inset-x-0 bottom-0 w-full bg-white shadow-xl
                    sm:inset-0 sm:m-auto sm:h-max sm:max-w-sm sm:rounded-2xl">
            {{-- Header: name + price, with a close (×) button on the left, like the app --}}
            <div class="flex items-start gap-3 border-b border-slate-100 p-5">
                <button type="button" id="qty-close" aria-label="Close"
                        class="mt-0.5 shrink-0 text-slate-400 hover:text-slate-900">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
                <div class="min-w-0 flex-1">
                    <h2 id="qty-name" class="text-lg font-bold leading-snug text-slate-900"></h2>
                    <p class="mt-1 text-sm text-slate-500">Price <span id="qty-price" class="font-medium text-slate-700"></span></p>
                </div>
            </div>

            {{-- Quantity display --}}
            <div class="px-5 pt-5">
                <p class="text-sm text-slate-500">Quantity</p>
                <div class="mt-1 flex items-center justify-between">
                    <span id="qty-value" class="text-4xl font-bold tabular-nums text-slate-900">0</span>
                    <button type="button" data-key="back" aria-label="Delete"
                            class="qty-key flex h-10 w-10 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75 14.25 12m0 0 2.25 2.25M14.25 12l2.25-2.25M14.25 12 12 14.25m-2.58 4.92-6.374-6.375a1.125 1.125 0 0 1 0-1.59L9.42 4.83c.21-.211.497-.33.795-.33H19.5a2.25 2.25 0 0 1 2.25 2.25v10.5a2.25 2.25 0 0 1-2.25 2.25h-9.284c-.298 0-.585-.119-.795-.33Z"/></svg>
                    </button>
                </div>
            </div>

            {{-- Keypad. Integer quantities only (the portal cart does not store
                 fractional quantities), so the app's "." key is a Clear key here. --}}
            <div class="grid grid-cols-3 gap-px border-t border-slate-100 bg-slate-100 sm:rounded-b-2xl sm:overflow-hidden">
                @foreach (['1','2','3','4','5','6','7','8','9'] as $d)
                    <button type="button" data-key="{{ $d }}"
                            class="qty-key bg-white py-5 text-2xl font-medium text-slate-900 hover:bg-slate-50 active:bg-slate-100">{{ $d }}</button>
                @endforeach
                <button type="button" data-key="clear"
                        class="qty-key bg-white py-5 text-base font-semibold text-slate-500 hover:bg-slate-50 active:bg-slate-100">Clear</button>
                <button type="button" data-key="0"
                        class="qty-key bg-white py-5 text-2xl font-medium text-slate-900 hover:bg-slate-50 active:bg-slate-100">0</button>
                <button type="button" data-key="ok"
                        class="qty-key bg-white py-5 text-lg font-bold text-emerald-600 hover:bg-slate-50 active:bg-slate-100 disabled:text-slate-300">OK</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var grid = document.getElementById('product-grid');
        var sentinel = document.getElementById('load-sentinel');
        var spinner = document.getElementById('load-spinner');
        var noResults = document.getElementById('no-results');
        var search = document.getElementById('product-search');
        var endpoint = grid.dataset.endpoint;

        // --- Infinite-scroll state ---
        var currentQ = '';
        var nextPage = parseInt(grid.dataset.nextPage, 10) || 2;
        var hasMore = grid.dataset.hasMore === '1';
        var loading = false;
        var reqToken = 0; // guards against out-of-order responses when searching

        function trailingDebounce(fn, wait) {
            var timer = null;
            return function () {
                var ctx = this, args = arguments;
                clearTimeout(timer);
                timer = setTimeout(function () { fn.apply(ctx, args); }, wait);
            };
        }

        function updateEmptyState() {
            if (!loading && !grid.querySelector('.product-card')) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }

        function loadMore() {
            if (loading || !hasMore) { return; }
            loading = true;
            spinner.classList.remove('hidden');
            spinner.classList.add('flex');

            var token = reqToken;
            var url = endpoint + '?page=' + nextPage + '&q=' + encodeURIComponent(currentQ);

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (token !== reqToken) { return; } // a newer search superseded this
                    grid.insertAdjacentHTML('beforeend', data.html);
                    hasMore = data.hasMore;
                    nextPage = data.nextPage;
                    loading = false;
                    spinner.classList.add('hidden');
                    spinner.classList.remove('flex');
                    updateEmptyState();
                    // If the page is still short (sentinel in view), keep filling.
                    if (hasMore && isSentinelVisible()) { loadMore(); }
                })
                .catch(function () {
                    if (token !== reqToken) { return; }
                    loading = false;
                    spinner.classList.add('hidden');
                    spinner.classList.remove('flex');
                });
        }

        function isSentinelVisible() {
            var rect = sentinel.getBoundingClientRect();
            return rect.top < (window.innerHeight + 400);
        }

        function resetForSearch(q) {
            reqToken++;        // invalidate any in-flight request
            currentQ = q;
            nextPage = 1;
            hasMore = true;
            loading = false;
            grid.innerHTML = '';
            spinner.classList.add('hidden');
            spinner.classList.remove('flex');
            noResults.classList.add('hidden');
            loadMore();
        }

        search.addEventListener('input', trailingDebounce(function () {
            resetForSearch(search.value.trim());
        }, 300));

        // Observe the sentinel; load the next batch as it approaches the viewport.
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) { loadMore(); }
            }, { rootMargin: '400px' }).observe(sentinel);
        } else {
            window.addEventListener('scroll', function () {
                if (isSentinelVisible()) { loadMore(); }
            });
        }

        // --- Added-to-cart toast ---
        var toast = document.getElementById('cart-toast');
        var toastTimer;
        function showToast(msg) {
            toast.textContent = msg;
            toast.classList.remove('opacity-0', 'translate-y-2');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () {
                toast.classList.add('opacity-0', 'translate-y-2');
            }, 1500);
        }

        // --- Quantity keypad modal ---
        var modal = document.getElementById('qty-modal');
        var backdrop = document.getElementById('qty-backdrop');
        var nameEl = document.getElementById('qty-name');
        var priceEl = document.getElementById('qty-price');
        var valueEl = document.getElementById('qty-value');
        var okBtn = modal.querySelector('[data-key="ok"]');

        var MAX_DIGITS = 5;         // keeps quantities sane (<= 99999)
        var active = null;          // { id, name } of the product being added
        var digits = '';            // typed quantity, digits only (no leading zeros kept)

        function currentQty() { return parseInt(digits, 10) || 0; }

        function render() {
            valueEl.textContent = digits === '' ? '0' : digits;
            okBtn.disabled = currentQty() < 1;
        }

        function openModal(card) {
            active = { id: card.dataset.id, name: card.dataset.name };
            nameEl.textContent = card.dataset.name;
            priceEl.textContent = 'RM ' + Number(card.dataset.price).toFixed(2);
            digits = '';
            render();
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            active = null;
        }

        function confirmAdd() {
            var qty = currentQty();
            if (!active || qty < 1) { return; }
            window.PortalCart.add(active.id, qty);
            showToast(qty + '× ' + active.name + ' added to cart');
            closeModal();
        }

        // Open the keypad when a product card is tapped.
        grid.addEventListener('click', function (e) {
            var card = e.target.closest('.product-card');
            if (card) { openModal(card); }
        });

        // Keypad input (event-delegated over the modal).
        modal.addEventListener('click', function (e) {
            var key = e.target.closest('.qty-key');
            if (!key) { return; }
            var k = key.dataset.key;
            if (k === 'ok') { confirmAdd(); return; }
            if (k === 'clear') { digits = ''; render(); return; }
            if (k === 'back') { digits = digits.slice(0, -1); render(); return; }
            // a digit
            if (digits.length < MAX_DIGITS) {
                // Drop a leading zero so "0" + "5" becomes "5", not "05".
                digits = (digits === '' && k === '0') ? '' : (digits + k);
                render();
            }
        });

        document.getElementById('qty-close').addEventListener('click', closeModal);
        backdrop.addEventListener('click', closeModal);
        document.addEventListener('keydown', function (e) {
            if (modal.classList.contains('hidden')) { return; }
            if (e.key === 'Escape') { closeModal(); }
            else if (e.key === 'Enter') { confirmAdd(); }
            else if (e.key === 'Backspace') { digits = digits.slice(0, -1); render(); }
            else if (/^[0-9]$/.test(e.key) && digits.length < MAX_DIGITS) {
                digits = (digits === '' && e.key === '0') ? '' : (digits + e.key);
                render();
            }
        });

        updateEmptyState();
    })();
</script>
@endpush
