@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card bg-white text-dark border shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="card-title text-dark">Add New Product</h4>
                        <p class="card-description text-muted">Register a new product in the system catalog</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">
                        <i class="mdi mdi-arrow-left mr-1"></i> Back to List
                    </a>
                </div>

                <form id="productForm" action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="mt-4">
                    @csrf

                    {{-- Product Type Selector --}}
                    <div class="row mb-4">
                        <div class="col-md-6 form-group">
                            <label for="product_type" class="text-dark font-weight-bold">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type" id="product_type" required class="form-control bg-white text-dark">
                                <option value="emi">EMI Product</option>
                                <option value="ready_to_sell">Ready to Sell Product</option>
                            </select>
                            <small class="text-muted">EMI products support installment plans. Ready-to-Sell products are purchased with a single full payment.</small>
                        </div>
                    </div>

                    <hr class="mb-4">

                    {{-- Common Fields --}}
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="name" class="text-dark">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" required class="form-control bg-white text-dark" placeholder="e.g. 24K Gold Coin 10g">
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="sku" class="text-dark">SKU <span class="text-danger">*</span></label>
                            <input type="text" name="sku" id="sku" required class="form-control bg-white text-dark" placeholder="e.g. GOLD-COIN-10G">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="gold_type" class="text-dark">Gold Type <span class="text-danger">*</span></label>
                            <select name="gold_type" id="gold_type" required class="form-control bg-white text-dark">
                                <option value="24K">24KT Gold</option>
                                <option value="22K">22KT Gold</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="weight_in_grams" class="text-dark">Weight (Grams) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="weight_in_grams" id="weight_in_grams" required class="form-control bg-white text-dark" placeholder="e.g. 10.00">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="purity" class="text-dark"><span id="purity-label">Purity (%)</span> <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="purity" id="purity" required class="form-control bg-white text-dark" placeholder="e.g. 999.99">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="category" class="text-dark">Category <span class="text-danger">*</span></label>
                            <select name="category" id="category" required class="form-control bg-white text-dark">
                                <option value="">Select Category</option>
                                <option value="Coin">Coin</option>
                                <option value="Bar">Bar</option>
                                <option value="Coin/Bar">Coin/Bar</option>
                                <option value="Jewelry">Jewelry</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="display_order" class="text-dark">Display Order</label>
                            <input type="number" name="display_order" id="display_order" class="form-control bg-white text-dark" placeholder="e.g. 0">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="status" class="text-dark">Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" required class="form-control bg-white text-dark">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-12 form-group">
                            <label for="description" class="text-dark">Description</label>
                            <textarea name="description" id="description" rows="3" class="form-control bg-white text-dark" placeholder="Product details description..."></textarea>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="thumbnail" class="text-dark">Thumbnail Image</label>
                            <input type="file" name="thumbnail" id="thumbnail" class="form-control bg-white text-dark" style="height: auto;">
                            <small class="text-muted">Allowed types: jpeg, png, jpg. Max size: 2MB.</small>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="gallery_images" class="text-dark">Gallery Images</label>
                            <input type="file" name="gallery_images[]" id="gallery_images" multiple class="form-control bg-white text-dark" style="height: auto;">
                            <small class="text-muted">Upload multiple images for gallery display.</small>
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
                                            <input type="checkbox" name="gst_on_gold_enabled" value="1" id="gst_on_gold_enabled" class="form-check-input">
                                            GST on Gold Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="form-group mb-0 mt-3">
                                        <label class="text-dark">GST on Gold (%) <span class="text-danger">*</span></label>
                                        <input type="number" name="gst_on_gold_percent" id="gst_on_gold_percent" min="0" max="100" step="0.01" value="3.00" class="form-control bg-white text-dark">
                                    </div>
                                </div>
                            </div>

                            {{-- GST ON CHARGES --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="gst_on_charges_enabled" value="1" id="gst_on_charges_enabled" class="form-check-input">
                                            GST on Charges Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="form-group mb-0 mt-3">
                                        <label class="text-dark">GST on Charges (%) <span class="text-danger">*</span></label>
                                        <input type="number" name="gst_on_charges_percent" id="gst_on_charges_percent" min="0" max="100" step="0.01" value="18.00" class="form-control bg-white text-dark">
                                    </div>
                                </div>
                            </div>

                            {{-- MAKING CHARGE --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="making_charge_enabled" value="1" id="making_charge_enabled" class="form-check-input">
                                            Making Charge Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Type</label>
                                            <select name="making_charge_type" id="making_charge_type" class="form-control bg-white text-dark">
                                                <option value="percentage">Percentage (%)</option>
                                                <option value="fixed">Fixed Amount (₹)</option>
                                            </select>
                                        </div>
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Value</label>
                                            <input type="number" name="making_charge_value" id="making_charge_value" min="0" step="0.01" class="form-control bg-white text-dark" placeholder="e.g. 5.00">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- STORAGE CHARGE --}}
                            <div class="col-md-6 mb-4">
                                <div class="p-3 border rounded bg-light">
                                    <div class="form-check mb-2">
                                        <label class="form-check-label text-dark font-weight-bold">
                                            <input type="checkbox" name="storage_charge_enabled" value="1" id="storage_charge_enabled" class="form-check-input">
                                            Storage / Insurance Charge Enabled
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Type</label>
                                            <select name="storage_charge_type" id="storage_charge_type" class="form-control bg-white text-dark">
                                                <option value="percentage">Percentage (%)</option>
                                                <option value="fixed">Fixed Amount (₹)</option>
                                            </select>
                                        </div>
                                        <div class="col-6 form-group mb-0">
                                            <label class="text-dark">Charge Value</label>
                                            <input type="number" name="storage_charge_value" id="storage_charge_value" min="0" step="0.01" class="form-control bg-white text-dark" placeholder="e.g. 1.00">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" id="submitBtn" class="btn btn-primary px-4">
                            <i class="mdi mdi-check mr-1"></i> Save Product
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

        function handleGoldTypeChange() {
            let goldType = $('#gold_type').val();
            let purityLabel = $('#purity-label');
            let purityInput = $('#purity');
            if (goldType === '24K') {
                purityLabel.text('Fine Gold');
                purityInput.val('999.99');
            } else if (goldType === '22K') {
                purityLabel.text('Pure Gold');
                purityInput.val('916');
            }
        }

        handleProductTypeChange();
        handleGoldTypeChange();

        $('#product_type').on('change', handleProductTypeChange);
        $('#gold_type').on('change', handleGoldTypeChange);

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
                        icon: 'success',
                        title: 'Product Saved',
                        text: response.success,
                        confirmButtonColor: '#3f50f6'
                    }).then(() => {
                        window.location.href = "{{ route('products.index') }}";
                    });
                },
                error: function (xhr) {
                    submitBtn.prop('disabled', false).html('<i class="mdi mdi-check mr-1"></i> Save Product');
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
