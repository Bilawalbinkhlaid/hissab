<!-- Quick Add Category Modal -->
<div class="modal fade" id="quickAddCategoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Quick Add Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddCategoryForm">
                @csrf
                <div class="modal-body text-start">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" id="quickCategoryName" class="form-control" placeholder="e.g. Household Items, Electronics" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="quick_action" value="save_and_close" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-check me-1"></i> Save & Close</button>
                    <button type="submit" name="quick_action" value="save_and_new" class="btn btn-primary fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Save & New</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Brand Modal -->
<div class="modal fade" id="quickAddBrandModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Quick Add Brand</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddBrandForm">
                @csrf
                <div class="modal-body text-start">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" id="quickBrandName" class="form-control" placeholder="e.g. Dell, Samsung, Nestlé" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="quick_action" value="save_and_close" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-check me-1"></i> Save & Close</button>
                    <button type="submit" name="quick_action" value="save_and_new" class="btn btn-primary fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Save & New</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Unit Modal -->
<div class="modal fade" id="quickAddUnitModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Quick Add Measurement Unit</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddUnitForm">
                @csrf
                <div class="modal-body text-start">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Unit Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="quickUnitName" class="form-control" placeholder="e.g. Dozen, Cartons, Kilogram" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Short Abbreviation <span class="text-danger">*</span></label>
                        <input type="text" id="quickUnitShortName" class="form-control" placeholder="e.g. Dzn, Ctn, Kg" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="quick_action" value="save_and_close" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-check me-1"></i> Save & Close</button>
                    <button type="submit" name="quick_action" value="save_and_new" class="btn btn-primary fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Save & New</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Customer Modal -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-1"></i> Quick Add Customer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddCustomerForm">
                @csrf
                <div class="modal-body text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" id="quickCustomerName" class="form-control" placeholder="John Doe" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" id="quickCustomerPhone" class="form-control" placeholder="0300-1234567" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Customer Type <span class="text-danger">*</span></label>
                            <select id="quickCustomerType" class="form-select" required>
                                <option value="retail" selected>Retail Customer</option>
                                <option value="wholesale">Wholesale Customer</option>
                                <option value="corporate">Corporate Customer</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Opening Balance (PKR)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" id="quickCustomerOpeningBalance" class="form-control" value="0.00">
                                <select id="quickCustomerOpeningBalanceType" class="form-select" style="max-width: 120px;">
                                    <option value="debit" selected>Receivable</option>
                                    <option value="credit">Payable</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="quick_action" value="save_and_close" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-check me-1"></i> Save & Close</button>
                    <button type="submit" name="quick_action" value="save_and_new" class="btn btn-primary fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Save & New</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Vendor Modal -->
<div class="modal fade" id="quickAddVendorModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-truck-field me-1"></i> Quick Add Vendor / Supplier</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddVendorForm">
                @csrf
                <div class="modal-body text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Vendor Business / Name <span class="text-danger">*</span></label>
                            <input type="text" id="quickVendorName" class="form-control" placeholder="ABC Traders" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" id="quickVendorPhone" class="form-control" placeholder="0300-9876543" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label font-weight-bold">Opening Balance (PKR)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" id="quickVendorOpeningBalance" class="form-control" value="0.00">
                                <select id="quickVendorOpeningBalanceType" class="form-select" style="max-width: 140px;">
                                    <option value="credit" selected>Payable (Debt)</option>
                                    <option value="debit">Advance Paid</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="quick_action" value="save_and_close" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-check me-1"></i> Save & Close</button>
                    <button type="submit" name="quick_action" value="save_and_new" class="btn btn-primary fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Save & New</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Bank Account Modal -->
<div class="modal fade" id="quickAddAccountModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-building-columns me-1"></i> Quick Add Bank Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddAccountForm">
                @csrf
                <div class="modal-body text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Account Title / Name <span class="text-danger">*</span></label>
                            <input type="text" id="quickAccountTitle" class="form-control" placeholder="e.g. HBL Business Account" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" id="quickBankName" class="form-control" placeholder="e.g. HBL / Meezan Bank" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Account Number / IBAN <span class="text-danger">*</span></label>
                            <input type="text" id="quickAccountNumber" class="form-control" placeholder="e.g. 001234567890" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-weight-bold">Opening Balance (PKR)</label>
                            <input type="number" step="0.01" id="quickAccountOpeningBalance" class="form-control" value="0.00">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="quick_action" value="save_and_close" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-check me-1"></i> Save & Close</button>
                    <button type="submit" name="quick_action" value="save_and_new" class="btn btn-primary fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Save & New</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        let activeQuickAction = 'save_and_close';
        $(document).on('click', 'button[name="quick_action"]', function() {
            activeQuickAction = $(this).val() || 'save_and_close';
        });

        function showQuickSuccess(formId, message) {
            let alertHtml = `<div class="alert alert-success alert-dismissible fade show p-2 mb-3 small quick-alert" role="alert">
                <i class="fa-solid fa-circle-check me-1"></i> ${message}
                <button type="button" class="btn-close p-2" data-bs-dismiss="alert"></button>
            </div>`;
            $('#' + formId + ' .modal-body').find('.quick-alert').remove();
            $('#' + formId + ' .modal-body').prepend(alertHtml);
            setTimeout(function() {
                $('#' + formId + ' .quick-alert').fadeOut(400, function() { $(this).remove(); });
            }, 3000);
        }

        // Quick Add Category
        $('#quickAddCategoryForm').on('submit', function(e) {
            e.preventDefault();
            let name = $('#quickCategoryName').val().trim();
            if (!name) return;

            $.ajax({
                url: "{{ route('tenant.categories.store') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    name: name
                },
                success: function(res) {
                    if (res.success && res.category) {
                        if (typeof categoriesData !== 'undefined' && Array.isArray(categoriesData)) {
                            categoriesData.push(res.category);
                        }
                        let opt = new Option(res.category.name, res.category.id, true, true);
                        $('select[name="category_id"], .category-filter, #productCategorySelect').append(opt).trigger('change');
                        $('#quickCategoryName').val('');
                        if (activeQuickAction === 'save_and_new') {
                            showQuickSuccess('quickAddCategoryForm', `Category '${res.category.name}' created! Ready for next.`);
                            $('#quickCategoryName').focus();
                        } else {
                            $('#quickAddCategoryModal').modal('hide');
                        }
                    }
                },
                error: function(err) {
                    alert('Error saving category: ' + (err.responseJSON?.message || 'Please try again.'));
                }
            });
        });

        // Quick Add Brand
        $('#quickAddBrandForm').on('submit', function(e) {
            e.preventDefault();
            let name = $('#quickBrandName').val().trim();
            if (!name) return;

            $.ajax({
                url: "{{ route('tenant.brands.store') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    name: name
                },
                success: function(res) {
                    if (res.success && res.brand) {
                        let opt = new Option(res.brand.name, res.brand.id, true, true);
                        $('select[name="brand_id"]').append(opt).trigger('change');
                        $('#quickBrandName').val('');
                        if (activeQuickAction === 'save_and_new') {
                            showQuickSuccess('quickAddBrandForm', `Brand '${res.brand.name}' created! Ready for next.`);
                            $('#quickBrandName').focus();
                        } else {
                            $('#quickAddBrandModal').modal('hide');
                        }
                    }
                },
                error: function(err) {
                    alert('Error saving brand: ' + (err.responseJSON?.message || 'Please try again.'));
                }
            });
        });

        // Quick Add Unit
        $('#quickAddUnitForm').on('submit', function(e) {
            e.preventDefault();
            let name = $('#quickUnitName').val().trim();
            let shortName = $('#quickUnitShortName').val().trim();
            if (!name || !shortName) return;

            $.ajax({
                url: "{{ route('tenant.units.store') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    name: name,
                    short_name: shortName
                },
                success: function(res) {
                    if (res.success && res.unit) {
                        let opt = new Option(`${res.unit.name} (${res.unit.short_name})`, res.unit.id, true, true);
                        $('select[name="unit_id"]').append(opt).trigger('change');
                        $('#quickUnitName').val('');
                        $('#quickUnitShortName').val('');
                        if (activeQuickAction === 'save_and_new') {
                            showQuickSuccess('quickAddUnitForm', `Unit '${res.unit.name}' created! Ready for next.`);
                            $('#quickUnitName').focus();
                        } else {
                            $('#quickAddUnitModal').modal('hide');
                        }
                    }
                },
                error: function(err) {
                    alert('Error saving unit: ' + (err.responseJSON?.message || 'Please try again.'));
                }
            });
        });

        // Quick Add Customer
        $('#quickAddCustomerForm').on('submit', function(e) {
            e.preventDefault();
            let name = $('#quickCustomerName').val().trim();
            let phone = $('#quickCustomerPhone').val().trim();
            let type = $('#quickCustomerType').val();
            let ob = $('#quickCustomerOpeningBalance').val();
            let obType = $('#quickCustomerOpeningBalanceType').val();
            if (!name || !phone) return;

            $.ajax({
                url: "{{ route('tenant.customers.store') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    name: name,
                    phone: phone,
                    customer_type: type,
                    opening_balance: ob,
                    opening_balance_type: obType
                },
                success: function(res) {
                    if (res.success && res.customer) {
                        let text = `${res.customer.name} (Code: ${res.customer.customer_code})`;
                        let opt = new Option(text, res.customer.id, true, true);
                        $('select[name="customer_id"], #customerSelect').append(opt).trigger('change');
                        $('#quickCustomerName').val('');
                        $('#quickCustomerPhone').val('');
                        $('#quickCustomerOpeningBalance').val('0.00');
                        if (activeQuickAction === 'save_and_new') {
                            showQuickSuccess('quickAddCustomerForm', `Customer '${res.customer.name}' created! Ready for next.`);
                            $('#quickCustomerName').focus();
                        } else {
                            $('#quickAddCustomerModal').modal('hide');
                        }
                    }
                },
                error: function(err) {
                    alert('Error saving customer: ' + (err.responseJSON?.message || 'Please try again.'));
                }
            });
        });

        // Quick Add Vendor
        $('#quickAddVendorForm').on('submit', function(e) {
            e.preventDefault();
            let name = $('#quickVendorName').val().trim();
            let phone = $('#quickVendorPhone').val().trim();
            let ob = $('#quickVendorOpeningBalance').val();
            let obType = $('#quickVendorOpeningBalanceType').val();
            if (!name || !phone) return;

            $.ajax({
                url: "{{ route('tenant.vendors.store') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    name: name,
                    phone: phone,
                    opening_balance: ob,
                    opening_balance_type: obType
                },
                success: function(res) {
                    if (res.success && res.vendor) {
                        let text = `${res.vendor.name} (Code: ${res.vendor.vendor_code})`;
                        let opt = new Option(text, res.vendor.id, true, true);
                        $('select[name="vendor_id"], #vendorSelect').append(opt).trigger('change');
                        $('#quickVendorName').val('');
                        $('#quickVendorPhone').val('');
                        $('#quickVendorOpeningBalance').val('0.00');
                        if (activeQuickAction === 'save_and_new') {
                            showQuickSuccess('quickAddVendorForm', `Vendor '${res.vendor.name}' created! Ready for next.`);
                            $('#quickVendorName').focus();
                        } else {
                            $('#quickAddVendorModal').modal('hide');
                        }
                    }
                },
                error: function(err) {
                    alert('Error saving vendor: ' + (err.responseJSON?.message || 'Please try again.'));
                }
            });
        });

        // Quick Add Account
        $('#quickAddAccountForm').on('submit', function(e) {
            e.preventDefault();
            let title = $('#quickAccountTitle').val().trim();
            let bank = $('#quickBankName').val().trim();
            let number = $('#quickAccountNumber').val().trim();
            let ob = $('#quickAccountOpeningBalance').val();
            if (!title || !bank || !number) return;

            $.ajax({
                url: "{{ route('tenant.bank-accounts.store') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    account_name: title,
                    bank_name: bank,
                    account_number: number,
                    opening_balance: ob
                },
                success: function(res) {
                    if (res.success && res.account) {
                        let text = `${res.account.account_name} (${res.account.bank_name})`;
                        let opt = new Option(text, res.account.id, true, true);
                        $('select[name="account_id"], #accountSelect').append(opt).trigger('change');
                        $('#quickAccountTitle').val('');
                        $('#quickBankName').val('');
                        $('#quickAccountNumber').val('');
                        $('#quickAccountOpeningBalance').val('0.00');
                        if (activeQuickAction === 'save_and_new') {
                            showQuickSuccess('quickAddAccountForm', `Bank account '${res.account.account_name}' created! Ready for next.`);
                            $('#quickAccountTitle').focus();
                        } else {
                            $('#quickAddAccountModal').modal('hide');
                        }
                    }
                },
                error: function(err) {
                    alert('Error saving account: ' + (err.responseJSON?.message || 'Please try again.'));
                }
            });
        });
    });
</script>
