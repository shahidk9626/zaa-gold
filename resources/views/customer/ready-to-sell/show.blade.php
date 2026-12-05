<x-customer-layout title="Product Details">
    <div class="page-header flex-wrap d-none d-md-flex">
        <h3 class="mb-0">{{ $product->name }}</h3>
        <a href="{{ route('customer.ready-to-sell.index') }}" class="btn btn-secondary btn-sm">
            <i class="mdi mdi-arrow-left"></i> Back to Products
        </a>
    </div>
    <div class="d-block d-md-none mb-3">
        <a href="{{ route('customer.ready-to-sell.index') }}" class="text-muted small">
            <i class="mdi mdi-arrow-left"></i> Back to Products
        </a>
        <h5 class="font-weight-bold mt-2">{{ $product->name }}</h5>
    </div>

    <div class="row">
        {{-- Product Image --}}
        <div class="col-md-5 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <img src="{{ $product->thumbnail_url }}"
                         alt="{{ $product->name }}"
                         class="img-fluid rounded"
                         style="width: 100%; object-fit: cover; max-height: 400px;">
                </div>
                @if($product->gallery_urls && count($product->gallery_urls) > 0)
                <div class="d-flex p-3 flex-wrap">
                    @foreach($product->gallery_urls as $imgUrl)
                        <img src="{{ $imgUrl }}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; margin: 2px; cursor: pointer;">
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Product Info --}}
        <div class="col-md-7 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="mb-2">
                        <span class="badge badge-warning text-dark px-3 py-1" style="font-size: 0.8rem;">{{ $product->gold_type }}</span>
                        <span class="badge badge-light text-dark ml-1 px-3 py-1" style="font-size: 0.8rem;">{{ $product->category }}</span>
                        <span class="badge badge-success ml-1 px-3 py-1" style="font-size: 0.75rem;">Ready to Purchase</span>
                    </div>

                    <h4 class="font-weight-bold mt-3 mb-2">{{ $product->name }}</h4>

                    <div class="row mb-3">
                        <div class="col-6">
                            <p class="text-muted small mb-1">Weight</p>
                            <h5 class="font-weight-bold mb-0">{{ number_format($product->weight_in_grams, 2) }}g</h5>
                        </div>
                        <div class="col-6">
                            <p class="text-muted small mb-1">Purity</p>
                            <h5 class="font-weight-bold mb-0">{{ $product->purity }}</h5>
                        </div>
                    </div>

                    @if($product->description)
                    <p class="text-muted mb-3" style="font-size: 0.9rem;">{!! $product->description !!}</p>
                    @endif

                    @if($priceSheet)
                    <hr>
                    <h5 class="font-weight-bold mb-3">Price Breakdown</h5>
                    <table class="table table-sm table-borderless" style="font-size: 0.9rem;">
                        <tr>
                            <td class="text-muted">Base Gold Value</td>
                            <td class="text-right font-weight-bold">₹{{ number_format($priceSheet['gold_value'], 2) }}</td>
                        </tr>
                        @if($priceSheet['gst_on_gold'] > 0)
                        <tr>
                            <td class="text-muted">GST on Gold ({{ $priceSheet['gst_on_gold_percent'] }}%)</td>
                            <td class="text-right">₹{{ number_format($priceSheet['gst_on_gold'], 2) }}</td>
                        </tr>
                        @endif
                        @if($priceSheet['making_charge'] > 0)
                        <tr>
                            <td class="text-muted">Making Charges</td>
                            <td class="text-right">₹{{ number_format($priceSheet['making_charge'], 2) }}</td>
                        </tr>
                        @endif
                        @if($priceSheet['storage_charge'] > 0)
                        <tr>
                            <td class="text-muted">Storage / Insurance</td>
                            <td class="text-right">₹{{ number_format($priceSheet['storage_charge'], 2) }}</td>
                        </tr>
                        @endif
                        @if($priceSheet['gst_on_charges'] > 0)
                        <tr>
                            <td class="text-muted">GST on Charges ({{ $priceSheet['gst_on_charges_percent'] }}%)</td>
                            <td class="text-right">₹{{ number_format($priceSheet['gst_on_charges'], 2) }}</td>
                        </tr>
                        @endif
                        <tr class="border-top">
                            <td class="font-weight-bold text-dark pt-2">Total Payable</td>
                            <td class="text-right font-weight-bold text-primary h5 pt-2">₹{{ number_format($priceSheet['grand_total'], 2) }}</td>
                        </tr>
                    </table>

                    <div class="alert alert-info py-2 mt-2 mb-3" style="font-size: 0.8rem;">
                        <i class="mdi mdi-information-outline mr-1"></i>
                        Price based on live gold rate of ₹{{ number_format($priceSheet['rate_per_gram'], 2) }}/g.
                        Final price is confirmed at the time of payment.
                    </div>

                    <form action="{{ route('customer.direct-sale.initiate', $product->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            <i class="mdi mdi-cart mr-1"></i> Buy Now — ₹{{ number_format($priceSheet['grand_total'], 2) }}
                        </button>
                    </form>
                    @else
                    <div class="alert alert-warning mt-3">
                        Gold price is currently unavailable. Please try again later.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Note on payment --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h6 class="font-weight-bold mb-2"><i class="mdi mdi-shield-check text-success mr-1"></i> Secure One-Time Payment</h6>
            <ul class="mb-0 pl-4 small text-muted">
                <li>This is a full one-time payment. No EMI or installments.</li>
                <li>Payment is processed securely through Cashfree Payment Gateway.</li>
                <li>Your order is confirmed only after successful payment verification.</li>
                <li>A GST invoice will be generated after confirmed payment.</li>
            </ul>
        </div>
    </div>
</x-customer-layout>
