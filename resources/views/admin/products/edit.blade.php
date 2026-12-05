@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card bg-white text-dark border shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="card-title text-dark">Edit Product</h4>
                        <p class="card-description text-muted">Modify product attributes, weight, and status</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">
                        <i class="mdi mdi-arrow-left mr-1"></i> Back to List
                    </a>
                </div>

                <form id="productForm" action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="mt-4">
                    @csrf

                    {{-- Product Type Selector --}}
                    <div class="row mb-4">
                        <div class="col-md-6 form-group">
                            <label for="product_type" class="text-dark font-weight-bold">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type" id="product_type" required class="form-control bg-white text-dark">
                                <option value="emi" {{ $product->product_type === 'emi' ? 'selected' : '' }}>EMI Product</option>
                                <option value="ready_to_sell" {{ $product->product_type === 'ready_to_sell' ? 'selected' : '' }}>Ready to Sell Product</option>
                            </select>
                            <small class="text-muted">EMI products support installment plans. Ready-to-Sell products are purchased with a single full payment.</small>
                        </div>
                    </div>

                    <hr class="mb-4">

                    {{-- Common Fields --}}
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="name" class="text-dark">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" required value="{{ $product->name }}" class="form-control bg-white text-dark">
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="sku" class="text-dark">SKU <span class="text-danger">*</span></label>
                            <input type="text" name="sku" id="sku" required value="{{ $product->sku }}" class="form-control bg-white text-dark">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="gold_type" class="text-dark">Gold Type <span class="text-danger">*</span></label>
                            <select name="gold_type" id="gold_type" required class="form-control bg-white text-dark">
                                <option value="24K" {{ $product->gold_type === '24K' ? 'selected' : '' }}>24KT Gold</option>
                                <option value="22K" {{ $product->gold_type === '22K' ? 'selected' : '' }}>22KT Gold</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="weight_in_grams" class="text-dark">Weight (Grams) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="weight_in_grams" id="weight_in_grams" required value="{{ $product->weight_in_grams }}" class="form-control bg-white text-dark">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="purity" class="text-dark"><span id="purity-label">Purity (%)</span> <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="purity" id="purity" required value="{{ $product->purity }}" class="form-control bg-white text-dark">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="category" class="text-dark">Category <span class="text-danger">*</span></label>
                            <select name="category" id="category" required class="form-control bg-white text-dark">
                                <option value="Coin" {{ $product->category === 'Coin' ? 'selected' : '' }}>Coin</option>
                                <option value="Bar" {{ $product->category === 'Bar' ? 'selected' : '' }}>Bar</option>
                                <option value="Coin/Bar" {{ $product->category === 'Coin/Bar' ? 'selected' : '' }}>Coin/Bar</option>
                                <option value="Jewelry" {{ $product->category === 'Jewelry' ? 'selected' : '' }}>Jewelry</option>
                                <option value="Other" {{ $product->category === 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="display_order" class="text-dark">Display Order</label>
                            <input type="number" name="display_order" id="display_order" value="{{ $product->display_order }}" class="form-control bg-white text-dark">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="status" class="text-dark">Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" required class="form-control bg-white text-dark">
                                <option value="active" {{ $product->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ $product->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        <div class="col-12 form-group">
                            <label for="description" class="text-dark">Description</label>
                            <textarea name="description" id="description" rows="3" class="form-control bg-white text-dark">{{ $product->description }}</textarea>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="thumbnail" class="text-dark">Thumbnail Image</label>
                            @if($product->thumbnail)
                                <div class="mb-2">
                                    <img src="{{ $product->getThumbnailUrl() }}" style="width: 80px; border-radius: 4px; border: 1px solid #ddd;">
                                </div>
                            @endif
                            <input type="file" name="thumbnail" id="thumbnail" class="form-control bg-white text-dark" style="height: auto;">
                            <small class="text-muted">Upload to replace thumbnail image.</small>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="gallery_images" class="text-dark">Gallery Images</label>
                            @if($product->getGalleryUrls() && count($product->getGalleryUrls()) > 0)
                                <div class="d-flex mb-2 flex-wrap">
                                    @foreach($product->getGalleryUrls() as $imgUrl)
                                        <img src="{{ $imgUrl }}" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; margin-right: 4px;">
                                    @endforeach
                                </div>
                            @endif
                            <input type="file" name="gallery_images[]" id="gallery_images" multiple class="form-control bg-white text-dark" style="height: auto;">
                            <small class="text-muted">Upload to replace existing gallery images.</small>
                        </div>
                    </div>

                    {{-- Ready-to-Sell Charges Section --}}
                    <div id="rts-charges-section" style="display:none;">
                        <hr class="my-4">
                        <h5 class="text-primary font-weight-bold mb-3 border-bottom pb-2">Applicable Charges (Ready-to-Sell)</h5>
                        <div class="row mb-4">
                            {{-- GST ON GOLD --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="gst_on_gold_enabled" value="1" id="gst_on_gold_enabled" class="form-check-input" {{ $product->gst_on_gold_enabled ? 'checked' : '' }}>
                                            GST on Gold Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="form-group mb-0 mt-3">
                                        <label class="text-dark">GST on Gold (%)</label>
                                        <input type="number" name="gst_on_gold_percent" id="gst_on_gold_percent" min="0" max="100" step="0.01" value="{{ $product->gst_on_gold_percent ?? 3.00 }}" class="form-control bg-white text-dark">
                                    </div>
                                </div>
                            </div>

                            {{-- GST ON CHARGES --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="gst_on_charges_enabled" value="1" id="gst_on_charges_enabled" class="form-check-input" {{ $product->gst_on_charges_enabled ? 'checked' : '' }}>
                                            GST on Charges Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="form-group mb-0 mt-3">
                                        <label class="text-dark">GST on Charges (%)</label>
                                        <input type="number" name="gst_on_charges_percent" id="gst_on_charges_percent" min="0" max="100" step="0.01" value="{{ $product->gst_on_charges_percent ?? 18.00 }}" class="form-control bg-white text-dark">
                                    </div>
                                </div>
                            </div>

                            {{-- MAKING CHARGE --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="making_charge_enabled" value="1" id="making_charge_enabled" class="form-check-input" {{ $product->making_charge_enabled ? 'checked' : '' }}>
                                            Making Charge Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Type</label>
                                            <select name="making_charge_type" id="making_charge_type" class="form-control bg-white text-dark">
                                                <option value="percentage" {{ ($product->making_charge_type ?? 'percentage') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                                <option value="fixed" {{ ($product->making_charge_type ?? '') === 'fixed' ? 'selected' : '' }}>Fixed Amount (₹)</option>
                                            </select>
                                        </div>
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Value</label>
                                            <input type="number" name="making_charge_value" id="making_charge_value" min="0" step="0.01" value="{{ $product->making_charge_value ?? 0 }}" class="form-control bg-white text-dark">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- STORAGE CHARGE --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="storage_charge_enabled" value="1" id="storage_charge_enabled" class="form-check-input" {{ $product->storage_charge_enabled ? 'checked' : '' }}>
                                            Storage / Insurance Charge Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Type</label>
                                            <select name="storage_charge_type" id="storage_charge_type" class="form-control bg-white text-dark">
                                                <option value="percentage" {{ ($product->storage_charge_type ?? 'percentage') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                                <option value="fixed" {{ ($product->storage_charge_type ?? '') === 'fixed' ? 'selected' : '' }}>Fixed Amount (₹)</option>
                                            </select>
                                        </div>
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Value</label>
                                            <input type="number" name="storage_charge_value" id="storage_charge_value" min="0" step="0.01" value="{{ $product->storage_charge_value ?? 0 }}" class="form-control bg-white text-dark">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" id="submitBtn" class="btn btn-primary px-4">
                            <i class="mdi mdi-check mr-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
    $(document).ready(function () {
        if (document.getElementById('description')) {
            CKEDITOR.config.versionCheck = false;
            CKEDITOR.replace('description');
        }

        function handleProductTypeChange() {
            let type = $('#product_type').val();
            if (type === 'ready_to_sell') {
                $('#rts-charges-section').show();
            } else {
                $('#rts-charges-section').hide();
            }
        }

        function handleGoldTypeChange(isInitial) {
            let goldType = $('#gold_type').val();
            let purityLabel = $('#purity-label');
            if (goldType === '24K') {
                purityLabel.text('Fine Gold');
                if (!isInitial) $('#purity').val('999.99');
            } else if (goldType === '22K') {
                purityLabel.text('Pure Gold');
                if (!isInitial) $('#purity').val('916');
            }
        }

        handleProductTypeChange();
        handleGoldTypeChange(true);

        $('#product_type').on('change', handleProductTypeChange);
        $('#gold_type').on('change', function() { handleGoldTypeChange(false); });

        $('#productForm').on('submit', function (e) {
            e.preventDefault();
            if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.description) {
                CKEDITOR.instances.description.updateElement();
            }
            let formData = new FormData(this);
            let submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin mr-1"></i> Saving...');
            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    Swal.fire({
                        icon: 'success', title: 'Product Updated', text: response.success, confirmButtonColor: '#3f50f6'
                    }).then(() => { window.location.href = "{{ route('products.index') }}"; });
                },
                error: function (xhr) {
                    submitBtn.prop('disabled', false).html('<i class="mdi mdi-check mr-1"></i> Save Changes');
                    let errors = xhr.responseJSON && xhr.responseJSON.errors;
                    let errorMsg = '';
                    if (errors) {
                        Object.keys(errors).forEach(key => { errorMsg += errors[key][0] + '\n'; });
                    } else {
                        errorMsg = (xhr.responseJSON && xhr.responseJSON.error) || 'Something went wrong';
                    }
                    Swal.fire({ icon: 'error', title: 'Validation Failed', text: errorMsg, confirmButtonColor: '#ff3ca6' });
                }
            });
        });
    });
</script>
@endpush
