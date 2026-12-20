<!DOCTYPE html>
<html class="loading" id="mainHtml" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, maximum-scale=5.0">
    <title>@yield('title', 'Branch Panel') | {{ config('app.name') }}</title>
    <link rel="apple-touch-icon" href="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
    <!-- BEGIN: CSS (Exact same FieldOra theme as Admin Panel) -->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/app-assets/vendors/css/extensions/sweetalert2.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset(mix('css/admin.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/assets/css/fieldora-theme.css') }}?v={{ filemtime(public_path('admin/assets/css/fieldora-theme.css')) }}">
    <!-- END: CSS -->
    @stack('styles')
    <script>
        document.getElementById('mainHtml').classList.add(localStorage.getItem('light-layout-current-skin'))
    </script>
</head>
<!-- END: Head-->

<body class="vertical-layout vertical-menu-modern navbar-floating footer-static" data-open="click" data-menu="vertical-menu-modern" data-col="">

<!-- BEGIN: Header-->
@include('branch.inc.header')
<!-- END: Header-->

<!-- BEGIN: Main Menu-->
@include('branch.inc.sidebar')
<!-- END: Main Menu-->

<!-- BEGIN: Content-->
<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="content-body">
            @yield('content')
        </div>
    </div>
</div>
<!-- END: Content-->

<div class="sidenav-overlay"></div>
<div class="drag-target"></div>

<!-- BEGIN: Footer-->
@include('admin.inc.footer')
<!-- END: Footer-->

<script src="{{ asset('admin/app-assets/vendors/js/extensions/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset(mix('js/admin.js')) }}"></script>
{!! Toastr::message() !!}
@stack('scripts')
<script>
    function applyFieldoraIcons() {
        $('.card-title').each(function() {
            var $title = $(this);
            var $header = $title.closest('.card-header');
            var hasExistingIcon = $title.find('.fieldora-title-badge, i, svg').length > 0;
            var isStatCard = $title.closest('.fieldora-stat-card, .card-statistics').length > 0 || ($header.length > 0 && $header.find('.avatar').length > 0);
            if (!hasExistingIcon && !isStatCard) {
                var text = $title.text().trim().toLowerCase();
                var iconName = 'grid';

                if (text.includes('product') || text.includes('item')) iconName = 'box';
                else if (text.includes('pos order') || text.includes('pos')) iconName = 'shopping-cart';
                else if (text.includes('order')) iconName = 'shopping-bag';
                else if (text.includes('purchase')) iconName = 'truck';
                else if (text.includes('transfer') || text.includes('stock')) iconName = 'layers';
                else if (text.includes('user')) iconName = 'user';
                else if (text.includes('role') || text.includes('permission') || text.includes('access')) iconName = 'shield';
                else if (text.includes('category') || text.includes('unit')) iconName = 'tag';
                else if (text.includes('profile') || text.includes('password')) iconName = 'settings';

                $title.prepend('<span class="fieldora-title-badge mr-1"><i data-feather="' + iconName + '"></i></span>');
            }
        });

        $('button, a.btn, input[type="submit"]').each(function() {
            var $btn = $(this);
            if ($btn.find('i, svg').length === 0) {
                var text = $btn.text().trim().toLowerCase();
                var href = ($btn.attr('href') || '').toLowerCase();
                var icon = '';

                if (!text.startsWith('+') && (text.includes('add') || text.includes('create') || text.includes('new') || href.includes('create'))) {
                    icon = 'plus';
                } else if (text === 'filter') {
                    icon = 'filter';
                } else if (text === 'reset') {
                    icon = 'rotate-ccw';
                } else if (text.includes('save') || text.includes('submit') || text.includes('approve') || text.includes('receive')) {
                    icon = 'check';
                } else if (text.includes('cancel')) {
                    icon = 'x';
                } else if (text.includes('search')) {
                    icon = 'search';
                }

                if (icon) {
                    $btn.prepend('<i data-feather="' + icon + '" class="mr-50"></i>');
                }
            }
        });

        if (typeof feather !== 'undefined') {
            feather.replace({ width: 14, height: 14 });
        }
    }

    function formatSelect2Option(option) {
        if (!option.id) return option.text;
        var img = $(option.element).data('image');
        if (!img) return option.text;
        var fallback = "{{ asset('images/no-image.png') }}";
        return $(
            '<span class="d-inline-flex align-items-center" style="gap:8px;">' +
                '<img src="' + img + '" onerror="this.src=\'' + fallback + '\'" style="width:28px;height:28px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;flex-shrink:0;" />' +
                '<span>' + $('<div>').text(option.text).html() + '</span>' +
            '</span>'
        );
    }

    window.initBranchSelect2 = function(scope) {
        if (!$.fn.select2) return;
        var $root = scope ? $(scope) : $(document);
        $root.find('select').not('.no-select2').not('.dataTables_length select').each(function() {
            var $el = $(this);
            if ($el.closest('.dataTables_length').length) return;
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            var $modal = $el.closest('.modal');
            var opts = {
                width: '100%',
                templateResult: formatSelect2Option,
                templateSelection: formatSelect2Option,
                escapeMarkup: function(m) { return m; }
            };
            if ($modal.length) {
                opts.dropdownParent = $modal;
            }
            $el.select2(opts);
        });
    };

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

    $(document).ready(function() { applyFieldoraIcons(); window.initBranchSelect2(document); });
    $(window).on('load', function() { applyFieldoraIcons(); });
    $(document).ajaxComplete(function() { applyFieldoraIcons(); });

    @if ($errors->any())
    @foreach ($errors->all() as $error)
    toastr.error('{{ $error }}', 'Error', {
        closeButton: true,
        progressBar: true,
        showMethod: 'fadeIn',
        hideMethod: 'fadeOut',
        timeOut: 5000,
    });
    @endforeach
    @endif
</script>
</body>
</html>
