<div class="modal fade" id="waMediaLibraryPickerModal" tabindex="-1" aria-labelledby="waMediaLibraryPickerLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="waMediaLibraryPickerLabel">
                    <i class="bi bi-images me-2 text-success"></i>Choose Media
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <input type="text" class="form-control form-control-sm" id="mediaPickerSearch" placeholder="Search files..." style="max-width:260px;">
                    <a href="{{ route('whatsapp.media_library.index') }}" class="btn btn-sm btn-outline-primary" target="_blank">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Manage Library
                    </a>
                </div>
                <div id="mediaPickerGrid" class="wa-media-grid">
                    <div class="text-center text-muted py-4 w-100">Loading media...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
#waMediaLibraryPickerModal .wa-media-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: .75rem;
}
#waMediaLibraryPickerModal .wa-media-pick-card {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    background: #fff;
    transition: border-color .15s ease, box-shadow .15s ease;
}
#waMediaLibraryPickerModal .wa-media-pick-card:hover {
    border-color: #25d366;
    box-shadow: 0 4px 12px rgba(37, 211, 102, .15);
}
#waMediaLibraryPickerModal .wa-media-pick-thumb {
    height: 100px;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
#waMediaLibraryPickerModal .wa-media-pick-thumb img,
#waMediaLibraryPickerModal .wa-media-pick-thumb video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
#waMediaLibraryPickerModal .wa-media-pick-title {
    font-size: 11px;
    padding: .4rem .5rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
</style>
