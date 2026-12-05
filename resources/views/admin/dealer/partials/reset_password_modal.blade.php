<!-- Reset Dealer Password Modal -->
<div class="modal fade" id="dealerResetPasswordModal" tabindex="-1" role="dialog" aria-labelledby="dealerResetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 470px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header dealer-rp-header">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="dealer-rp-header-icon">
                        <i data-feather="key"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 text-white font-weight-bold" id="dealerResetPasswordModalLabel" style="font-size: 16px;">
                            Reset Dealer Password
                        </h5>
                        <small style="color: rgba(255,255,255,0.72); font-size: 12px;">
                            Set a new password or restore default phone password
                        </small>
                    </div>
                </div>
                <button type="button" class="close dealer-rp-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="dealerResetPasswordForm" novalidate>
                @csrf
                <input type="hidden" id="rp_dealer_id" value="{{ $dealer->id ?? '' }}">

                <div class="modal-body" style="background: #FDFAF5; padding: 20px 22px;">
                    <!-- Dealer Summary Card -->
                    <div class="dealer-rp-info-card mb-2">
                        <div class="dealer-rp-avatar">
                            <i data-feather="user"></i>
                        </div>
                        <div class="flex-grow-1 min-width-0">
                            <div class="font-weight-bold text-dark text-truncate" id="rp_dealer_name" style="font-size: 14.5px; color: #111c38 !important;">
                                {{ $dealer->name ?? '-' }}
                            </div>
                            <div class="d-flex flex-wrap align-items-center mt-25" style="gap: 10px; font-size: 12.5px; color: #64748b;">
                                <span><i data-feather="phone" style="width: 12px; height: 12px; margin-right: 3px;"></i><strong id="rp_dealer_phone" style="color: #334155;">{{ $dealer->phone ?? '-' }}</strong></span>
                                <span id="rp_dealer_shop_wrap" class="{{ empty($dealer->shop_name) ? 'd-none' : '' }}"><i data-feather="shopping-bag" style="width: 12px; height: 12px; margin-right: 3px;"></i><span id="rp_dealer_shop">{{ $dealer->shop_name ?? '' }}</span></span>
                            </div>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="form-group mb-1">
                        <label for="rp_password" class="font-weight-bold mb-50" style="font-size: 13px; color: #1e293b;">
                            New Password <span class="text-danger">*</span>
                        </label>
                        <div class="dealer-rp-input-wrap">
                            <input type="password" name="password" id="rp_password" class="form-control bg-white pr-4" placeholder="Enter new password (min 6 characters)" autocomplete="new-password" required>
                            <button type="button" class="dealer-rp-eye" data-target="#rp_password" title="Show/Hide password" tabindex="-1">
                                <i data-feather="eye"></i>
                            </button>
                        </div>
                        <span class="text-danger small d-block mt-25 error-text rp_password_error"></span>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-group mb-2">
                        <label for="rp_password_confirmation" class="font-weight-bold mb-50" style="font-size: 13px; color: #1e293b;">
                            Confirm New Password <span class="text-danger">*</span>
                        </label>
                        <div class="dealer-rp-input-wrap">
                            <input type="password" name="password_confirmation" id="rp_password_confirmation" class="form-control bg-white pr-4" placeholder="Re-enter new password" autocomplete="new-password" required>
                            <button type="button" class="dealer-rp-eye" data-target="#rp_password_confirmation" title="Show/Hide password" tabindex="-1">
                                <i data-feather="eye"></i>
                            </button>
                        </div>
                        <span class="text-danger small d-block mt-25 error-text rp_password_confirmation_error"></span>
                    </div>

                    <!-- Quick Reset Option -->
                    <div class="dealer-rp-quick-box">
                        <div>
                            <div class="font-weight-bold" style="font-size: 12.5px; color: #111c38;">Quick Default Reset</div>
                            <div style="font-size: 11.5px; color: #64748b;">Set password back to dealer's phone number</div>
                        </div>
                        <button type="button" class="btn btn-sm dealer-rp-phone-btn" id="dealerDefaultPhonePassBtn">
                            <i data-feather="smartphone"></i> Use Phone No
                        </button>
                    </div>
                </div>

                <div class="modal-footer border-top d-flex justify-content-end align-items-center" style="background: #ffffff; border-color: #efeae2 !important; padding: 14px 22px; gap: 10px;">
                    <button type="button" class="btn btn-outline-secondary dealer-rp-cancel-btn" data-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary dealer-rp-submit-btn" id="dealerSavePassBtn">
                        <i data-feather="check" class="mr-50"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
    #dealerResetPasswordModal .dealer-rp-header {
        background: #111c38 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        padding: 16px 22px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
    }

    #dealerResetPasswordModal .dealer-rp-header-icon {
        width: 38px;
        height: 38px;
        min-width: 38px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.16);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
    }

    #dealerResetPasswordModal .dealer-rp-header-icon svg {
        width: 18px;
        height: 18px;
        stroke: #ffffff;
    }

    #dealerResetPasswordModal .dealer-rp-close {
        position: static !important;
        background: rgba(255, 255, 255, 0.12) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        border-radius: 8px !important;
        width: 32px !important;
        height: 32px !important;
        color: #ffffff !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0 !important;
        opacity: 0.9 !important;
        transform: none !important;
        box-shadow: none !important;
        text-shadow: none !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }

    #dealerResetPasswordModal .dealer-rp-close:hover {
        background: #ea5455 !important;
        border-color: #ea5455 !important;
        color: #ffffff !important;
        opacity: 1 !important;
    }

    #dealerResetPasswordModal .dealer-rp-close span {
        font-size: 20px !important;
        line-height: 1 !important;
        color: #ffffff !important;
        margin-top: -2px;
    }

    #dealerResetPasswordModal .dealer-rp-info-card {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #ffffff;
        border: 1px solid #e7e0d5;
        border-radius: 10px;
        padding: 12px 14px;
    }

    #dealerResetPasswordModal .dealer-rp-avatar {
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 10px;
        background: #eef2f7;
        color: #111c38;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    #dealerResetPasswordModal .dealer-rp-avatar svg {
        width: 18px;
        height: 18px;
    }

    #dealerResetPasswordModal .dealer-rp-input-wrap {
        position: relative;
    }

    #dealerResetPasswordModal .dealer-rp-input-wrap .form-control {
        height: 40px !important;
        padding-right: 40px !important;
        background: #ffffff !important;
        border: 1px solid #dfd7cc !important;
        border-radius: 8px !important;
    }

    #dealerResetPasswordModal .dealer-rp-input-wrap .form-control:focus {
        border-color: #111c38 !important;
        box-shadow: 0 0 0 3px rgba(17, 28, 56, 0.08) !important;
    }

    #dealerResetPasswordModal .dealer-rp-eye {
        position: absolute;
        top: 50%;
        right: 8px;
        transform: translateY(-50%);
        background: transparent !important;
        border: none !important;
        padding: 4px 6px !important;
        color: #64748b !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        outline: none !important;
        box-shadow: none !important;
    }

    #dealerResetPasswordModal .dealer-rp-eye:hover {
        color: #111c38 !important;
    }

    #dealerResetPasswordModal .dealer-rp-quick-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #f5f0e6;
        border: 1px dashed #d5cab9;
        border-radius: 10px;
        padding: 11px 14px;
    }

    #dealerResetPasswordModal .dealer-rp-phone-btn {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #111c38 !important;
        font-weight: 600 !important;
        font-size: 12px !important;
        padding: 6px 12px !important;
        border-radius: 7px !important;
        white-space: nowrap !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px;
        height: auto !important;
        min-height: 32px !important;
        min-width: 0 !important;
        margin: 0 !important;
        transition: all 0.15s ease !important;
    }

    #dealerResetPasswordModal .dealer-rp-phone-btn:hover {
        background: #111c38 !important;
        border-color: #111c38 !important;
        color: #ffffff !important;
    }

    #dealerResetPasswordModal .dealer-rp-cancel-btn,
    #dealerResetPasswordModal .dealer-rp-submit-btn {
        height: 38px !important;
        padding: 0 18px !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
    }

    @media (max-width: 575.98px) {
        #dealerResetPasswordModal .dealer-rp-quick-box {
            flex-direction: column;
            align-items: flex-start;
        }
        #dealerResetPasswordModal .dealer-rp-phone-btn {
            width: 100%;
            justify-content: center !important;
        }
        #dealerResetPasswordModal .modal-footer {
            flex-direction: column-reverse;
        }
        #dealerResetPasswordModal .dealer-rp-cancel-btn,
        #dealerResetPasswordModal .dealer-rp-submit-btn {
            width: 100%;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    $(function () {
        var $modal = $('#dealerResetPasswordModal');
        if ($modal.length && !$modal.parent().is('body')) {
            $modal.appendTo('body');
        }

        function refreshRpIcons() {
            if (typeof feather !== 'undefined') {
                feather.replace({ width: 14, height: 14 });
            }
        }

        function resetRpModalState() {
            $('#dealerResetPasswordForm').trigger('reset');
            $('.rp_password_error, .rp_password_confirmation_error').text('');
            $('#rp_password, #rp_password_confirmation').attr('type', 'password').removeClass('is-invalid');
            $('.dealer-rp-eye').html('<i data-feather="eye"></i>');
            $('#dealerSavePassBtn').html('<i data-feather="check" class="mr-50"></i> Update Password').prop('disabled', false);
            $('#dealerDefaultPhonePassBtn').html('<i data-feather="smartphone"></i> Use Phone No').prop('disabled', false);
            refreshRpIcons();
        }

        // Open modal dynamically from any .resetPasswordBtn trigger
        $(document).on('click', '.resetPasswordBtn', function () {
            var id = $(this).data('id');
            var name = $(this).data('name') || '-';
            var phone = $(this).data('phone') || '-';
            var shop = $(this).data('shop') || '';

            resetRpModalState();
            $('#rp_dealer_id').val(id);
            $('#rp_dealer_name').text(name);
            $('#rp_dealer_phone').text(phone);

            if (shop) {
                $('#rp_dealer_shop').text(shop);
                $('#rp_dealer_shop_wrap').removeClass('d-none');
            } else {
                $('#rp_dealer_shop').text('');
                $('#rp_dealer_shop_wrap').addClass('d-none');
            }

            $modal.modal('show');
            setTimeout(function () {
                $('#rp_password').trigger('focus');
            }, 250);
        });

        $modal.on('hidden.bs.modal', function () {
            resetRpModalState();
        });

        // Show / Hide password toggle
        $(document).on('click', '#dealerResetPasswordModal .dealer-rp-eye', function () {
            var $input = $($(this).data('target'));
            if (!$input.length) return;
            var isPassword = $input.attr('type') === 'password';
            $input.attr('type', isPassword ? 'text' : 'password');
            $(this).html(isPassword ? '<i data-feather="eye-off"></i>' : '<i data-feather="eye"></i>');
            refreshRpIcons();
        });

        // Clear inline error as user types
        $('#rp_password, #rp_password_confirmation').on('input', function () {
            $(this).removeClass('is-invalid');
            if (this.id === 'rp_password') {
                $('.rp_password_error').text('');
            } else {
                $('.rp_password_confirmation_error').text('');
            }
        });

        // Submit custom password
        $('#dealerResetPasswordForm').on('submit', function (e) {
            e.preventDefault();
            var id = $('#rp_dealer_id').val();
            var password = $('#rp_password').val();
            var confirmation = $('#rp_password_confirmation').val();

            $('.rp_password_error, .rp_password_confirmation_error').text('');
            $('#rp_password, #rp_password_confirmation').removeClass('is-invalid');

            var hasError = false;
            if (!password || password.length < 6) {
                $('#rp_password').addClass('is-invalid');
                $('.rp_password_error').text('Password must be at least 6 characters.');
                hasError = true;
            }
            if (password !== confirmation) {
                $('#rp_password_confirmation').addClass('is-invalid');
                $('.rp_password_confirmation_error').text('Password confirmation does not match.');
                hasError = true;
            }
            if (hasError) return;

            $('#dealerSavePassBtn').html('<span class="spinner-border spinner-border-sm mr-50" role="status"></span> Updating...').prop('disabled', true);
            $('#dealerDefaultPhonePassBtn').prop('disabled', true);

            $.ajax({
                url: "{{ url('admin/dealer') }}/" + id + "/reset-password",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    mode: 'custom',
                    password: password,
                    password_confirmation: confirmation
                },
                success: function (data) {
                    $modal.modal('hide');
                    toastr.success(data.success || 'Dealer password updated successfully.');
                },
                error: function (xhr) {
                    $('#dealerSavePassBtn').html('<i data-feather="check" class="mr-50"></i> Update Password').prop('disabled', false);
                    $('#dealerDefaultPhonePassBtn').prop('disabled', false);
                    refreshRpIcons();

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        if (xhr.responseJSON.errors.password) {
                            $('#rp_password').addClass('is-invalid');
                            $('.rp_password_error').text(xhr.responseJSON.errors.password[0]);
                        }
                        if (xhr.responseJSON.errors.password_confirmation) {
                            $('#rp_password_confirmation').addClass('is-invalid');
                            $('.rp_password_confirmation_error').text(xhr.responseJSON.errors.password_confirmation[0]);
                        }
                        return;
                    }
                    toastr.error((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to reset password.');
                }
            });
        });

        // Quick reset to phone number
        $('#dealerDefaultPhonePassBtn').on('click', function () {
            var id = $('#rp_dealer_id').val();
            var phone = $('#rp_dealer_phone').text().trim();

            Swal.fire({
                title: 'Reset to phone number?',
                text: 'Dealer password will be reset to their phone number (' + phone + ').',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, reset it',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-primary',
                    cancelButton: 'btn btn-outline-secondary ml-1'
                },
                buttonsStyling: false
            }).then(function (result) {
                if (!result.isConfirmed) return;

                $('#dealerDefaultPhonePassBtn').html('<span class="spinner-border spinner-border-sm mr-50" role="status"></span> Resetting...').prop('disabled', true);
                $('#dealerSavePassBtn').prop('disabled', true);

                $.ajax({
                    url: "{{ url('admin/dealer') }}/" + id + "/reset-password",
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        mode: 'default'
                    },
                    success: function (data) {
                        $modal.modal('hide');
                        toastr.success(data.success || 'Password reset to dealer phone number.');
                    },
                    error: function (xhr) {
                        $('#dealerDefaultPhonePassBtn').html('<i data-feather="smartphone"></i> Use Phone No').prop('disabled', false);
                        $('#dealerSavePassBtn').prop('disabled', false);
                        refreshRpIcons();
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to reset password.');
                    }
                });
            });
        });
    });
</script>
@endpush
