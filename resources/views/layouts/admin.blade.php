<!DOCTYPE html>
<html class="loading" id="mainHtml" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, maximum-scale=5.0">
    <meta name="description" content="">
    <meta name="keywords" content="">
    <meta name="author" content="">
    <title>@yield('page-title','Wood Machinery') | {{config('app.name')}}</title>
    <link rel="apple-touch-icon" href="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
    <!-- start:CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/app-assets/vendors/css/extensions/sweetalert2.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset(mix('css/admin.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/assets/css/fieldora-theme.css') }}?v={{ filemtime(public_path('admin/assets/css/fieldora-theme.css')) }}">
    <!-- END:CSS-->
    @stack('styles')
    <script>
        document.getElementById('mainHtml').classList.add(localStorage.getItem('light-layout-current-skin'))
    </script>
</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern  navbar-floating footer-static  " data-open="click" data-menu="vertical-menu-modern" data-col="">

<!-- BEGIN: Header-->
@include('admin.inc.header')
<!-- END: Header-->
<!-- BEGIN: Main Menu-->
@include('admin.inc.sidebar')
<!-- END: Main Menu-->
<!-- BEGIN: Content-->
<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        @php
            $hasCustomBreadcrumb = View::hasSection('breadcrumb');
            $hasHeaderRight = View::hasSection('content-header-right');
            $rawTitle = View::hasSection('page-title')
                ? trim($__env->yieldContent('page-title'))
                : trim($__env->yieldContent('title', ''));
            $rawTitle = html_entity_decode($rawTitle, ENT_QUOTES, 'UTF-8');
            $cleanTitle = preg_replace('/\s*[|\-]\s*(Wood\s*Machinery|Nozor).*$/i', '', $rawTitle);
            if (empty($cleanTitle)) {
                $cleanTitle = $rawTitle;
            }
        @endphp

        @if($hasCustomBreadcrumb)
            <div class="content-header row">
                <div class="content-header-left {{ $hasHeaderRight ? 'col-lg-7 col-md-6 col-12' : 'col-12' }} mb-2">
                    <div class="row breadcrumbs-top">
                        <div class="col-12">
                            @yield('breadcrumb')
                        </div>
                    </div>
                </div>
                @if($hasHeaderRight)
                <div class="content-header-right col-lg-5 col-md-6 col-12 text-md-right mb-2">
                    <div class="form-group breadcrumb-right mb-0">
                        @yield('content-header-right')
                    </div>
                </div>
                @endif
            </div>
        @elseif(!empty($cleanTitle) && !Route::is('admin.dashboard'))
            <div class="content-header row">
                <div class="content-header-left {{ $hasHeaderRight ? 'col-lg-7 col-md-6 col-12' : 'col-12' }} mb-2">
                    <div class="row breadcrumbs-top">
                        <div class="col-12">
                            <h2 class="content-header-title float-left mb-0">{{ $cleanTitle }}</h2>
                            <div class="breadcrumb-wrapper">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                                    <li class="breadcrumb-item active">{{ $cleanTitle }}</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                @if($hasHeaderRight)
                <div class="content-header-right col-lg-5 col-md-6 col-12 text-md-right mb-2">
                    <div class="form-group breadcrumb-right mb-0">
                        @yield('content-header-right')
                    </div>
                </div>
                @endif
            </div>
        @endif
        <div class="content-body">
            <!-- Dashboard Ecommerce Starts -->
            @yield('content')
            <!-- Dashboard Ecommerce ends -->
        </div>
    </div>
</div>
<!-- END: Content-->

<div class="sidenav-overlay"></div>
<div class="drag-target"></div>
<!-- BEGIN: Footer-->
@include('admin.inc.footer')
<!-- END: Footer-->
<!-- start: Page JS-->
<script src="{{ asset('admin/app-assets/vendors/js/extensions/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset(mix('js/admin.js')) }}"></script>
<!-- END: Page JS-->
{!! Toastr::message() !!}
@stack('scripts')
<script>
    function applyFieldoraIcons() {
        // 1. Set Card Title Icons across ALL blade pages (skip stat cards & titles that already have an icon)
        $('.card-title').each(function() {
            var $title = $(this);
            var $header = $title.closest('.card-header');
            var hasExistingIcon = $title.find('.fieldora-title-badge, i, svg').length > 0;
            var isStatCard = $title.closest('.fieldora-stat-card, .card-statistics').length > 0 || ($header.length > 0 && $header.find('.avatar').length > 0);
            if (!hasExistingIcon && !isStatCard) {
                var text = $title.text().trim().toLowerCase();
                var iconName = 'grid'; // default FieldOra SaaS icon
                
                if (text.includes('product') || text.includes('item')) iconName = 'box';
                else if (text.includes('web order')) iconName = 'globe';
                else if (text.includes('pos order') || text.includes('pos')) iconName = 'shopping-cart';
                else if (text.includes('dealer order') || text.includes('dealer')) iconName = 'truck';
                else if (text.includes('order')) iconName = 'shopping-bag';
                else if (text.includes('customer') || text.includes('party')) iconName = 'users';
                else if (text.includes('user')) iconName = 'user';
                else if (text.includes('worker') || text.includes('employee')) iconName = 'user-check';
                else if (text.includes('stock') || text.includes('inventory') || text.includes('adjustment')) iconName = 'layers';
                else if (text.includes('collection') || text.includes('payment') || text.includes('wallet') || text.includes('finance') || text.includes('due') || text.includes('balance') || text.includes('revenue')) iconName = 'dollar-sign';
                else if (text.includes('report') || text.includes('analytics') || text.includes('stat')) iconName = 'bar-chart-2';
                else if (text.includes('manufacture') || text.includes('fabric')) iconName = 'tool';
                else if (text.includes('role') || text.includes('permission') || text.includes('access')) iconName = 'shield';
                else if (text.includes('setting') || text.includes('setup')) iconName = 'settings';
                else if (text.includes('category') || text.includes('sub category')) iconName = 'tag';
                else if (text.includes('filter')) iconName = 'filter';
                else if (text.includes('history') || text.includes('statement')) iconName = 'clock';

                $title.prepend('<span class="fieldora-title-badge mr-1"><i data-feather="' + iconName + '"></i></span>');
            }
        });

        // 2. Set Button Icons across ALL blade pages
        $('button, a.btn, input[type="submit"]').each(function() {
            var $btn = $(this);
            if ($btn.find('i, svg').length === 0) {
                var text = $btn.text().trim().toLowerCase();
                var id = ($btn.attr('id') || '').toLowerCase();
                var href = ($btn.attr('href') || '').toLowerCase();
                var icon = '';

                if (!text.startsWith('+') && (text.includes('add') || text.includes('create') || text.includes('new') || href.includes('create'))) {
                    icon = 'plus';
                } else if (text === 'filter' || id.includes('filter')) {
                    icon = 'filter';
                } else if (text === 'reset' || id.includes('reset')) {
                    icon = 'rotate-ccw';
                } else if (text.includes('export') || text.includes('download')) {
                    icon = 'download';
                } else if (text.includes('excel')) {
                    icon = 'file-text';
                } else if (text.includes('pdf')) {
                    icon = 'file';
                } else if (text.includes('save') || text.includes('submit')) {
                    icon = 'check';
                } else if (text.includes('cancel') || text.includes('close')) {
                    icon = 'x';
                } else if (text.includes('print')) {
                    icon = 'printer';
                } else if (text.includes('search')) {
                    icon = 'search';
                }

                if (icon) {
                    $btn.prepend('<i data-feather="' + icon + '" class="mr-50"></i>');
                }
            }
        });

        if (typeof feather !== 'undefined') {
            feather.replace({
                width: 14,
                height: 14
            });
        }
    }

    $(document).ready(function() {
        applyFieldoraIcons();
    });

    $(window).on('load', function() {
        applyFieldoraIcons();
    });

    $(document).ajaxComplete(function() {
        applyFieldoraIcons();
    });

    // Global SweetAlert2 confirmation helper & delegated form[data-confirm] handler
    window.fieldoraConfirm = function(message, onConfirm, confirmText) {
        if (window.Swal) {
            Swal.fire({
                title: 'Are you sure?',
                text: message || 'Please confirm this action.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: confirmText || 'Yes, proceed',
                cancelButtonText: 'Cancel',
                customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-outline-secondary ml-1' },
                buttonsStyling: false
            }).then(function(result) {
                if (result.isConfirmed && typeof onConfirm === 'function') {
                    onConfirm();
                }
            });
        } else if (window.confirm(message || 'Are you sure?')) {
            if (typeof onConfirm === 'function') onConfirm();
        }
    };

    $(document).on('submit', 'form[data-confirm]', function(e) {
        var form = this;
        if ($(form).data('confirmed')) return true;
        e.preventDefault();
        window.fieldoraConfirm($(form).attr('data-confirm'), function() {
            $(form).data('confirmed', true);
            form.submit();
        }, $(form).attr('data-confirm-btn') || 'Yes, proceed');
    });

    // Ensure Select2 inside Bootstrap modals attaches its dropdown to the modal (fixes search focus & z-index)
    $(document).on('shown.bs.modal', '.modal', function() {
        if (!$.fn.select2) return;
        var $modal = $(this);
        $modal.find('select.select2').each(function() {
            var $sel = $(this);
            var instance = $sel.data('select2');
            if (instance && instance.options && instance.options.options && instance.options.options.dropdownParent && instance.options.options.dropdownParent.is($modal)) {
                return;
            }
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $sel.select2({
                width: '100%',
                dropdownParent: $modal
            });
        });
    });
    @if ($errors->any())
    @foreach ($errors->all() as $error)
    toastr.error('{{$error}}', 'Error', {
        closeButton: true,
        progressBar: true,
        showMethod: 'fadeIn',
        hideMethod: 'fadeOut',
        timeOut: 5000,
    });
    @endforeach
    @endif

    // Allow 2-finger pinch-to-zoom even when touching sidebar/overlay (prevents Hammer.js & PerfectScrollbar from blocking zoom)
    (function () {
        function allowPinchZoom(e) {
            if (e.touches && e.touches.length >= 2) {
                e.stopImmediatePropagation();
            }
        }
        document.addEventListener('touchstart', allowPinchZoom, { capture: true, passive: true });
        document.addEventListener('touchmove', allowPinchZoom, { capture: true, passive: true });
    })();

    // Real-time Web Order Notifications
    function fetchWebOrderNotifications() {
        $.ajax({
            url: '{{ route('admin.web-order.notifications') }}',
            type: 'GET',
            success: function(response) {
                if(response.count > 0) {
                    $('.notification-badge').text(response.count).show();
                    $('.notification-count').text(response.count + ' New');
                    $('.notification-list').html(response.html);
                } else {
                    $('.notification-badge').hide();
                    $('.notification-count').text('0 New');
                    $('.notification-list').html('<div class="p-2 text-center text-muted">No new web orders</div>');
                }

                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
            }
        });
    }

    // Fetch immediately on load, then every 10 seconds
    fetchWebOrderNotifications();
    setInterval(fetchWebOrderNotifications, 10000);
</script>

@include('admin.partials.order_history_modal')
</body>
<!-- END: Body-->

</html>
