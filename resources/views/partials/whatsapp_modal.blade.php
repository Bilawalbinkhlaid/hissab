<!-- WhatsApp Receipt & PDF Modal -->
<div class="modal fade" id="whatsappReceiptModal" tabindex="-1" aria-labelledby="whatsappReceiptModalLabel" aria-hidden="true" style="z-index: 1080;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold d-flex align-items-center" id="whatsappReceiptModalLabel">
                    <i class="fa-brands fa-whatsapp fa-xl me-2"></i> Send Receipt & PDF via WhatsApp
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Customer & Document Card -->
                <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                <i class="fa-solid fa-user-check fa-lg"></i>
                            </div>
                            <div>
                                <div class="text-muted extra-small" style="font-size: 0.75rem;">RECIPIENT CUSTOMER</div>
                                <h6 class="fw-bold mb-0 text-dark" id="whatsappCustomerName">Customer Name</h6>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-white text-dark border px-3 py-2 fw-semibold" id="whatsappDocTitle">
                                <i class="fa-solid fa-file-invoice me-1 text-primary"></i> Receipt
                            </span>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fw-semibold">
                                <i class="fa-solid fa-file-pdf me-1"></i> PDF Ready
                            </span>
                        </div>
                    </div>
                </div>

                <!-- PDF Guidance Notice (Shown after download / send) -->
                <div id="pdfDownloadNotice" class="alert alert-success d-none py-2 px-3 mb-3 small fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-circle-check text-success fa-xl me-2"></i>
                        <div>
                            <strong>PDF File Downloaded!</strong> WhatsApp chat opened. You can also drag & drop or attach (📎) the downloaded PDF file directly into WhatsApp chat.
                        </div>
                    </div>
                </div>

                <!-- Phone Input -->
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">Customer WhatsApp Number <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white text-success fw-bold border-end-0">
                            <i class="fa-solid fa-phone me-1"></i>
                        </span>
                        <input type="text" id="whatsappCustomerPhone" class="form-control border-start-0" placeholder="03001234567 or 923001234567">
                    </div>
                    <div class="form-text text-muted extra-small mt-1" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-circle-info me-1 text-info"></i> Standard Pakistani numbers like <code>03001234567</code> will automatically be formatted to international format (<code>923001234567</code>).
                    </div>
                </div>

                <!-- Message Preview -->
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark m-0">WhatsApp Message & PDF Link Preview</label>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnCopyWhatsAppText" style="font-size: 0.75rem;">
                                <i class="fa-regular fa-copy me-1"></i> <span id="copyBtnText">Copy Message</span>
                            </button>
                        </div>
                    </div>
                    <textarea id="whatsappMessageText" class="form-control font-monospace" rows="8" style="font-size: 0.82rem; line-height: 1.45; background-color: #f8fafc; white-space: pre-wrap;"></textarea>
                    <div class="text-muted extra-small mt-1" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-link me-1 text-success"></i> The message contains a direct, secure link for the customer to open and view the official PDF receipt with 1 tap.
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="modal-footer bg-light px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="#" id="btnDownloadPdfDirect" class="btn btn-outline-danger fw-semibold" target="_blank" download>
                        <i class="fa-solid fa-file-pdf me-1"></i> Download PDF File
                    </a>
                </div>
                <div class="d-flex gap-2">
                    <!-- Native Share (Mobile) -->
                    <button type="button" class="btn btn-primary d-none fw-semibold shadow-sm" id="btnNativeSharePdf">
                        <i class="fa-solid fa-share-nodes me-1"></i> Share PDF File Directly
                    </button>
                    <!-- Send PDF via WhatsApp -->
                    <button type="button" class="btn btn-success fw-bold px-4 shadow-sm" id="btnTriggerWhatsAppSend">
                        <i class="fa-brands fa-whatsapp fa-lg me-1"></i> Send PDF on WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var currentReceiptData = null;

    function cleanWhatsAppPhone(phone) {
        if (!phone) return '';
        var digits = phone.replace(/[^0-9]/g, '');
        if (digits.startsWith('00')) {
            digits = digits.substring(2);
        }
        if (digits.startsWith('0') && digits.length === 11) {
            digits = '92' + digits.substring(1);
        } else if (digits.length === 10 && digits.startsWith('3')) {
            digits = '92' + digits;
        }
        return digits;
    }

    function buildWhatsAppUrl(phone, text) {
        var clean = cleanWhatsAppPhone(phone);
        var encoded = encodeURIComponent(text || '');
        if (clean) {
            return 'https://wa.me/' + clean + '?text=' + encoded;
        }
        return 'https://wa.me/?text=' + encoded;
    }

    function populateWhatsAppModal(receipt) {
        currentReceiptData = receipt;
        $('#whatsappCustomerName').text(receipt.customer_name || 'Customer');
        $('#whatsappDocTitle').html('<i class="fa-solid fa-file-invoice me-1 text-primary"></i> ' + (receipt.title || 'Receipt'));
        $('#whatsappCustomerPhone').val(receipt.phone || '');
        $('#whatsappMessageText').val(receipt.message || '');
        $('#pdfDownloadNotice').addClass('d-none');

        // Set direct PDF download link
        if (receipt.pdf_download_url) {
            $('#btnDownloadPdfDirect').attr('href', receipt.pdf_download_url).removeClass('d-none');
        } else {
            $('#btnDownloadPdfDirect').addClass('d-none');
        }

        // Check if Web Share API with files is supported (primarily Mobile devices)
        if (navigator.canShare && receipt.pdf_download_url) {
            try {
                var testFile = new File(['test'], 'test.pdf', { type: 'application/pdf' });
                if (navigator.canShare({ files: [testFile] })) {
                    $('#btnNativeSharePdf').removeClass('d-none');
                } else {
                    $('#btnNativeSharePdf').addClass('d-none');
                }
            } catch(e) {
                $('#btnNativeSharePdf').addClass('d-none');
            }
        } else {
            $('#btnNativeSharePdf').addClass('d-none');
        }

        var modalEl = document.getElementById('whatsappReceiptModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    }

    window.openWhatsAppModal = function(type, id) {
        var btn = event ? $(event.target).closest('button, a') : null;
        var originalHtml = btn ? btn.html() : '';
        if (btn) {
            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading PDF...');
        }

        $.ajax({
            url: "{{ route('tenant.whatsapp.preview') }}",
            type: "GET",
            data: { type: type, id: id },
            success: function(res) {
                if (btn) btn.prop('disabled', false).html(originalHtml);
                if (res.success && res.receipt) {
                    populateWhatsAppModal(res.receipt);
                } else {
                    alert(res.message || 'Could not load WhatsApp receipt details.');
                }
            },
            error: function(err) {
                if (btn) btn.prop('disabled', false).html(originalHtml);
                alert(err.responseJSON?.message || 'Failed to generate PDF receipt for WhatsApp.');
            }
        });
    };

    $(document).ready(function() {
        // Send PDF on WhatsApp: auto-download PDF and open WhatsApp chat
        $('#btnTriggerWhatsAppSend').on('click', function() {
            var phone = $('#whatsappCustomerPhone').val();
            var text = $('#whatsappMessageText').val();

            if (!phone) {
                alert('Please enter customer phone number.');
                $('#whatsappCustomerPhone').focus();
                return;
            }

            // 1. Auto-download PDF file to merchant computer/device
            if (currentReceiptData && currentReceiptData.pdf_download_url) {
                var downloadIframe = document.getElementById('hiddenPdfDownloadFrame');
                if (!downloadIframe) {
                    downloadIframe = document.createElement('iframe');
                    downloadIframe.id = 'hiddenPdfDownloadFrame';
                    downloadIframe.style.display = 'none';
                    document.body.appendChild(downloadIframe);
                }
                downloadIframe.src = currentReceiptData.pdf_download_url;

                // Show download indicator
                $('#pdfDownloadNotice').removeClass('d-none');
            }

            // 2. Open WhatsApp Web / App
            var url = buildWhatsAppUrl(phone, text);
            window.open(url, '_blank');
        });

        // Native Web Share API (File sharing directly on Mobile WhatsApp)
        $('#btnNativeSharePdf').on('click', function() {
            if (!currentReceiptData || !currentReceiptData.pdf_download_url) return;

            var btn = $(this);
            var origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Attaching PDF...');

            fetch(currentReceiptData.pdf_download_url)
                .then(function(res) { return res.blob(); })
                .then(function(blob) {
                    var filename = (currentReceiptData.title || 'Receipt').replace(/[^a-zA-Z0-9_-]/g, '_') + '.pdf';
                    var file = new File([blob], filename, { type: 'application/pdf' });
                    var text = $('#whatsappMessageText').val();

                    if (navigator.canShare && navigator.canShare({ files: [file] })) {
                        return navigator.share({
                            files: [file],
                            title: currentReceiptData.title || 'Receipt',
                            text: text
                        });
                    } else {
                        throw new Error('Device does not support direct file sharing.');
                    }
                })
                .then(function() {
                    btn.prop('disabled', false).html(origHtml);
                })
                .catch(function(err) {
                    btn.prop('disabled', false).html(origHtml);
                    if (err.name !== 'AbortError') {
                        // Fallback to regular send
                        $('#btnTriggerWhatsAppSend').trigger('click');
                    }
                });
        });

        // Copy message text
        $('#btnCopyWhatsAppText').on('click', function() {
            var text = $('#whatsappMessageText').val();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    $('#copyBtnText').text('Copied!');
                    setTimeout(function() { $('#copyBtnText').text('Copy Message'); }, 2000);
                });
            } else {
                var el = document.getElementById('whatsappMessageText');
                el.select();
                document.execCommand('copy');
                $('#copyBtnText').text('Copied!');
                setTimeout(function() { $('#copyBtnText').text('Copy Message'); }, 2000);
            }
        });
    });
</script>
