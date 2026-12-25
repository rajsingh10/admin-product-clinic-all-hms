(function () {
    'use strict';

    function initMediaLibraryPage() {
        const app = document.getElementById('waMediaLibraryApp');
        if (!app) return;

        const uploadUrl = app.dataset.uploadUrl;
        const deleteUrlBase = app.dataset.deleteUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const uploadForm = document.getElementById('mediaUploadForm');

        const els = {
            uploadFile: document.getElementById('mediaUploadFile'),
            uploadBtn: document.getElementById('mediaUploadBtn'),
            uploadStatus: document.getElementById('mediaUploadStatus'),
        };

        function authHeaders(extra = {}) {
            return typeof window.crmApplyAuthHeaders === 'function'
                ? window.crmApplyAuthHeaders({
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    ...extra,
                })
                : {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    ...extra,
                };
        }

        function notify(type, message) {
            if (typeof window.showAlert === 'function') {
                window.showAlert(type, message);
                return;
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'success'),
                    text: message,
                });
                return;
            }

            alert(message);
        }

        function setUploading(isUploading) {
            if (!els.uploadBtn) return;

            els.uploadBtn.disabled = isUploading;
            els.uploadBtn.innerHTML = isUploading
                ? '<span class="spinner-border spinner-border-sm me-1"></span>Uploading...'
                : '<i class="bi bi-cloud-upload me-1"></i>Upload';
        }

        function showStatus(message, isError) {
            if (!els.uploadStatus) return;

            els.uploadStatus.textContent = message;
            els.uploadStatus.classList.remove('d-none', 'text-success', 'text-danger');
            els.uploadStatus.classList.add(isError ? 'text-danger' : 'text-success');
        }

        async function uploadMedia(event) {
            if (event) {
                event.preventDefault();
            }

            if (!uploadUrl) {
                uploadForm?.submit();
                return;
            }

            if (!els.uploadFile?.files?.length) {
                notify('warning', 'Choose a file to upload.');
                return;
            }

            const formData = new FormData();
            formData.append('file', els.uploadFile.files[0]);
            formData.append('_token', csrfToken);

            setUploading(true);
            showStatus('Uploading...', false);

            try {
                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: authHeaders(),
                    credentials: 'same-origin',
                    body: formData,
                });

                let data = {};
                try {
                    data = await response.json();
                } catch {
                    throw new Error('Server returned an invalid response. Check migration and folder permissions.');
                }

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Upload failed.');
                }

                notify('success', data.message || 'Uploaded successfully.');
                window.location.reload();
            } catch (error) {
                showStatus(error.message || 'Upload failed.', true);
                notify('error', error.message || 'Upload failed.');
            } finally {
                setUploading(false);
            }
        }

        async function copyUrl(url) {
            try {
                await navigator.clipboard.writeText(url);
                notify('success', 'URL copied to clipboard.');
            } catch {
                notify('info', url);
            }
        }

        async function deleteMedia(id) {
            const confirmed = typeof Swal !== 'undefined'
                ? (await Swal.fire({
                    title: 'Delete media?',
                    text: 'This file will be removed from the library.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Delete',
                })).isConfirmed
                : confirm('Delete this media file?');

            if (!confirmed) return;

            try {
                const response = await fetch(`${deleteUrlBase}/${id}`, {
                    method: 'DELETE',
                    headers: authHeaders(),
                    credentials: 'same-origin',
                });

                let data = {};
                try {
                    data = await response.json();
                } catch {
                    throw new Error('Delete failed.');
                }

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Delete failed.');
                }

                document.querySelector(`[data-media-id="${id}"]`)?.remove();
                notify('success', data.message || 'Deleted.');
            } catch (error) {
                notify('error', error.message || 'Delete failed.');
            }
        }

        uploadForm?.addEventListener('submit', uploadMedia);

        document.querySelectorAll('.copy-media-url-btn').forEach((btn) => {
            btn.addEventListener('click', () => copyUrl(btn.dataset.url || ''));
        });

        document.querySelectorAll('.delete-media-btn').forEach((btn) => {
            btn.addEventListener('click', () => deleteMedia(btn.dataset.id));
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMediaLibraryPage);
    } else {
        initMediaLibraryPage();
    }
})();
