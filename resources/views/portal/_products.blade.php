@foreach($products as $product)
    {{-- Tapping the card opens the app-style quantity keypad (see order.blade.php). --}}
    <button type="button"
            class="product-card group flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-sm transition hover:border-slate-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-slate-900/10"
            data-id="{{ $product->id }}"
            data-name="{{ $product->name }}"
            data-price="{{ number_format($product->display_price, 2, '.', '') }}">
        <div class="aspect-square w-full bg-slate-100">
            <img src="{{ $product->image_url ?: asset('img/product-placeholder.svg') }}"
                 alt="{{ $product->name }}" loading="lazy" decoding="async"
                 onload="this.classList.remove('opacity-0')"
                 onerror="this.onerror=null;this.src='{{ asset('img/product-placeholder.svg') }}';"
                 class="h-full w-full object-cover opacity-0 transition-opacity duration-500">
        </div>

        <div class="flex flex-1 flex-col p-3">
            <h3 class="flex-1 text-sm font-semibold text-slate-900">{{ $product->name }}</h3>
            <p class="mt-1 text-sm font-semibold text-slate-900">RM {{ number_format($product->display_price, 2) }}</p>
        </div>
    </button>
@endforeach
