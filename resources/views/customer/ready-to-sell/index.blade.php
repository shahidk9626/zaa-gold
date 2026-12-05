<x-customer-layout title="Ready-to-Sell Products">
    {{-- Header --}}
    <div class="page-header flex-wrap d-none d-md-flex">
        <h3 class="mb-0">Ready-to-Sell Products</h3>
        <p class="text-muted mb-0">Buy physical gold instantly with a single one-time payment.</p>
    </div>
    <div class="d-block d-md-none mb-3">
        <h5 class="font-weight-bold mb-1">Ready-to-Sell Products</h5>
        <p class="text-muted small">Buy physical gold instantly.</p>
    </div>

    {{-- Live Gold Price Banner --}}
    @if($goldPrice)
    <div class="card bg-dark text-white mb-4 shadow-sm overflow-hidden" style="border-radius: 12px; border: none;">
        <div class="card-body p-3 p-md-4">
            <div class="row align-items-center">
                <div class="col-md-3 mb-2 mb-md-0">
                    <span class="badge badge-warning text-dark font-weight-bold px-3 py-2 mb-1" style="font-size: 0.75rem;">
                        <i class="mdi mdi-clock-fast mr-1"></i> Live Rate
                    </span>
                    <h5 class="mb-0 font-weight-bold text-warning">Today's Gold Price</h5>
                </div>
                <div class="col-6 col-md-4 mb-2 mb-md-0">
                    <p class="mb-0 text-muted small text-uppercase">22K Gold</p>
                    <h4 class="mb-0 font-weight-bold">₹{{ number_format($goldPrice->price_22k, 2) }} <small class="h6 text-white-50">/g</small></h4>
                </div>
                <div class="col-6 col-md-4">
                    <p class="mb-0 text-muted small text-uppercase">24K Gold</p>
                    <h4 class="mb-0 font-weight-bold">₹{{ number_format($goldPrice->price_24k, 2) }} <small class="h6 text-white-50">/g</small></h4>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Products Grid --}}
    @if($products->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="mdi mdi-gold" style="font-size: 3rem; color: #ccc;"></i>
                <h5 class="mt-3 text-muted">No products available at the moment.</h5>
                <p class="text-muted small">Please check back later.</p>
            </div>
        </div>
    @else
    <div class="row">
        @foreach($products as $product)
            @php
                $priceSheet = $goldPrice ? app(\App\Services\DirectSalePricingService::class)->calculatePriceSheet($product, $goldPrice) : null;
            @endphp
            <div class="col-sm-6 col-lg-4 mb-4">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                    <a href="{{ route('customer.ready-to-sell.show', $product->id) }}">
                        <img src="{{ $product->thumbnail_url }}"
                             alt="{{ $product->name }}"
                             class="card-img-top"
                             style="height: 200px; object-fit: cover; border-radius: 12px 12px 0 0;">
                    </a>
                    <div class="card-body d-flex flex-column">
                        <div class="mb-1">
                            <span class="badge badge-warning text-dark" style="font-size: 0.7rem;">{{ $product->gold_type }}</span>
                            <span class="badge badge-light text-dark ml-1" style="font-size: 0.7rem;">{{ $product->category }}</span>
                        </div>
                        <h6 class="card-title font-weight-bold mt-2">
                            <a href="{{ route('customer.ready-to-sell.show', $product->id) }}" class="text-dark">{{ $product->name }}</a>
                        </h6>
                        <p class="text-muted small mb-2">
                            Weight: <strong>{{ number_format($product->weight_in_grams, 2) }}g</strong> &nbsp;|&nbsp;
                            Purity: <strong>{{ $product->purity }}</strong>
                        </p>
                        @if($priceSheet)
                            <div class="mt-auto">
                                <p class="text-muted small mb-1">Base Gold Value</p>
                                <h5 class="text-primary font-weight-bold mb-1">₹{{ number_format($priceSheet['gold_value'], 2) }}</h5>
                                <p class="text-muted small mb-3">Total Payable: <strong class="text-dark">₹{{ number_format($priceSheet['grand_total'], 2) }}</strong></p>
                                <a href="{{ route('customer.ready-to-sell.show', $product->id) }}" class="btn btn-primary btn-sm btn-block">
                                    <i class="mdi mdi-eye mr-1"></i> View Details & Buy
                                </a>
                            </div>
                        @else
                            <div class="mt-auto">
                                <p class="text-muted small">Price not available</p>
                                <a href="{{ route('customer.ready-to-sell.show', $product->id) }}" class="btn btn-secondary btn-sm btn-block">View Details</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif
</x-customer-layout>
