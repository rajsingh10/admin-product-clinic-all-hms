@extends('layout.app')
@section('title', 'Personal WhatsApp')

@section('content')
<div class="content">
    <div class="page-header d-flex justify-content-between align-items-center">
        <div class="page-title">
            <h4>Personal WhatsApp</h4>
            <h6>Connect your WhatsApp via QR code (Baileys Bridge) &amp; manage message settings</h6>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="fab fa-whatsapp text-success me-2"></i>Connection Status</h5>
                    <span id="waStatusBadge" class="badge bg-secondary">Checking...</span>
                </div>
                <div class="card-body text-center">
                    <div id="waConnectedInfo" class="d-none mb-3">
                        <div class="alert alert-success py-2 mb-2">
                            <i class="fas fa-check-circle me-1"></i> Connected: <strong id="waConnectedPhone">-</strong>
                        </div>
                    </div>

                    <div id="waQrBox" class="d-none mb-3">
                        <p class="text-muted small mb-2">Scan this QR code with WhatsApp on your phone:</p>
                        <img id="waQrImg" src="" alt="WhatsApp QR" class="img-fluid border rounded p-2 bg-white" style="max-width: 240px;">
                    </div>

                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <button type="button" id="btnWaConnect" class="btn btn-success btn-sm">
                            <span class="btn-text"><i class="fas fa-qrcode me-1"></i>Connect / Show QR</span>
                        </button>
                        <button type="button" id="btnWaRefresh" class="btn btn-outline-primary btn-sm">
                            <span class="btn-text"><i class="fas fa-sync-alt me-1"></i>Refresh Status</span>
                        </button>
                        <button type="button" id="btnWaLogout" class="btn btn-outline-danger btn-sm d-none">
                            <span class="btn-text"><i class="fas fa-sign-out-alt me-1"></i>Disconnect</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Message &amp; Automation Settings</h5>
                </div>
                <div class="card-body">
                    <form id="personalWaForm">
                        <input type="hidden" name="send_method" value="personal">

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="send_to_party" name="send_to_party" value="1">
                                    <label class="form-check-label" for="send_to_party">Send to Party</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="copy_to_self" name="copy_to_self" value="1">
                                    <label class="form-check-label" for="copy_to_self">Copy to Self</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="attach_pdf" name="attach_pdf" value="1">
                                    <label class="form-check-label" for="attach_pdf">Attach PDF</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Default Invoice / Transaction Template</label>
                            <textarea class="form-control" id="message_template" name="message_template" rows="5"></textarea>
                            <div class="invalid-feedback" id="err_message_template"></div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" id="btnSaveWaSettings" class="btn btn-primary">
                                <span class="btn-text"><i class="fas fa-save me-1"></i>Save Settings</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    const authToken = localStorage.getItem('authToken') || '';
    const apiHeaders = authToken ? { 'Authorization': 'Bearer ' + authToken } : {};

    function toast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 3000 });
        }
    }

    function setLoading($btn, loading) {
        if (loading) {
            $btn.prop('disabled', true).data('orig', $btn.html()).html('<span class="spinner-border spinner-border-sm me-1"></span>Please wait...');
        } else {
            $btn.prop('disabled', false).html($btn.data('orig') || $btn.html());
        }
    }

    function renderStatus(data) {
        const connected = !!(data && (data.connected || data.already_logged));
        if (connected) {
            $('#waStatusBadge').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Connected');
            $('#waConnectedPhone').text(data.connected_phone || 'Active');
            $('#waConnectedInfo, #btnWaLogout').removeClass('d-none');
            $('#waQrBox').addClass('d-none');
        } else {
            $('#waStatusBadge').removeClass('bg-success').addClass('bg-secondary').text('Disconnected');
            $('#waConnectedInfo, #btnWaLogout').addClass('d-none');
            if (data && data.qr) {
                $('#waQrImg').attr('src', data.qr);
                $('#waQrBox').removeClass('d-none');
            }
        }
    }

    function loadSettings() {
        $.ajax({
            url: '/api/personal-whatsapp',
            type: 'GET',
            headers: apiHeaders,
            success: function(res) {
                if (res && res.data) {
                    $('#send_to_party').prop('checked', !!res.data.send_to_party);
                    $('#copy_to_self').prop('checked', !!res.data.copy_to_self);
                    $('#attach_pdf').prop('checked', !!res.data.attach_pdf);
                    $('#message_template').val(res.data.message_template || '');
                    renderStatus(res.data);
                }
            }
        });
    }

    $('#btnWaConnect').on('click', function() {
        const $btn = $(this);
        setLoading($btn, true);
        $.ajax({
            url: '/api/personal-whatsapp',
            type: 'POST',
            headers: apiHeaders,
            data: { send_method: 'personal', connect: 1, init_session: 1 },
            success: function(res) {
                renderStatus(res.data || {});
                toast('success', res.message || 'QR session started');
            },
            error: function(xhr) {
                toast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Bridge server offline or error');
            },
            complete: function() { setLoading($btn, false); }
        });
    });

    $('#btnWaRefresh').on('click', function() {
        const $btn = $(this);
        setLoading($btn, true);
        $.ajax({
            url: '/api/personal-whatsapp/status',
            type: 'GET',
            headers: apiHeaders,
            success: function(res) {
                renderStatus(res.data || res);
                toast('info', 'Status updated');
            },
            error: function() { toast('error', 'Failed to check status'); },
            complete: function() { setLoading($btn, false); }
        });
    });

    $('#btnWaLogout').on('click', function() {
        const $btn = $(this);
        Swal.fire({
            title: 'Disconnect WhatsApp?',
            text: 'You will need to scan the QR code again.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, disconnect'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            setLoading($btn, true);
            $.ajax({
                url: '/api/personal-whatsapp/logout',
                type: 'POST',
                headers: apiHeaders,
                success: function() {
                    renderStatus({ connected: false });
                    toast('success', 'Disconnected');
                },
                error: function() { toast('error', 'Failed to disconnect'); },
                complete: function() { setLoading($btn, false); }
            });
        });
    });

    $('#personalWaForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveWaSettings');
        $('#message_template').removeClass('is-invalid');
        setLoading($btn, true);
        $.ajax({
            url: '/api/personal-whatsapp',
            type: 'POST',
            headers: apiHeaders,
            data: {
                send_method: 'personal',
                send_to_party: $('#send_to_party').is(':checked') ? 1 : 0,
                copy_to_self: $('#copy_to_self').is(':checked') ? 1 : 0,
                attach_pdf: $('#attach_pdf').is(':checked') ? 1 : 0,
                message_template: $('#message_template').val()
            },
            success: function(res) {
                toast('success', res.message || 'Settings saved');
            },
            error: function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errs = xhr.responseJSON.errors;
                    if (errs.message_template) {
                        $('#message_template').addClass('is-invalid');
                        $('#err_message_template').text(errs.message_template[0]);
                    }
                }
                toast('error', 'Failed to save settings');
            },
            complete: function() { setLoading($btn, false); }
        });
    });

    loadSettings();
});
</script>
@endsection
