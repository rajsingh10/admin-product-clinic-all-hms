@extends('layout.app')
@section('title', 'Personal WhatsApp')

@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex justify-content-between align-items-center mb-3">
            <div class="page-title">
                <h4 class="mb-0">Personal WhatsApp</h4>
                <h6 class="text-muted mb-0">Scan QR (WhatsApp Web style) and send custom text + invoice PDF</h6>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <p class="text-muted small mb-2">Choose how sale bills &amp; notifications should be sent on WhatsApp.</p>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <a href="{{ route('sms.template') }}" class="d-block text-decoration-none text-dark border rounded p-3 h-100" style="border-color: #e2e8f0 !important;">
                            <div class="fw-bold" style="font-size: 15px;">WhatsApp Business API</div>
                            <div class="text-muted small">Current Cloud API credentials and approved templates.</div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100 position-relative" style="border: 2px solid #22c55e !important; background: #f0fdf4;">
                            <div class="fw-bold" style="font-size: 15px;">Personal WhatsApp</div>
                            <div class="text-muted small">Scan QR (WhatsApp Web style) and send custom text + invoice PDF.</div>
                            <span class="position-absolute top-50 end-0 translate-middle-y me-3 text-success fs-5"><i class="fas fa-check-circle"></i></span>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <h5 class="mb-0 fw-bold">Personal WhatsApp</h5>
                    <span id="waStatusBadge" class="badge bg-secondary ms-2">Checking...</span>
                </div>
                <p class="text-muted small mb-3">Scan QR to link your phone. Sale bills will send this message with the invoice PDF.</p>

                <div class="border rounded p-3 mb-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div>
                            <div class="fw-semibold" style="font-size: 13.5px;">Personal WhatsApp daily usage</div>
                            <div id="waUsageText" class="text-muted small">0 of 100 messages sent today</div>
                        </div>
                        <span id="waRemainingBadge" class="badge rounded-pill" style="background: #dcfce7; color: #15803d; font-weight: 600;">100 REMAINING</span>
                    </div>
                    <div class="progress my-2" style="height: 6px; background: #e2e8f0;">
                        <div id="waUsageBar" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 11.5px;">
                        <span id="waUsageStatus">Personal WhatsApp disconnected</span>
                        <span id="waUsageReset">Resets tomorrow, 12:00 am</span>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between border rounded p-3 mb-4" style="max-width: 460px; border-color: #bbf7d0 !important; background: #f0fdf4;">
                    <div class="d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white" style="width: 38px; height: 38px;">
                            <i class="fab fa-whatsapp fs-5"></i>
                        </span>
                        <div>
                            <div class="fw-semibold" style="font-size: 14px;">Send via Personal WhatsApp</div>
                            <div id="waConnectedText" class="text-muted small">Not connected</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="btnWaConnect" class="btn btn-success btn-sm">
                            <span class="btn-text">Connect</span>
                        </button>
                        <button type="button" id="btnWaLogout" class="btn btn-outline-danger btn-sm d-none">
                            <span class="btn-text">Disconnect</span>
                        </button>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="border rounded p-3 text-center bg-light" style="border-style: dashed !important; min-height: 260px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                            <div id="waQrBox" class="d-none">
                                <img id="waQrImg" src="" alt="WhatsApp QR" class="img-fluid bg-white p-2 rounded border" style="max-width: 230px;">
                            </div>
                            <div id="waQrPlaceholder" class="text-muted small">
                                <i class="fas fa-qrcode fa-3x mb-2 text-secondary"></i>
                                <div>Click <strong>Connect</strong> to generate QR code</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <form id="personalWaForm">
                            <input type="hidden" name="send_method" value="personal">

                            <div class="mb-2">
                                <label class="form-label fw-semibold mb-1">Sale message</label>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @foreach(['{Firm_Name}', '{Transaction_Type}', '{Invoice_Amount}', '{Transaction_Balance}', '{Invoice_No}', '{Customer_Name}'] as $tag)
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 wa-var-pill" data-tag="{{ $tag }}" style="font-size: 11px;">{{ $tag }}</button>
                                    @endforeach
                                </div>
                                <textarea class="form-control" id="message_template" name="message_template" rows="6"></textarea>
                                <div class="invalid-feedback" id="err_message_template"></div>
                            </div>

                            <div class="row g-2 my-3">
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

                            <div class="d-flex justify-content-end mb-4">
                                <button type="submit" id="btnSaveWaSettings" class="btn btn-warning text-white fw-semibold">
                                    <span class="btn-text"><i class="fas fa-save me-1"></i>Save Message</span>
                                </button>
                            </div>

                            <hr class="my-3">

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0">Patient Message</label>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="lead_message_enabled" name="lead_message_enabled" value="1">
                                        <label class="form-check-label small" for="lead_message_enabled">Enabled</label>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @foreach(['{Firm_Name}', '{Patient_Name}', '{Patient_Phone}', '{Doctor_Name}'] as $tag)
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 wa-var-pill" data-target="#lead_message_template" data-tag="{{ $tag }}" style="font-size: 11px;">{{ $tag }}</button>
                                    @endforeach
                                </div>
                                <textarea class="form-control" id="lead_message_template" name="lead_message_template" rows="3" placeholder="Hello {Patient_Name}, welcome to {Firm_Name}..."></textarea>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0">Appointment Message</label>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="meeting_message_enabled" name="meeting_message_enabled" value="1">
                                        <label class="form-check-label small" for="meeting_message_enabled">Enabled</label>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @foreach(['{Firm_Name}', '{Patient_Name}', '{Doctor_Name}', '{Appointment_Date}', '{Appointment_Time}'] as $tag)
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 wa-var-pill" data-target="#meeting_message_template" data-tag="{{ $tag }}" style="font-size: 11px;">{{ $tag }}</button>
                                    @endforeach
                                </div>
                                <textarea class="form-control" id="meeting_message_template" name="meeting_message_template" rows="3" placeholder="Hello {Patient_Name}, your appointment is scheduled on {Appointment_Date}..."></textarea>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0">Followup Message</label>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="followup_message_enabled" name="followup_message_enabled" value="1">
                                        <label class="form-check-label small" for="followup_message_enabled">Enabled</label>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @foreach(['{Firm_Name}', '{Patient_Name}', '{Followup_Date}', '{Notes}'] as $tag)
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 wa-var-pill" data-target="#followup_message_template" data-tag="{{ $tag }}" style="font-size: 11px;">{{ $tag }}</button>
                                    @endforeach
                                </div>
                                <textarea class="form-control" id="followup_message_template" name="followup_message_template" rows="3" placeholder="Hello {Patient_Name}, your followup is scheduled on {Followup_Date}..."></textarea>
                            </div>
                        </form>
                    </div>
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

    let waPollTimer = null;

    function stopPolling() {
        if (waPollTimer) {
            clearInterval(waPollTimer);
            waPollTimer = null;
        }
    }

    function startPolling() {
        stopPolling();
        waPollTimer = setInterval(function() {
            $.ajax({
                url: '/api/personal-whatsapp/status',
                type: 'GET',
                headers: apiHeaders,
                success: function(res) {
                    const d = res.data || res;
                    renderStatus(d);
                    if (d && (d.connected || d.already_logged)) {
                        stopPolling();
                        toast('success', 'WhatsApp connected!');
                    }
                }
            });
        }, 3000);
    }

    function renderStatus(data) {
        const connected = !!(data && (data.connected || data.already_logged));
        const sent = parseInt((data && (data.daily_sent ?? data.messages_sent_today)) || 0, 10);
        const limit = parseInt((data && data.daily_limit) || 100, 10);
        const remaining = Math.max(0, limit - sent);
        const pct = limit > 0 ? Math.min(100, Math.round((sent / limit) * 100)) : 0;
        $('#waUsageText').text(sent + ' of ' + limit + ' messages sent today');
        $('#waRemainingBadge').text(remaining + ' REMAINING');
        $('#waUsageBar').css('width', pct + '%');
        $('#waUsageStatus').text(connected ? ('Connected: ' + (data.connected_phone || 'Active')) : 'Personal WhatsApp disconnected');

        if (connected) {
            $('#waStatusBadge').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Connected');
            $('#waConnectedText').text('Connected: ' + (data.connected_phone || 'Active'));
            $('#btnWaLogout').removeClass('d-none');
            $('#btnWaConnect').addClass('d-none');
            $('#waQrBox, #waQrPlaceholder').addClass('d-none');
        } else {
            $('#waStatusBadge').removeClass('bg-success').addClass('bg-danger').text('Disconnected');
            $('#waConnectedText').text('Not connected');
            $('#btnWaLogout').addClass('d-none');
            $('#btnWaConnect').removeClass('d-none');
            if (data && data.qr) {
                $('#waQrImg').attr('src', data.qr);
                $('#waQrBox').removeClass('d-none');
                $('#waQrPlaceholder').addClass('d-none');
            } else {
                $('#waQrBox').addClass('d-none');
                $('#waQrPlaceholder').removeClass('d-none');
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
                    $('#lead_message_enabled').prop('checked', !!res.data.lead_message_enabled);
                    $('#lead_message_template').val(res.data.lead_message_template || '');
                    $('#meeting_message_enabled').prop('checked', !!res.data.meeting_message_enabled);
                    $('#meeting_message_template').val(res.data.meeting_message_template || '');
                    $('#followup_message_enabled').prop('checked', !!res.data.followup_message_enabled);
                    $('#followup_message_template').val(res.data.followup_message_template || '');
                    renderStatus(res.data);
                }
            }
        });
    }

    $('.wa-var-pill').on('click', function() {
        const tag = $(this).data('tag');
        const targetSelector = $(this).data('target') || '#message_template';
        const $ta = $(targetSelector);
        const el = $ta[0];
        const start = el.selectionStart || 0;
        const end = el.selectionEnd || 0;
        const val = $ta.val();
        $ta.val(val.substring(0, start) + tag + val.substring(end));
        el.focus();
        el.setSelectionRange(start + tag.length, start + tag.length);
    });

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
                if (!(res.data && (res.data.connected || res.data.already_logged))) {
                    startPolling();
                }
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
                message_template: $('#message_template').val(),
                lead_message_enabled: $('#lead_message_enabled').is(':checked') ? 1 : 0,
                lead_message_template: $('#lead_message_template').val(),
                meeting_message_enabled: $('#meeting_message_enabled').is(':checked') ? 1 : 0,
                meeting_message_template: $('#meeting_message_template').val(),
                followup_message_enabled: $('#followup_message_enabled').is(':checked') ? 1 : 0,
                followup_message_template: $('#followup_message_template').val()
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
