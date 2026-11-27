<style>
    /* Viewport-safe Order History Modal across Admin, Dealer, MyPanel & POS */
    #orderHistoryModal {
        padding-left: 12px !important;
        padding-right: 12px !important;
        overflow-y: hidden !important;
    }
    #orderHistoryModal .order-history-dialog {
        max-width: 780px;
        width: 100%;
        margin: 1rem auto;
        height: calc(100vh - 2rem);
        max-height: calc(100vh - 2rem);
        display: flex;
        align-items: center;
    }
    #orderHistoryModal .order-history-content {
        width: 100%;
        max-height: calc(100vh - 2rem) !important;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.28);
    }
    #orderHistoryModal .order-history-header {
        background: #0f172a !important;
        color: #ffffff !important;
        padding: 12px 18px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    #orderHistoryModal .order-history-close {
        background: rgba(255, 255, 255, 0.12);
        border: 0;
        color: #ffffff !important;
        width: 30px;
        height: 30px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        line-height: 1;
        padding: 0;
        margin: 0;
        opacity: 0.9;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    #orderHistoryModal .order-history-close:hover {
        background: rgba(255, 255, 255, 0.24);
        opacity: 1;
    }
    #orderHistoryModal #orderHistoryModalBody {
        flex: 1 1 auto;
        min-height: 0 !important;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 12px 16px !important;
        background: #f8fafc;
        overscroll-behavior: contain;
    }
    #orderHistoryModal .order-history-footer {
        padding: 10px 18px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        flex-shrink: 0;
        display: flex;
        justify-content: flex-end;
    }
    @media (max-width: 767.98px) {
        #orderHistoryModal .order-history-dialog {
            margin: 0.5rem auto;
            height: calc(100vh - 1rem);
            max-height: calc(100vh - 1rem);
        }
        #orderHistoryModal .order-history-content {
            max-height: calc(100vh - 1rem) !important;
            border-radius: 10px;
        }
        #orderHistoryModal #orderHistoryModalBody {
            max-height: calc(100vh - 118px);
            padding: 10px 12px !important;
        }
    }
</style>

<!-- Order History Modal -->
<div class="modal fade text-left" id="orderHistoryModal" tabindex="-1" role="dialog" aria-labelledby="orderHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg order-history-dialog" role="document">
        <div class="modal-content order-history-content">
            <div class="modal-header order-history-header">
                <h5 class="modal-title text-white d-flex align-items-center mb-0" id="orderHistoryModalLabel" style="font-size: 15.5px; font-weight: 700;">
                    <i data-feather="clock" class="mr-50 me-2" style="width: 17px; height: 17px;"></i>
                    <span id="orderHistoryModalTitle">Order Activity History</span>
                </h5>
                <button type="button" class="order-history-close closeOrderHistoryModal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="orderHistoryModalBody">
                <div class="text-center py-4" id="orderHistoryLoader">
                    <div class="spinner-border text-primary" role="status" style="width: 2.2rem; height: 2.2rem;">
                        <span class="sr-only visually-hidden">Loading history...</span>
                    </div>
                    <div class="mt-1 text-muted font-weight-bold fw-semibold" style="font-size: 13px;">Fetching complete activity log...</div>
                </div>
            </div>
            <div class="modal-footer order-history-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary px-2 closeOrderHistoryModal">Close</button>
            </div>
        </div>
    </div>
</div>

@php
    $isDealerPortal = request()->is('dealer/*') && \Illuminate\Support\Facades\Route::has('dealer.orders.history');
    $historyEndpointTemplate = $isDealerPortal
        ? route('dealer.orders.history', ['type' => '__TYPE__', 'id' => '__ID__'])
        : route('admin.orders.history', ['type' => '__TYPE__', 'id' => '__ID__']);
@endphp

<script>
    (function () {
        var endpointTemplate = @json($historyEndpointTemplate);

        function showHistoryModal() {
            var modalEl = document.getElementById('orderHistoryModal');
            if (!modalEl) return;
            if (window.jQuery && typeof jQuery.fn.modal === 'function') {
                jQuery(modalEl).modal('show');
            } else if (window.bootstrap && window.bootstrap.Modal) {
                if (typeof window.bootstrap.Modal.getOrCreateInstance === 'function') {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else {
                    var inst = new window.bootstrap.Modal(modalEl);
                    inst.show();
                }
            }
        }

        function hideHistoryModal() {
            var modalEl = document.getElementById('orderHistoryModal');
            if (!modalEl) return;
            if (window.jQuery && typeof jQuery.fn.modal === 'function') {
                jQuery(modalEl).modal('hide');
            } else if (window.bootstrap && window.bootstrap.Modal) {
                if (typeof window.bootstrap.Modal.getInstance === 'function') {
                    var inst = window.bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                }
            }
        }

        $(document).on('click', '.closeOrderHistoryModal', function (e) {
            e.preventDefault();
            hideHistoryModal();
        });

        // Support collapse toggle across both Bootstrap 4 and Bootstrap 5
        $(document).on('click', '.toggle-history-details', function (e) {
            e.preventDefault();
            var targetSel = $(this).attr('data-target-box');
            if (!targetSel) return;
            var $box = $(targetSel);
            if ($box.length) {
                $box.stop(true, true).slideToggle(160);
                var expanded = $(this).attr('aria-expanded') === 'true';
                $(this).attr('aria-expanded', expanded ? 'false' : 'true');
            }
        });

        // Universal Order History Trigger
        $(document).on('click', '.view-order-history', function (e) {
            e.preventDefault();
            var btn = $(this);
            var orderId = btn.data('order-id') || btn.data('id');
            var orderType = btn.data('order-type') || btn.data('type') || 'pos_order';
            var orderNumber = btn.data('order-number') || '';

            var titleElem = $('#orderHistoryModalTitle');
            var bodyElem = $('#orderHistoryModalBody');

            titleElem.text('Activity History' + (orderNumber ? ' - ' + orderNumber : ''));
            bodyElem.scrollTop(0).html(`
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status" style="width: 2.2rem; height: 2.2rem;"></div>
                    <div class="mt-1 text-muted font-weight-bold fw-semibold" style="font-size: 13px;">Loading activity history...</div>
                </div>
            `);

            showHistoryModal();

            var url = endpointTemplate
                .replace('__TYPE__', encodeURIComponent(orderType))
                .replace('__ID__', encodeURIComponent(orderId));

            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.success && res.html) {
                        bodyElem.scrollTop(0).html(res.html);
                        if (res.order_number) {
                            titleElem.text(res.type_label + ' History - ' + res.order_number);
                        }
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    } else {
                        bodyElem.html(`
                            <div class="alert alert-warning m-1">
                                Failed to load activity history: ${res.message || 'Unknown error'}
                            </div>
                        `);
                    }
                },
                error: function (xhr) {
                    var msg = 'Failed to load order history. Please try again.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    bodyElem.html(`
                        <div class="alert alert-danger m-1">
                            <i data-feather="alert-circle" class="mr-50"></i> ${msg}
                        </div>
                    `);
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                }
            });
        });
    })();
</script>
