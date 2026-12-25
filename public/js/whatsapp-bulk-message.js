(function () {
    function initBulkMessagePage() {
        const app = document.getElementById('bulkMessageApp');
        if (!app) return;

        const leadsUrl = app.dataset.leadsUrl || '/api/leads';
        const leadIdsUrl = app.dataset.leadIdsUrl || '';
        const previewUrl = app.dataset.previewUrl;
        const sendUrl = app.dataset.sendUrl;
        const templateUrlBase = app.dataset.templateUrl;
        const refreshTemplatesUrl = app.dataset.refreshTemplatesUrl;
        const mediaLibraryListUrl = app.dataset.mediaLibraryListUrl;
        const fieldOptions = window.bulkMessageFieldOptions || {};
        const preselected = JSON.parse(app.dataset.preselected || '[]');
        let templatesById = JSON.parse(app.dataset.templates || '{}');

        const sampleLead = {
            name: 'Rajesh Kumar',
            email: 'rajesh@example.com',
            phone: '9876543210',
            whatsapp: '919876543210',
            company_name: 'All India Fashion',
            lead_for: 'CRM Software',
            address: 'Mumbai, India',
            source: 'Website',
            assigned_user: 'Simran G',
            lead_id: '101',
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        let currentPage = 1;
        let lastPage = 1;
        let totalMatchingLeads = 0;
        let selectedLeadIds = new Set(preselected.map(Number).filter(Boolean));
        let allMatchingSelected = false;
        let currentTemplate = null;
        let previewTimer = null;
        let selectedHeaderMediaType = null;
        let mediaPickerModal = null;
        let mediaPickerSearchTimer = null;

        const els = {
            leadsTableBody: document.getElementById('leadsTableBody'),
            selectedCount: document.getElementById('selectedCount'),
            totalLeadsCount: document.getElementById('totalLeadsCount'),
            selectionTotalWrap: document.getElementById('selectionTotalWrap'),
            selectAllBanner: document.getElementById('selectAllBanner'),
            selectAllBannerText: document.getElementById('selectAllBannerText'),
            selectAllBannerBtn: document.getElementById('selectAllBannerBtn'),
            selectAllCheckbox: document.getElementById('selectAllCheckbox'),
            sendCount: document.getElementById('sendCount'),
            footerSelectedCount: document.getElementById('footerSelectedCount'),
            footerSelectedCountMobile: document.getElementById('footerSelectedCountMobile'),
            sendBulkBtn: document.getElementById('sendBulkBtn'),
            templateSelect: document.getElementById('templateSelect'),
            templateCountBadge: document.getElementById('templateCountBadge'),
            templateConfig: document.getElementById('templateConfig'),
            headerMediaSection: document.getElementById('headerMediaSection'),
            headerTextSection: document.getElementById('headerTextSection'),
            headerMediaPickBtn: document.getElementById('headerMediaPickBtn'),
            headerMediaClearBtn: document.getElementById('headerMediaClearBtn'),
            headerMediaHint: document.getElementById('headerMediaHint'),
            headerMediaFilePreview: document.getElementById('headerMediaFilePreview'),
            headerMediaUrl: document.getElementById('headerMediaUrl'),
            mediaPickerGrid: document.getElementById('mediaPickerGrid'),
            mediaPickerSearch: document.getElementById('mediaPickerSearch'),
            headerCustomInput: document.getElementById('headerCustomInput'),
            bodyVariablesSection: document.getElementById('bodyVariablesSection'),
            buttonVariablesSection: document.getElementById('buttonVariablesSection'),
            waPreview: document.getElementById('waPreview'),
            leadsPaginationInfo: document.getElementById('leadsPaginationInfo'),
            prevPageBtn: document.getElementById('prevPageBtn'),
            nextPageBtn: document.getElementById('nextPageBtn'),
            leadSearch: document.getElementById('leadSearch'),
            filterStatus: document.getElementById('filterStatus'),
            filterStage: document.getElementById('filterStage'),
        };

        function authHeaders(extra = {}) {
            return typeof window.crmApplyAuthHeaders === 'function'
                ? window.crmApplyAuthHeaders({ 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken, ...extra })
                : { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken, ...extra };
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function showLeadsError(message) {
            if (!els.leadsTableBody) return;
            els.leadsTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${escapeHtml(message)}</td></tr>`;
            if (els.leadsPaginationInfo) els.leadsPaginationInfo.textContent = '-';
            if (els.prevPageBtn) els.prevPageBtn.disabled = true;
            if (els.nextPageBtn) els.nextPageBtn.disabled = true;
        }

        function getFilterParams() {
            return {
                search: els.leadSearch?.value || '',
                status: els.filterStatus?.value || '',
                stage_id: els.filterStage?.value || '',
            };
        }

        function updateSelectionUi() {
            const count = allMatchingSelected ? totalMatchingLeads : selectedLeadIds.size;
            if (els.selectedCount) els.selectedCount.textContent = count;
            if (els.totalLeadsCount) els.totalLeadsCount.textContent = totalMatchingLeads;
            if (els.sendCount) els.sendCount.textContent = count;
            if (els.footerSelectedCount) els.footerSelectedCount.textContent = count;
            if (els.footerSelectedCountMobile) els.footerSelectedCountMobile.textContent = count;
            if (els.sendBulkBtn) els.sendBulkBtn.disabled = !(count > 0 && currentTemplate);

            if (els.selectionTotalWrap) {
                if (allMatchingSelected) {
                    els.selectionTotalWrap.innerHTML = '(all matching leads)';
                } else {
                    els.selectionTotalWrap.innerHTML = `of <span id="totalLeadsCount">${totalMatchingLeads}</span> matching leads`;
                    els.totalLeadsCount = document.getElementById('totalLeadsCount');
                }
            }

            updateSelectAllBanner();
            syncHeaderCheckbox();
        }

        function getPageLeadIds() {
            return Array.from(document.querySelectorAll('.lead-checkbox')).map((checkbox) => Number(checkbox.value));
        }

        function isCurrentPageFullySelected() {
            const pageIds = getPageLeadIds();
            if (!pageIds.length) return false;
            if (allMatchingSelected) return true;
            return pageIds.every((id) => selectedLeadIds.has(id));
        }

        function updateSelectAllBanner() {
            if (!els.selectAllBanner || !els.selectAllBannerText || !els.selectAllBannerBtn) return;

            const pageIds = getPageLeadIds();
            const pageCount = pageIds.length;
            const pageAllSelected = pageCount > 0 && pageIds.every((id) => selectedLeadIds.has(id) || allMatchingSelected);

            if (allMatchingSelected) {
                els.selectAllBanner.classList.add('d-none');
                return;
            }

            if (pageAllSelected && totalMatchingLeads > pageCount) {
                els.selectAllBanner.classList.remove('d-none');
                els.selectAllBannerText.textContent = `All ${pageCount} lead(s) on this page are selected.`;
                els.selectAllBannerBtn.textContent = `Select all ${totalMatchingLeads} matching leads`;
            } else {
                els.selectAllBanner.classList.add('d-none');
            }
        }

        function syncHeaderCheckbox() {
            if (!els.selectAllCheckbox) return;

            const pageIds = getPageLeadIds();
            if (!pageIds.length) {
                els.selectAllCheckbox.checked = false;
                els.selectAllCheckbox.indeterminate = false;
                return;
            }

            if (allMatchingSelected) {
                els.selectAllCheckbox.checked = true;
                els.selectAllCheckbox.indeterminate = false;
                return;
            }

            const selectedOnPage = pageIds.filter((id) => selectedLeadIds.has(id)).length;
            els.selectAllCheckbox.checked = selectedOnPage > 0 && selectedOnPage === pageIds.length;
            els.selectAllCheckbox.indeterminate = selectedOnPage > 0 && selectedOnPage < pageIds.length;
        }

        function selectCurrentPage() {
            allMatchingSelected = false;
            document.querySelectorAll('.lead-checkbox').forEach((checkbox) => {
                checkbox.checked = true;
                selectedLeadIds.add(Number(checkbox.value));
                checkbox.closest('tr')?.classList.add('selected');
            });
            updateSelectionUi();
        }

        function clearSelection() {
            allMatchingSelected = false;
            selectedLeadIds.clear();
            document.querySelectorAll('.lead-checkbox').forEach((checkbox) => {
                checkbox.checked = false;
                checkbox.closest('tr')?.classList.remove('selected');
            });
            updateSelectionUi();
        }

        async function selectAllMatching() {
            if (!leadIdsUrl) {
                if (window.showAlert) window.showAlert('error', 'Select all is not available.');
                return;
            }

            const selectAllBtn = document.getElementById('selectAllBtn');
            const bannerBtn = els.selectAllBannerBtn;
            [selectAllBtn, bannerBtn].filter(Boolean).forEach((btn) => {
                btn.disabled = true;
                btn.dataset.originalHtml = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            });

            try {
                const query = new URLSearchParams(getFilterParams());
                const response = await fetch(`${leadIdsUrl}?${query.toString()}`, {
                    headers: authHeaders({ Accept: 'application/json' }),
                    credentials: 'same-origin',
                });
                const data = await response.json();

                if (!data?.success || !Array.isArray(data.ids)) {
                    if (window.showAlert) window.showAlert('error', data?.message || 'Failed to select all leads.');
                    return;
                }

                selectedLeadIds = new Set(data.ids.map(Number).filter(Boolean));
                allMatchingSelected = true;
                totalMatchingLeads = data.total ?? selectedLeadIds.size;

                document.querySelectorAll('.lead-checkbox').forEach((checkbox) => {
                    checkbox.checked = true;
                    checkbox.closest('tr')?.classList.add('selected');
                });

                if (window.showAlert) {
                    window.showAlert('success', `Selected all ${selectedLeadIds.size} matching lead(s).`);
                }
            } catch (error) {
                console.error('Select all failed', error);
                if (window.showAlert) window.showAlert('error', 'Failed to select all leads.');
            } finally {
                [selectAllBtn, bannerBtn].filter(Boolean).forEach((btn) => {
                    btn.disabled = false;
                    btn.innerHTML = btn.dataset.originalHtml || btn.textContent;
                });
                updateSelectionUi();
            }
        }

        function getSelectedLeadIds() {
            if (allMatchingSelected) {
                return Array.from(selectedLeadIds);
            }
            return Array.from(selectedLeadIds);
        }

        function fieldSelectHtml(name, selected = 'name', customClass = '') {
            let html = `<select class="form-select form-select-sm ${customClass}" data-name="${name}">`;
            Object.entries(fieldOptions).forEach(([key, label]) => {
                html += `<option value="${key}" ${key === selected ? 'selected' : ''}>${escapeHtml(label)}</option>`;
            });
            html += '</select>';
            return html;
        }

        function variableModeHtml(prefix, index, fieldLabel = 'Lead Field', customLabel = 'Manual Text') {
            return `<div class="wa-var-mode btn-group btn-group-sm mb-2" role="group">
                <input type="radio" class="btn-check" name="${prefix}_mode_${index}" id="${prefix}_mode_field_${index}" value="field" checked>
                <label class="btn btn-outline-secondary" for="${prefix}_mode_field_${index}">${fieldLabel}</label>
                <input type="radio" class="btn-check" name="${prefix}_mode_${index}" id="${prefix}_mode_custom_${index}" value="custom">
                <label class="btn btn-outline-secondary" for="${prefix}_mode_custom_${index}">${customLabel}</label>
            </div>`;
        }

        function bindVariableMode(container, prefix, index) {
            const fieldWrap = container.querySelector(`.${prefix}-field-wrap`);
            const customWrap = container.querySelector(`.${prefix}-custom-wrap`);
            const radios = container.querySelectorAll(`input[name="${prefix}_mode_${index}"]`);

            const update = () => {
                const isCustom = container.querySelector(`input[name="${prefix}_mode_${index}"]:checked`)?.value === 'custom';
                fieldWrap?.classList.toggle('d-none', isCustom);
                customWrap?.classList.toggle('d-none', !isCustom);
                if (isCustom) {
                    customWrap?.querySelector('input, textarea')?.focus();
                }
            };

            radios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    update();
                    schedulePreview();
                });
            });

            update();
        }

        function isManualMode(container, prefix, index) {
            return container.querySelector(`input[name="${prefix}_mode_${index}"]:checked`)?.value === 'custom';
        }

        function buildVariableSections(template) {
            if (!els.bodyVariablesSection || !els.buttonVariablesSection) return;

            els.bodyVariablesSection.innerHTML = '';
            els.buttonVariablesSection.innerHTML = '';

            const bodyCount = template.body?.placeholder_count || 0;
            if (bodyCount > 0) {
                let html = '<label class="form-label fw-semibold">Body Variables</label>';
                for (let i = 1; i <= bodyCount; i++) {
                    const defaultField = i === 1 ? 'name' : (i === 2 ? 'company_name' : 'lead_for');
                    html += `<div class="wa-var-row" data-body-index="${i}">
                        <div class="small text-muted mb-1">Variable {{${i}}}</div>
                        ${variableModeHtml('body', i)}
                        <div class="body-field-wrap">
                            ${fieldSelectHtml(`body_fields[${i}]`, defaultField, 'body-field-select')}
                        </div>
                        <div class="body-custom-wrap d-none">
                            <input type="text" class="form-control form-control-sm wa-var-custom-input body-custom-input" data-index="${i}" placeholder="Type your text for {{${i}}}...">
                        </div>
                    </div>`;
                }
                els.bodyVariablesSection.innerHTML = html;
                els.bodyVariablesSection.querySelectorAll('[data-body-index]').forEach((row) => {
                    const index = row.dataset.bodyIndex;
                    bindVariableMode(row, 'body', index);
                    row.querySelector('.body-field-select')?.addEventListener('change', schedulePreview);
                    row.querySelector('.body-custom-input')?.addEventListener('input', schedulePreview);
                });
            }

            const dynamicButtons = (template.buttons || []).filter((b) => b.dynamic);
            if (dynamicButtons.length > 0) {
                let html = '<label class="form-label fw-semibold">Footer Link Variables</label>';
                dynamicButtons.forEach((button) => {
                    html += `<div class="wa-var-row" data-button-index="${button.index}">
                        <div class="small text-muted mb-1">${escapeHtml(button.text)} URL suffix</div>
                        ${variableModeHtml('button', button.index)}
                        <div class="button-field-wrap">
                            ${fieldSelectHtml(`button_fields[${button.index}]`, 'lead_id', 'button-field-select')}
                        </div>
                        <div class="button-custom-wrap d-none">
                            <input type="text" class="form-control form-control-sm wa-var-custom-input button-custom-input" data-index="${button.index}" placeholder="Type URL suffix manually...">
                        </div>
                        <div class="form-text">${escapeHtml(button.url || '')}</div>
                    </div>`;
                });
                els.buttonVariablesSection.innerHTML = html;
                els.buttonVariablesSection.querySelectorAll('[data-button-index]').forEach((row) => {
                    const index = row.dataset.buttonIndex;
                    bindVariableMode(row, 'button', index);
                    row.querySelector('.button-field-select')?.addEventListener('change', schedulePreview);
                    row.querySelector('.button-custom-input')?.addEventListener('input', schedulePreview);
                });
            }
        }

        function collectConfig() {
            const headerRow = document.querySelector('[data-header-var]');
            const headerManual = headerRow ? isManualMode(headerRow, 'header', '1') : false;

            const config = {
                header_media_url: els.headerMediaUrl?.value || '',
                header_field: headerManual
                    ? 'custom'
                    : (document.querySelector('.header-field-select')?.value || 'name'),
                header_custom: headerManual ? (els.headerCustomInput?.value || '') : '',
                body_fields: {},
                body_custom: {},
                button_fields: {},
                button_custom: {},
            };

            document.querySelectorAll('[data-body-index]').forEach((row) => {
                const index = row.dataset.bodyIndex;
                if (!index) return;
                if (isManualMode(row, 'body', index)) {
                    config.body_fields[index] = 'custom';
                    config.body_custom[index] = row.querySelector('.body-custom-input')?.value || '';
                } else {
                    config.body_fields[index] = row.querySelector('.body-field-select')?.value || 'name';
                }
            });

            document.querySelectorAll('[data-button-index]').forEach((row) => {
                const index = row.dataset.buttonIndex;
                if (!index) return;
                if (isManualMode(row, 'button', index)) {
                    config.button_fields[index] = 'custom';
                    config.button_custom[index] = row.querySelector('.button-custom-input')?.value || '';
                } else {
                    config.button_fields[index] = row.querySelector('.button-field-select')?.value || 'lead_id';
                }
            });

            return config;
        }

        function resolveFieldValue(fieldKey, customValue) {
            if (fieldKey === 'custom') {
                return customValue || '';
            }
            if (String(fieldKey).startsWith('custom:')) {
                return String(fieldKey).slice(7);
            }
            return sampleLead[fieldKey] ?? customValue ?? '';
        }

        function renderBodyPreview(text, config) {
            if (!text) return '';
            let rendered = text;
            const matches = text.match(/\{\{(\d+)\}\}/g) || [];
            const indexes = [...new Set(matches.map((m) => Number(m.replace(/\D/g, ''))))].sort((a, b) => a - b);

            indexes.forEach((index) => {
                const fieldKey = config.body_fields?.[index]
                    || (index === 1 ? 'name' : index === 2 ? 'company_name' : 'lead_for');
                const value = resolveFieldValue(fieldKey, config.body_custom?.[index]);
                rendered = rendered.replaceAll(`{{${index}}}`, value || `{{${index}}}`);
            });

            return rendered;
        }

        function buildClientPreview(template, config) {
            const header = template.header || {};
            const bodyText = template.body?.text || '';
            const buttons = (template.buttons || []).map((button) => {
                let url = button.url || '';
                if (button.dynamic && url) {
                    const value = resolveFieldValue(
                        config.button_fields?.[button.index] || 'lead_id',
                        config.button_custom?.[button.index]
                    );
                    url = url.replace(/\{\{\d+\}\}/g, value);
                }
                return { ...button, url };
            });

            return {
                header,
                body: template.body || {},
                preview: {
                    header_media_url: config.header_media_url || header.example || null,
                    header_text: header.has_text_variable
                        ? resolveFieldValue(config.header_field || 'name', config.header_custom)
                        : header.text,
                    body_lines: renderBodyPreview(bodyText, config),
                    footer: template.footer?.text || null,
                    buttons,
                },
            };
        }

        function renderPreview(previewData) {
            if (!els.waPreview) return;

            const preview = previewData.preview || {};
            const header = previewData.header || {};
            let html = '<div class="wa-preview-card">';

            if (header.has_media && preview.header_media_url) {
                if (header.format === 'VIDEO') {
                    html += `<video class="wa-preview-header-media" controls src="${escapeHtml(preview.header_media_url)}"></video>`;
                } else if (header.format === 'DOCUMENT') {
                    html += `<div class="p-3 small text-muted"><i class="bi bi-file-earmark-text me-1"></i>Document: ${escapeHtml(preview.header_media_url.split('/').pop() || 'attached')}</div>`;
                } else {
                    html += `<img class="wa-preview-header-media" src="${escapeHtml(preview.header_media_url)}" alt="Header">`;
                }
            } else if (header.has_media && header.example) {
                html += `<img class="wa-preview-header-media" src="${escapeHtml(header.example)}" alt="Header sample">`;
            }

            if (header.has_text_variable && preview.header_text) {
                html += `<div class="wa-preview-header-text">${escapeHtml(preview.header_text)}</div>`;
            } else if (header.text && !header.has_media) {
                html += `<div class="wa-preview-header-text">${escapeHtml(header.text)}</div>`;
            }

            html += `<div class="wa-preview-body">${escapeHtml(preview.body_lines || previewData.body?.text || 'Message body')}</div>`;

            if (preview.footer) {
                html += `<div class="wa-preview-footer">${escapeHtml(preview.footer)}</div>`;
            }

            if ((preview.buttons || []).length > 0) {
                html += '<div class="wa-preview-buttons">';
                preview.buttons.forEach((button) => {
                    if (button.type === 'URL' && button.url) {
                        html += `<a href="${escapeHtml(button.url)}" target="_blank" rel="noopener" class="wa-preview-button">${escapeHtml(button.text)}</a>`;
                    } else {
                        html += `<span class="wa-preview-button">${escapeHtml(button.text)}</span>`;
                    }
                });
                html += '</div>';
            }

            html += '</div>';
            els.waPreview.innerHTML = html;
        }

        function schedulePreview() {
            clearTimeout(previewTimer);
            previewTimer = setTimeout(() => {
                if (!currentTemplate) return;
                renderPreview(buildClientPreview(currentTemplate, collectConfig()));
            }, 150);
        }

        async function loadPreview() {
            if (!currentTemplate) return;
            renderPreview(buildClientPreview(currentTemplate, collectConfig()));
        }

        function configureHeaderMedia(header) {
            const format = (header?.format || 'IMAGE').toUpperCase();
            const hintMap = {
                IMAGE: 'Pick an image from Media Library (JPG, PNG, WEBP).',
                VIDEO: 'Pick a video from Media Library (MP4, max 16 MB).',
                DOCUMENT: 'Pick a document from Media Library (PDF, DOC, etc.).',
            };

            if (els.headerMediaHint) {
                els.headerMediaHint.textContent = hintMap[format] || 'Pick media from your library for template header.';
            }
        }

        function renderUploadedMediaPreview(url, type) {
            if (!els.headerMediaFilePreview) return;

            if (!url) {
                els.headerMediaFilePreview.classList.add('d-none');
                els.headerMediaFilePreview.innerHTML = '';
                els.headerMediaClearBtn?.classList.add('d-none');
                return;
            }

            let html = '';
            if (type === 'video') {
                html = `<video class="bulk-media-preview" controls src="${escapeHtml(url)}"></video>`;
            } else if (type === 'document') {
                html = `<div class="small text-muted"><i class="bi bi-file-earmark-check me-1"></i>${escapeHtml(url.split('/').pop() || 'Document uploaded')}</div>`;
            } else {
                html = `<img class="bulk-media-preview" src="${escapeHtml(url)}" alt="Uploaded media">`;
            }

            els.headerMediaFilePreview.innerHTML = html;
            els.headerMediaFilePreview.classList.remove('d-none');
            els.headerMediaClearBtn?.classList.remove('d-none');
        }

        function clearHeaderMedia() {
            selectedHeaderMediaType = null;
            if (els.headerMediaUrl) els.headerMediaUrl.value = '';
            renderUploadedMediaPreview('', null);
            schedulePreview();
        }

        function selectHeaderMedia(item) {
            if (!item?.url) return;

            selectedHeaderMediaType = item.type || null;
            if (els.headerMediaUrl) els.headerMediaUrl.value = item.url;
            renderUploadedMediaPreview(item.url, item.type);
            schedulePreview();

            if (mediaPickerModal) {
                mediaPickerModal.hide();
            }
        }

        function renderMediaPickerItems(items) {
            if (!els.mediaPickerGrid) return;

            if (!items.length) {
                els.mediaPickerGrid.innerHTML = '<div class="text-center text-muted py-4 w-100">No media found. Upload files in Media Library first.</div>';
                return;
            }

            els.mediaPickerGrid.innerHTML = items.map((item) => {
                let thumb = '';
                if (item.type === 'image') {
                    thumb = `<img src="${escapeHtml(item.url)}" alt="">`;
                } else if (item.type === 'video') {
                    thumb = `<video src="${escapeHtml(item.url)}" muted preload="metadata"></video>`;
                } else {
                    thumb = '<i class="bi bi-file-earmark-text" style="font-size:2rem;color:#64748b;"></i>';
                }

                return `
                    <div class="wa-media-pick-card" data-media-id="${item.id}">
                        <div class="wa-media-pick-thumb">${thumb}</div>
                        <div class="wa-media-pick-title" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>
                    </div>
                `;
            }).join('');

            els.mediaPickerGrid.querySelectorAll('.wa-media-pick-card').forEach((card) => {
                card.addEventListener('click', () => {
                    const item = items.find((entry) => String(entry.id) === String(card.dataset.mediaId));
                    selectHeaderMedia(item);
                });
            });
        }

        async function loadMediaPickerItems() {
            if (!mediaLibraryListUrl || !els.mediaPickerGrid) return;

            const format = (currentTemplate?.header?.format || '').toUpperCase();
            const search = els.mediaPickerSearch?.value?.trim() || '';
            const params = new URLSearchParams();
            if (format) params.set('format', format);
            if (search) params.set('search', search);

            els.mediaPickerGrid.innerHTML = '<div class="text-center text-muted py-4 w-100"><span class="spinner-border spinner-border-sm me-2"></span>Loading media...</div>';

            try {
                const response = await fetch(`${mediaLibraryListUrl}?${params.toString()}`, {
                    headers: authHeaders({ Accept: 'application/json' }),
                    credentials: 'same-origin',
                });
                const data = await response.json();
                renderMediaPickerItems(data.items || []);
            } catch {
                els.mediaPickerGrid.innerHTML = '<div class="text-center text-danger py-4 w-100">Failed to load media library.</div>';
            }
        }

        function openMediaLibraryPicker() {
            const modalEl = document.getElementById('waMediaLibraryPickerModal');
            if (!modalEl || typeof bootstrap === 'undefined') {
                if (window.showAlert) window.showAlert('warning', 'Media picker is not available.');
                return;
            }

            if (!mediaPickerModal) {
                mediaPickerModal = new bootstrap.Modal(modalEl);
            }

            if (els.mediaPickerSearch) {
                els.mediaPickerSearch.value = '';
            }

            loadMediaPickerItems();
            mediaPickerModal.show();
        }

        function applyTemplate(template) {
            if (!template) return;

            currentTemplate = template;
            els.templateConfig?.classList.remove('d-none');

            const header = currentTemplate.header || {};
            els.headerMediaSection?.classList.toggle('d-none', !header.has_media);
            els.headerTextSection?.classList.toggle('d-none', !header.has_text_variable);

            if (header.has_media) {
                configureHeaderMedia(header);
                clearHeaderMedia();
            }

            const headerRow = document.querySelector('[data-header-var]');
            if (headerRow) {
                bindVariableMode(headerRow, 'header', '1');
                headerRow.querySelector('.header-field-select')?.addEventListener('change', schedulePreview);
                els.headerCustomInput?.addEventListener('input', schedulePreview);
            }

            buildVariableSections(currentTemplate);
            updateSelectionUi();
            loadPreview();
        }

        async function loadTemplate(templateId) {
            if (!templateId) {
                currentTemplate = null;
                els.templateConfig?.classList.add('d-none');
                if (els.waPreview) {
                    els.waPreview.innerHTML = '<div class="text-center text-muted py-5">Select a template to preview</div>';
                }
                updateSelectionUi();
                return;
            }

            if (templatesById[templateId]) {
                applyTemplate(templatesById[templateId]);
                return;
            }

            try {
                const response = await fetch(`${templateUrlBase}/${templateId}`, {
                    headers: authHeaders({ Accept: 'application/json' }),
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (!data.success) {
                    if (window.showAlert) window.showAlert('error', data.message || 'Failed to load template');
                    return;
                }

                templatesById[templateId] = data.template;
                applyTemplate(data.template);
            } catch (error) {
                console.error('Template load failed', error);
                if (window.showAlert) window.showAlert('error', 'Failed to load template details.');
            }
        }

        function renderLeads(leads) {
            if (!els.leadsTableBody) return;

            if (!leads.length) {
                els.leadsTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No leads with WhatsApp or phone numbers found.</td></tr>';
                return;
            }

            els.leadsTableBody.innerHTML = leads.map((lead) => {
                const isSelected = allMatchingSelected || selectedLeadIds.has(lead.id);
                const checked = isSelected ? 'checked' : '';
                const selectedClass = isSelected ? 'selected' : '';
                const phone = lead.whatsapp || lead.phone || '-';
                return `<tr class="${selectedClass}" data-lead-id="${lead.id}">
                    <td><input type="checkbox" class="lead-checkbox" value="${lead.id}" ${checked}></td>
                    <td>
                        <div class="fw-semibold">${escapeHtml(lead.name)}</div>
                        <div class="small text-muted">${escapeHtml(lead.email || '')}</div>
                    </td>
                    <td>${escapeHtml(phone)}</td>
                    <td><span class="badge bg-secondary">${escapeHtml((lead.status || '').replace(/_/g, ' '))}</span></td>
                    <td>${escapeHtml(lead.company_name || '-')}</td>
                </tr>`;
            }).join('');

            els.leadsTableBody.querySelectorAll('.lead-checkbox').forEach((checkbox) => {
                checkbox.addEventListener('change', (event) => {
                    const id = Number(event.target.value);
                    allMatchingSelected = false;
                    if (event.target.checked) selectedLeadIds.add(id);
                    else selectedLeadIds.delete(id);
                    event.target.closest('tr')?.classList.toggle('selected', event.target.checked);
                    updateSelectionUi();
                });
            });

            els.leadsTableBody.querySelectorAll('tr[data-lead-id]').forEach((row) => {
                row.addEventListener('click', (event) => {
                    if (event.target.matches('input, a, button')) return;
                    const checkbox = row.querySelector('.lead-checkbox');
                    checkbox.checked = !checkbox.checked;
                    checkbox.dispatchEvent(new Event('change'));
                });
            });
        }

        function applyLeadPage(paginator, leads) {
            currentPage = paginator.current_page || 1;
            lastPage = paginator.last_page || 1;
            totalMatchingLeads = paginator.total || leads.length || 0;
            renderLeads(leads);

            const selectAllBtn = document.getElementById('selectAllBtn');
            if (selectAllBtn) {
                selectAllBtn.textContent = totalMatchingLeads > 0
                    ? `Select All (${totalMatchingLeads})`
                    : 'Select All';
            }

            if (els.leadsPaginationInfo) {
                els.leadsPaginationInfo.textContent = `Page ${currentPage} of ${lastPage} (${totalMatchingLeads} matching leads)`;
            }
            if (els.prevPageBtn) els.prevPageBtn.disabled = currentPage <= 1;
            if (els.nextPageBtn) els.nextPageBtn.disabled = currentPage >= lastPage;
            updateSelectionUi();
        }

        function fetchLeadsWithJquery(url, params, onSuccess, onError) {
            window.jQuery.ajax({
                url,
                type: 'GET',
                dataType: 'json',
                data: params,
                headers: authHeaders({ Accept: 'application/json' }),
                success: onSuccess,
                error: onError,
            });
        }

        function fetchLeads(page = 1) {
            const bulkParams = {
                page,
                per_page: 10,
                ...getFilterParams(),
            };

            const handleSuccess = function (data) {
                if (!data?.success || !data.data) {
                    showLeadsError(data?.message || 'Failed to load leads.');
                    return;
                }

                const paginator = data.data;
                const leads = (paginator.data || []).filter((lead) => {
                    const whatsapp = String(lead.whatsapp || '').trim();
                    const phone = String(lead.phone || '').trim();
                    return whatsapp !== '' || phone !== '';
                });

                if (typeof data.total_matching === 'number') {
                    paginator.total = data.total_matching;
                }

                applyLeadPage(paginator, leads);
            };

            const handleError = function (xhr) {
                const message = xhr?.responseJSON?.message || 'Failed to load leads. Please refresh the page.';
                showLeadsError(message);
            };

            if (window.jQuery) {
                fetchLeadsWithJquery(leadsUrl, bulkParams, handleSuccess, function () {
                    const apiParams = {
                        page,
                        per_page: 10,
                        search: bulkParams.search,
                        status_id: bulkParams.status,
                    };

                    fetchLeadsWithJquery('/api/leads', apiParams, handleSuccess, handleError);
                });
                return;
            }

            const query = new URLSearchParams(bulkParams);
            fetch(`${leadsUrl}?${query.toString()}`, {
                headers: authHeaders({ Accept: 'application/json' }),
                credentials: 'same-origin',
            })
                .then((response) => response.json())
                .then(handleSuccess)
                .catch(() => showLeadsError('Failed to load leads. Please refresh the page.'));
        }

        async function refreshTemplates() {
            const buttons = [document.getElementById('refreshTemplatesBtnInline')].filter(Boolean);
            buttons.forEach((btn) => {
                btn.disabled = true;
                btn.dataset.originalHtml = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            });

            try {
                const response = await fetch(refreshTemplatesUrl, {
                    method: 'POST',
                    headers: authHeaders({ Accept: 'application/json' }),
                    credentials: 'same-origin',
                });
                const data = await response.json();

                if (window.showAlert) {
                    window.showAlert(data.success ? 'success' : 'warning', data.message || 'Template refresh completed');
                }

                if (data.success && Array.isArray(data.templates) && els.templateSelect) {
                    const currentValue = els.templateSelect.value;
                    templatesById = {};
                    els.templateSelect.innerHTML = '<option value="">Choose a template...</option>';
                    data.templates.forEach((template) => {
                        if (template.structure) {
                            templatesById[template.id] = template.structure;
                        }
                        const option = document.createElement('option');
                        option.value = template.id;
                        option.textContent = template.label;
                        els.templateSelect.appendChild(option);
                    });
                    if (els.templateCountBadge) {
                        const count = data.templates.length;
                        els.templateCountBadge.textContent = `${count} approved`;
                    }
                    if (currentValue) {
                        els.templateSelect.value = currentValue;
                        loadTemplate(currentValue);
                    }
                    if (!data.templates.length) {
                        const option = document.createElement('option');
                        option.value = '';
                        option.disabled = true;
                        option.textContent = 'No approved templates found';
                        els.templateSelect.appendChild(option);
                    }
                }
            } catch (error) {
                if (window.showAlert) window.showAlert('error', 'Failed to refresh templates.');
            } finally {
                buttons.forEach((btn) => {
                    btn.disabled = false;
                    btn.innerHTML = btn.dataset.originalHtml || '<i class="bi bi-arrow-clockwise"></i>';
                });
            }
        }

        async function sendBulk() {
            const selectedCount = allMatchingSelected ? totalMatchingLeads : selectedLeadIds.size;
            if (!currentTemplate || selectedCount === 0) return;

            const confirmed = window.Swal
                ? await Swal.fire({
                    title: 'Send bulk WhatsApp?',
                    text: `This will send "${currentTemplate.name}" to ${selectedCount} lead(s).`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Send now',
                }).then((r) => r.isConfirmed)
                : confirm(`Send to ${selectedCount} leads?`);

            if (!confirmed) return;

            els.sendBulkBtn.disabled = true;
            els.sendBulkBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';

            let leadIds = getSelectedLeadIds();
            if (allMatchingSelected && leadIds.length === 0 && leadIdsUrl) {
                try {
                    const query = new URLSearchParams(getFilterParams());
                    const idsResponse = await fetch(`${leadIdsUrl}?${query.toString()}`, {
                        headers: authHeaders({ Accept: 'application/json' }),
                        credentials: 'same-origin',
                    });
                    const idsData = await idsResponse.json();
                    if (idsData?.success && Array.isArray(idsData.ids)) {
                        leadIds = idsData.ids.map(Number).filter(Boolean);
                    }
                } catch (error) {
                    if (window.showAlert) window.showAlert('error', 'Failed to resolve selected leads.');
                    els.sendBulkBtn.innerHTML = '<i class="bi bi-send-fill me-1"></i>Send to <span id="sendCount">' + selectedCount + '</span> Lead(s)';
                    els.sendCount = document.getElementById('sendCount');
                    updateSelectionUi();
                    return;
                }
            }

            try {
                const response = await fetch(sendUrl, {
                    method: 'POST',
                    headers: authHeaders({ 'Content-Type': 'application/json', Accept: 'application/json' }),
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        template_id: currentTemplate.id,
                        lead_ids: leadIds,
                        config: collectConfig(),
                        filters: getFilterParams(),
                    }),
                });

                let data = {};
                try {
                    data = await response.json();
                } catch {
                    throw new Error('Server returned an invalid response. Please check migrations and try again.');
                }

                if (!response.ok && !data.message) {
                    throw new Error('Bulk send failed. Please try again.');
                }

                if (data.success && data.campaign_url && window.Swal) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Bulk message sent',
                        text: data.message || 'Campaign created successfully.',
                        showCancelButton: true,
                        confirmButtonText: 'View Campaign',
                        cancelButtonText: 'Close',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = data.campaign_url;
                        }
                    });
                } else if (window.showAlert) {
                    window.showAlert(data.success ? 'success' : 'error', data.message || 'Request completed');
                } else {
                    alert(data.message || 'Request completed');
                }

                if (data.success) {
                    clearSelection();
                    fetchLeads(currentPage);
                }
            } catch (error) {
                if (window.showAlert) window.showAlert('error', error.message || 'Failed to send bulk messages.');
            } finally {
                const finalCount = allMatchingSelected ? totalMatchingLeads : selectedLeadIds.size;
                els.sendBulkBtn.innerHTML = '<i class="bi bi-send-fill me-1"></i>Send to <span id="sendCount">' + finalCount + '</span> Lead(s)';
                els.sendCount = document.getElementById('sendCount');
                updateSelectionUi();
            }
        }

        document.getElementById('refreshTemplatesBtnInline')?.addEventListener('click', refreshTemplates);
        document.getElementById('applyFiltersBtn')?.addEventListener('click', () => {
            clearSelection();
            fetchLeads(1);
        });
        els.leadSearch?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                clearSelection();
                fetchLeads(1);
            }
        });
        els.prevPageBtn?.addEventListener('click', () => fetchLeads(currentPage - 1));
        els.nextPageBtn?.addEventListener('click', () => fetchLeads(currentPage + 1));
        els.templateSelect?.addEventListener('change', (event) => loadTemplate(event.target.value));
        els.sendBulkBtn?.addEventListener('click', sendBulk);
        els.headerMediaUrl?.addEventListener('input', schedulePreview);
        els.headerMediaPickBtn?.addEventListener('click', openMediaLibraryPicker);
        els.headerMediaClearBtn?.addEventListener('click', clearHeaderMedia);
        els.mediaPickerSearch?.addEventListener('input', () => {
            clearTimeout(mediaPickerSearchTimer);
            mediaPickerSearchTimer = setTimeout(loadMediaPickerItems, 250);
        });

        document.getElementById('selectAllBtn')?.addEventListener('click', selectAllMatching);
        els.selectAllBannerBtn?.addEventListener('click', selectAllMatching);

        document.getElementById('selectPageBtn')?.addEventListener('click', selectCurrentPage);

        document.getElementById('clearSelectionBtn')?.addEventListener('click', clearSelection);

        els.selectAllCheckbox?.addEventListener('change', (event) => {
            if (event.target.checked) {
                selectCurrentPage();
            } else {
                clearSelection();
            }
        });

        fetchLeads(1);
        updateSelectionUi();

        if (els.templateSelect?.value) {
            loadTemplate(els.templateSelect.value);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBulkMessagePage);
    } else {
        initBulkMessagePage();
    }
})();
