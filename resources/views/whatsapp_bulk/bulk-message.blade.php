@extends('layout.app')

@section('title', 'Bulk Message')

@section('content')
<style>
    .wa-bulk-page {
        padding: 16px 20px 24px;
        background-color: #f8fafc;
        min-height: calc(100vh - 80px);
    }
    .wa-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    .wa-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid #eef2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .wa-card-body {
        padding: 16px 18px;
    }
    .wa-card-footer {
        padding: 12px 18px;
        border-top: 1px solid #eef2f7;
        background: #fff;
        border-radius: 0 0 10px 10px;
    }
    .wa-section-title {
        font-size: 15.5px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    .wa-section-sub {
        font-size: 12.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .wa-preview-box {
        background: #efeae2;
        border-radius: 12px;
        padding: 16px;
        min-height: 180px;
    }
    .wa-preview-bubble {
        background: #ffffff;
        border-radius: 10px;
        padding: 12px 14px;
        max-width: 100%;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }
    .wa-sticky-bar {
        position: sticky;
        bottom: 0;
        z-index: 20;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 18px;
        margin-top: 16px;
        box-shadow: 0 -4px 12px rgba(15, 23, 42, 0.05);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .wa-table th {
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .wa-table td {
        vertical-align: middle;
        font-size: 13px;
    }
</style>

<div class="wa-bulk-page">
    <div class="row g-3">
        {{-- Left Column: Select Leads --}}
        <div class="col-lg-7">
            <div class="wa-card h-100 d-flex flex-column">
                <div class="wa-card-header">
                    <div>
                        <h5 class="wa-section-title">Select Leads</h5>
                        <div class="wa-section-sub" id="selectedCountBadge">0 selected</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('whatsapp.bulk_campaigns') }}" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-briefcase me-1"></i> Campaigns
                        </a>
                        <a href="{{ route('whatsapp.chat_inbox') }}" class="btn btn-sm btn-outline-success">
                            <i class="ti ti-brand-whatsapp me-1"></i> Inbox
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllMatchingBtn">
                            Select All (<span id="totalMatchingCount">0</span>)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="selectPageBtn">
                            Select Page
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="clearSelectionBtn">
                            Clear
                        </button>
                    </div>
                </div>

                <div class="wa-card-body flex-grow-1">
                    <div class="row g-2 mb-3">
                        <div class="col-md-2">
                            <select class="form-select form-select-sm fw-semibold" id="recipientTypeFilter">
                                <option value="lead" selected>Lead</option>
                                <option value="customer">Customer</option>
                                <option value="staff">Staff</option>
                                <option value="all">All</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control form-control-sm" id="leadSearchInput" placeholder="Search...">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" id="leadStatusFilter">
                                <option value="">All Statuses</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}">{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select form-select-sm" id="leadStaffFilter">
                                <option value="">All Staff</option>
                                @foreach($staff as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-sm btn-warning w-100 fw-semibold" id="applyLeadFiltersBtn">
                                Filter
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
                        <table class="table table-hover wa-table mb-0">
                            <thead>
                                <tr>
                                    <th width="36">
                                        <input type="checkbox" class="form-check-input" id="masterPageCheckbox">
                                    </th>
                                    <th>Lead</th>
                                    <th>WhatsApp</th>
                                    <th>Status</th>
                                    <th>Company</th>
                                </tr>
                            </thead>
                            <tbody id="leadsTableBody">
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Loading leads...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="wa-card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted" id="leadsPaginationInfo">Showing 0 leads</div>
                    <div class="d-flex gap-1" id="leadsPaginationControls"></div>
                </div>
            </div>
        </div>

        {{-- Right Column: Template, Variables & Live Preview --}}
        <div class="col-lg-5">
            <div class="wa-card mb-3">
                <div class="wa-card-header">
                    <h5 class="wa-section-title">Message Template</h5>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-dark border" id="templateCountBadge">{{ $templates->count() }} approved</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="refreshTemplatesBtn" title="Refresh templates">
                            <i class="ti ti-refresh"></i>
                        </button>
                    </div>
                </div>
                <div class="wa-card-body">
                    <label class="form-label small fw-semibold">Approved Template</label>
                    <select class="form-select form-select-sm" id="templateSelect">
                        <option value="">Choose a template...</option>
                        @foreach($templates as $template)
                            <option value="{{ $template->id }}">
                                {{ $template->name }} ({{ $template->category ?: 'general' }}, {{ $template->language ?: 'en' }})
                            </option>
                        @endforeach
                    </select>

                    <div id="templateVariablesContainer" class="mt-3" style="display: none;"></div>
                </div>
            </div>

            <div class="wa-card">
                <div class="wa-card-header">
                    <h5 class="wa-section-title">Live Preview</h5>
                </div>
                <div class="wa-card-body">
                    <div class="wa-preview-box" id="livePreviewBox">
                        <div class="text-center text-muted py-5 small">Select a template to preview</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Sticky Send Bar --}}
    <div class="wa-sticky-bar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <input type="text" class="form-control form-control-sm" id="campaignNameInput" placeholder="Campaign name (optional)" style="width: 240px;">
            <span class="small text-muted" id="sendSummaryText">Select leads and a template to send</span>
        </div>
        <button type="button" class="btn btn-success px-4 fw-semibold" id="sendBulkBtn" disabled>
            <i class="ti ti-send me-1"></i> Send Bulk Message
        </button>
    </div>
</div>

{{-- Media Library Picker Modal --}}
<div class="modal fade" id="mediaLibraryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Select Media from Library</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="mediaLibraryGrid" class="row g-3">
                    <div class="col-12 text-center text-muted py-4">Loading media...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = '{{ csrf_token() }}';
    const templatesPayload = @json($templatesPayload);
    const fieldOptions = @json($fieldOptions);
    const preselectedIds = @json($preselectedIds);

    const routes = {
        leads: '{{ route("whatsapp.bulk_message.leads") }}',
        leadIds: '{{ route("whatsapp.bulk_message.lead_ids") }}',
        refreshTemplates: '{{ route("whatsapp.bulk_message.refresh_templates") }}',
        preview: '{{ route("whatsapp.bulk_message.preview") }}',
        send: '{{ route("whatsapp.bulk_message.send") }}',
        mediaList: '{{ $mediaLibraryListUrl }}'
    };

    const state = {
        page: 1,
        leads: [],
        selectedIds: new Set(preselectedIds.map(id => 'lead:' + id)),
        totalMatching: 0,
        selectedTemplateId: null,
        config: {
            header_media_url: '',
            header_field: 'name',
            header_custom: '',
            body_fields: {},
            body_custom: {},
            button_fields: {},
            button_custom: {}
        }
    };

    const els = {
        leadsBody: document.getElementById('leadsTableBody'),
        recipientType: document.getElementById('recipientTypeFilter'),
        search: document.getElementById('leadSearchInput'),
        status: document.getElementById('leadStatusFilter'),
        staff: document.getElementById('leadStaffFilter'),
        filterBtn: document.getElementById('applyLeadFiltersBtn'),
        masterCheck: document.getElementById('masterPageCheckbox'),
        selectAllBtn: document.getElementById('selectAllMatchingBtn'),
        selectPageBtn: document.getElementById('selectPageBtn'),
        clearBtn: document.getElementById('clearSelectionBtn'),
        selectedBadge: document.getElementById('selectedCountBadge'),
        totalMatching: document.getElementById('totalMatchingCount'),
        paginationInfo: document.getElementById('leadsPaginationInfo'),
        paginationControls: document.getElementById('leadsPaginationControls'),
        templateSelect: document.getElementById('templateSelect'),
        refreshTemplatesBtn: document.getElementById('refreshTemplatesBtn'),
        templateCountBadge: document.getElementById('templateCountBadge'),
        variablesContainer: document.getElementById('templateVariablesContainer'),
        previewBox: document.getElementById('livePreviewBox'),
        campaignName: document.getElementById('campaignNameInput'),
        sendSummary: document.getElementById('sendSummaryText'),
        sendBtn: document.getElementById('sendBulkBtn'),
        mediaGrid: document.getElementById('mediaLibraryGrid')
    };

    function getFilters() {
        return {
            recipient_type: els.recipientType.value,
            search: els.search.value.trim(),
            status: els.status.value,
            assigned_user_id: els.staff.value
        };
    }

    function updateSelectionUI() {
        const count = state.selectedIds.size;
        els.selectedBadge.textContent = `${count} selected of ${state.totalMatching} matching`;
        const allPageSelected = state.leads.length > 0 && state.leads.every(l => state.selectedIds.has(String(l.key)));
        els.masterCheck.checked = allPageSelected;
        updateSendButtonState();
    }

    function updateSendButtonState() {
        const ready = state.selectedIds.size > 0 && !!state.selectedTemplateId;
        els.sendBtn.disabled = !ready;
        if (ready) {
            els.sendSummary.textContent = `Ready to send to ${state.selectedIds.size} lead(s)`;
        } else if (!state.selectedTemplateId) {
            els.sendSummary.textContent = 'Select a template to continue';
        } else {
            els.sendSummary.textContent = 'Select at least one lead';
        }
    }

    async function loadLeads(page = 1) {
        state.page = page;
        const params = new URLSearchParams({
            page: page,
            per_page: 10,
            ...getFilters()
        });

        els.leadsBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Loading leads...</td></tr>';

        try {
            const res = await fetch(`${routes.leads}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Failed to load leads');

            const paginated = json.data;
            state.leads = paginated.data || [];
            state.totalMatching = json.total_matching || 0;
            els.totalMatching.textContent = state.totalMatching;

            renderLeadsTable(state.leads);
            renderPagination(paginated);
            updateSelectionUI();
        } catch (err) {
            els.leadsBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${err.message}</td></tr>`;
        }
    }

    function renderLeadsTable(leads) {
        if (!leads.length) {
            els.leadsBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No matching leads found</td></tr>';
            return;
        }

        els.leadsBody.innerHTML = leads.map(lead => {
            const key = String(lead.key);
            const checked = state.selectedIds.has(key) ? 'checked' : '';
            const phone = lead.whatsapp || lead.phone || '-';
            const status = lead.status || '-';
            const company = lead.company_name || '-';

            return `
                <tr>
                    <td>
                        <input type="checkbox" class="form-check-input lead-row-check" data-id="${escapeHtml(key)}" ${checked}>
                    </td>
                    <td class="fw-semibold text-dark">${escapeHtml(lead.name || 'Unnamed')}</td>
                    <td>${escapeHtml(phone)}</td>
                    <td><span class="badge bg-secondary-subtle text-dark">${escapeHtml(status)}</span></td>
                    <td>${escapeHtml(company)}</td>
                </tr>
            `;
        }).join('');

        els.leadsBody.querySelectorAll('.lead-row-check').forEach(cb => {
            cb.addEventListener('change', function () {
                const key = String(this.dataset.id);
                if (this.checked) state.selectedIds.add(key);
                else state.selectedIds.delete(key);
                updateSelectionUI();
            });
        });
    }

    function renderPagination(paginated) {
        const from = paginated.from || 0;
        const to = paginated.to || 0;
        const total = paginated.total || 0;
        els.paginationInfo.textContent = `Showing ${from}-${to} of ${total} leads`;

        const current = paginated.current_page || 1;
        const last = paginated.last_page || 1;
        let html = '';

        html += `<button class="btn btn-sm btn-outline-secondary" ${current <= 1 ? 'disabled' : ''} data-page="${current - 1}">Prev</button>`;
        html += `<span class="btn btn-sm btn-light disabled">${current} / ${last}</span>`;
        html += `<button class="btn btn-sm btn-outline-secondary" ${current >= last ? 'disabled' : ''} data-page="${current + 1}">Next</button>`;

        els.paginationControls.innerHTML = html;
        els.paginationControls.querySelectorAll('button[data-page]').forEach(btn => {
            btn.addEventListener('click', () => loadLeads(Number(btn.dataset.page)));
        });
    }

    function buildFieldSelect(nameAttr, selectedVal) {
        let opts = Object.entries(fieldOptions).map(([k, label]) =>
            `<option value="${k}" ${selectedVal === k ? 'selected' : ''}>${escapeHtml(label)}</option>`
        ).join('');
        opts += `<option value="__custom__" ${selectedVal === '__custom__' ? 'selected' : ''}>Custom Static Value</option>`;
        return `<select class="form-select form-select-sm var-field-select" ${nameAttr}>${opts}</select>`;
    }

    function renderTemplateVariables(structure) {
        if (!structure) {
            els.variablesContainer.style.display = 'none';
            els.variablesContainer.innerHTML = '';
            return;
        }

        let html = '';

        if (structure.header && structure.header.has_media) {
            html += `
                <div class="mb-3 p-2 bg-light rounded border">
                    <label class="form-label small fw-semibold mb-1">Header Media (${structure.header.format}) URL</label>
                    <div class="input-group input-group-sm">
                        <input type="url" class="form-control" id="headerMediaUrlInput" placeholder="https://..." value="${escapeHtml(state.config.header_media_url)}">
                        <button type="button" class="btn btn-outline-primary" id="openMediaLibraryBtn">Library</button>
                    </div>
                </div>
            `;
        } else if (structure.header && structure.header.has_text_variable) {
            html += `
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Header Variable @{{1}}</label>
                    <div class="d-flex gap-2">
                        ${buildFieldSelect('data-target="header"', state.config.header_field || 'name')}
                        <input type="text" class="form-control form-control-sm var-custom-input" data-target="header" placeholder="Custom value" value="${escapeHtml(state.config.header_custom)}" style="display: ${state.config.header_field === '__custom__' ? 'block' : 'none'};">
                    </div>
                </div>
            `;
        }

        const bodyCount = structure.body ? Number(structure.body.placeholder_count || 0) : 0;
        for (let i = 1; i <= bodyCount; i++) {
            const currentField = state.config.body_fields[i] || 'name';
            const currentCustom = state.config.body_custom[i] || '';
            html += `
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Body Variable @{{${i}}}</label>
                    <div class="d-flex gap-2">
                        ${buildFieldSelect(`data-target="body" data-index="${i}"`, currentField)}
                        <input type="text" class="form-control form-control-sm var-custom-input" data-target="body" data-index="${i}" placeholder="Custom value" value="${escapeHtml(currentCustom)}" style="display: ${currentField === '__custom__' ? 'block' : 'none'};">
                    </div>
                </div>
            `;
        }

        if (!html) {
            els.variablesContainer.style.display = 'none';
            els.variablesContainer.innerHTML = '';
        } else {
            els.variablesContainer.style.display = 'block';
            els.variablesContainer.innerHTML = html;
            bindVariableInputs();
        }
    }

    function bindVariableInputs() {
        const mediaInput = document.getElementById('headerMediaUrlInput');
        if (mediaInput) {
            mediaInput.addEventListener('input', () => {
                state.config.header_media_url = mediaInput.value.trim();
                updatePreview();
            });
        }

        const openMediaBtn = document.getElementById('openMediaLibraryBtn');
        if (openMediaBtn) {
            openMediaBtn.addEventListener('click', openMediaLibrary);
        }

        els.variablesContainer.querySelectorAll('.var-field-select').forEach(sel => {
            sel.addEventListener('change', function () {
                const target = this.dataset.target;
                const idx = this.dataset.index;
                const customInput = els.variablesContainer.querySelector(`.var-custom-input[data-target="${target}"]${idx ? `[data-index="${idx}"]` : ''}`);
                if (customInput) {
                    customInput.style.display = this.value === '__custom__' ? 'block' : 'none';
                }
                if (target === 'header') state.config.header_field = this.value;
                else if (target === 'body') state.config.body_fields[idx] = this.value;
                updatePreview();
            });
        });

        els.variablesContainer.querySelectorAll('.var-custom-input').forEach(inp => {
            inp.addEventListener('input', function () {
                const target = this.dataset.target;
                const idx = this.dataset.index;
                if (target === 'header') state.config.header_custom = this.value;
                else if (target === 'body') state.config.body_custom[idx] = this.value;
                updatePreview();
            });
        });
    }

    async function updatePreview() {
        if (!state.selectedTemplateId) {
            els.previewBox.innerHTML = '<div class="text-center text-muted py-5 small">Select a template to preview</div>';
            return;
        }

        const firstLeadId = state.leads.length ? state.leads[0].key : null;

        try {
            const res = await fetch(routes.preview, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    template_id: state.selectedTemplateId,
                    lead_id: firstLeadId,
                    config: state.config
                })
            });
            const json = await res.json();
            if (!json.success) throw new Error('Preview failed');

            const p = json.preview;
            let headerHtml = '';
            if (p.header && p.header.media_url && ['IMAGE', 'VIDEO', 'DOCUMENT'].includes(p.header.format)) {
                headerHtml = p.header.format === 'IMAGE'
                    ? `<img src="${escapeHtml(p.header.media_url)}" class="img-fluid rounded mb-2" style="max-height:180px;">`
                    : `<div class="small text-primary mb-2">[${p.header.format}: ${escapeHtml(p.header.media_url)}]</div>`;
            } else if (p.header && p.header.text) {
                headerHtml = `<div class="fw-bold mb-1">${escapeHtml(p.header.text)}</div>`;
            }

            const bodyHtml = `<div style="white-space: pre-wrap; font-size: 13.5px;">${escapeHtml(p.body || '')}</div>`;
            const footerHtml = p.footer ? `<div class="text-muted small mt-2">${escapeHtml(p.footer)}</div>` : '';

            els.previewBox.innerHTML = `<div class="wa-preview-bubble">${headerHtml}${bodyHtml}${footerHtml}</div>`;
        } catch (e) {
            els.previewBox.innerHTML = '<div class="text-center text-danger py-4 small">Could not render preview</div>';
        }
    }

    async function openMediaLibrary() {
        const modal = new bootstrap.Modal(document.getElementById('mediaLibraryModal'));
        modal.show();
        els.mediaGrid.innerHTML = '<div class="col-12 text-center text-muted py-4">Loading media...</div>';

        try {
            const res = await fetch(routes.mediaList, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const items = json.data || json.media || [];
            if (!items.length) {
                els.mediaGrid.innerHTML = '<div class="col-12 text-center text-muted py-4">No media found in library.</div>';
                return;
            }

            els.mediaGrid.innerHTML = items.map(item => {
                const url = item.url || item.file_url || '';
                const name = item.name || item.title || 'Media';
                return `
                    <div class="col-md-4">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-between">
                            <div class="small fw-semibold text-truncate mb-2">${escapeHtml(name)}</div>
                            <button type="button" class="btn btn-sm btn-primary select-media-item" data-url="${escapeHtml(url)}">Use</button>
                        </div>
                    </div>
                `;
            }).join('');

            els.mediaGrid.querySelectorAll('.select-media-item').forEach(btn => {
                btn.addEventListener('click', function () {
                    state.config.header_media_url = this.dataset.url;
                    const inp = document.getElementById('headerMediaUrlInput');
                    if (inp) inp.value = this.dataset.url;
                    updatePreview();
                    modal.hide();
                });
            });
        } catch (e) {
            els.mediaGrid.innerHTML = '<div class="col-12 text-center text-danger py-4">Failed to load media library.</div>';
        }
    }

    els.templateSelect.addEventListener('change', function () {
        state.selectedTemplateId = this.value ? Number(this.value) : null;
        const structure = state.selectedTemplateId ? templatesPayload[state.selectedTemplateId] : null;
        state.config = {
            header_media_url: structure?.header?.example || '',
            header_field: 'name',
            header_custom: '',
            body_fields: {},
            body_custom: {},
            button_fields: {},
            button_custom: {}
        };
        renderTemplateVariables(structure);
        updatePreview();
        updateSendButtonState();
    });

    els.refreshTemplatesBtn.addEventListener('click', async function () {
        this.disabled = true;
        try {
            const res = await fetch(routes.refreshTemplates, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
            const json = await res.json();
            if (json.success && Array.isArray(json.templates)) {
                els.templateSelect.innerHTML = '<option value="">Choose a template...</option>';
                json.templates.forEach(t => {
                    templatesPayload[t.id] = t.structure;
                    const opt = document.createElement('option');
                    opt.value = t.id;
                    opt.textContent = t.label;
                    els.templateSelect.appendChild(opt);
                });
                els.templateCountBadge.textContent = `${json.templates.length} approved`;
            }
        } finally {
            this.disabled = false;
        }
    });

    els.recipientType.addEventListener('change', () => loadLeads(1));
    els.filterBtn.addEventListener('click', () => loadLeads(1));
    els.search.addEventListener('keydown', e => { if (e.key === 'Enter') loadLeads(1); });

    els.masterCheck.addEventListener('change', function () {
        state.leads.forEach(l => {
            const key = String(l.key);
            if (this.checked) state.selectedIds.add(key);
            else state.selectedIds.delete(key);
        });
        renderLeadsTable(state.leads);
        updateSelectionUI();
    });

    els.selectPageBtn.addEventListener('click', () => {
        state.leads.forEach(l => state.selectedIds.add(String(l.key)));
        renderLeadsTable(state.leads);
        updateSelectionUI();
    });

    els.clearBtn.addEventListener('click', () => {
        state.selectedIds.clear();
        renderLeadsTable(state.leads);
        updateSelectionUI();
    });

    els.selectAllBtn.addEventListener('click', async () => {
        const params = new URLSearchParams(getFilters());
        const res = await fetch(`${routes.leadIds}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (json.success && Array.isArray(json.ids)) {
            json.ids.forEach(key => state.selectedIds.add(String(key)));
            renderLeadsTable(state.leads);
            updateSelectionUI();
        }
    });

    els.sendBtn.addEventListener('click', async function () {
        if (!state.selectedTemplateId || state.selectedIds.size === 0) return;

        this.disabled = true;
        const originalText = this.innerHTML;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending...';

        try {
            const res = await fetch(routes.send, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    template_id: state.selectedTemplateId,
                    lead_ids: Array.from(state.selectedIds),
                    config: state.config,
                    campaign_name: els.campaignName.value.trim() || null,
                    filters: getFilters()
                })
            });
            const json = await res.json();
            alert(json.message || (json.success ? 'Messages sent!' : 'Failed to send messages.'));
        } catch (err) {
            alert('Error sending bulk messages: ' + err.message);
        } finally {
            this.innerHTML = originalText;
            updateSendButtonState();
        }
    });

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    loadLeads(1);
});
</script>
@endsection
