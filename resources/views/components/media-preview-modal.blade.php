{{--
    Reusable Media Preview Modal
    Supports: images, documents (PDF), and videos.
    Use for both: (1) selected-but-not-saved files (data/blob URL), (2) saved files (server path).
    API: window.openMediaPreview(title, urlOrPath, options)
    - urlOrPath: server path (e.g. "institute-registration/...") or data URL / blob URL when isDirectUrl is true.
    - options: { isDirectUrl: true, mimeType: 'image/png' } for client-side preview.
--}}
@php
    $fileViewUrl = route('file.view');
    $fileDownloadUrl = route('file.download');
@endphp
<div x-data="window.mediaPreviewModal()" x-init="init()" x-cloak>
    <div x-show="isOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/60"
         @click.self="close()" @keydown.escape.window="close()">
        <div x-show="isOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="bg-white dark:bg-bodybg rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col"
             @click.stop>
            <div class="flex items-center justify-between p-4 border-b border-defaultborder dark:border-defaultborder/10">
                <h5 class="font-semibold text-base truncate pr-4" x-text="title"></h5>
                <div class="flex items-center gap-2 shrink-0">
                    <template x-if="!fileNotFound && (isImage || isPdf || isVideo)">
                        <a :href="fileUrl" target="_blank" rel="noopener noreferrer" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave" title="Open in new tab">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </template>
                    <template x-if="!fileNotFound && (isImage || isPdf || isVideo)">
                        <a :href="downloadUrl" target="_blank" rel="noopener noreferrer" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave" title="Download">
                            <i class="ri-download-2-line"></i>
                        </a>
                    </template>
                    <template x-if="!fileNotFound && !isImage && !isPdf && !isVideo">
                        <a :href="downloadUrl" target="_blank" rel="noopener noreferrer" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave" title="Download">
                            <i class="ri-download-2-line"></i>
                        </a>
                    </template>
                    <button @click="close()" class="ti-btn ti-btn-sm ti-btn-outline-danger btn-wave" type="button">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
            </div>
            <div class="p-4 overflow-auto flex-1 flex items-center justify-center min-h-[300px]">
                <template x-if="isLoading">
                    <div class="text-center">
                        <div class="ti-spinner text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p class="text-textmuted mt-3 text-sm">Loading preview...</p>
                    </div>
                </template>
                <template x-if="!isLoading && fileNotFound">
                    <div class="text-center">
                        <i class="ri-file-damage-line text-6xl text-danger/60 mb-3"></i>
                        <p class="font-semibold text-danger mb-1">File Not Found</p>
                        <p class="text-textmuted text-sm mb-3">The file for "<span x-text="title"></span>" could not be found.</p>
                    </div>
                </template>
                <template x-if="!fileNotFound && isImage">
                    <img :src="fileUrl" :alt="title"
                         class="max-w-full max-h-[70vh] object-contain rounded"
                         x-show="!isLoading"
                         x-on:load="isLoading = false"
                         x-on:error="fileNotFound = true; isLoading = false" />
                </template>
                <template x-if="!fileNotFound && isPdf">
                    <iframe :src="fileUrl" class="w-full h-[70vh] rounded border border-defaultborder dark:border-defaultborder/10"
                            x-show="!isLoading"
                            x-on:load="isLoading = false"
                            x-on:error="fileNotFound = true; isLoading = false"></iframe>
                </template>
                <template x-if="!fileNotFound && isVideo">
                    <video :src="fileUrl" controls class="max-w-full max-h-[70vh] rounded"
                           x-show="!isLoading"
                           x-on:loadeddata="isLoading = false"
                           x-on:error="fileNotFound = true; isLoading = false"></video>
                </template>
                <template x-if="!isLoading && !fileNotFound && !isImage && !isPdf && !isVideo">
                    <div class="text-center">
                        <i class="ri-file-text-line text-6xl text-textmuted mb-3"></i>
                        <p class="text-textmuted mb-3">This file type cannot be previewed inline.</p>
                        <a :href="downloadUrl" target="_blank" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-download-2-line me-1"></i>Download / Open in New Tab
                        </a>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const FILE_VIEW_URL = @json($fileViewUrl);
    const FILE_DOWNLOAD_URL = @json($fileDownloadUrl);
    const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    const VIDEO_EXTS = ['mp4', 'webm', 'ogg', 'avi', 'mov', 'm4v'];

    function extensionFromName(name) {
        if (!name) return '';
        const parts = String(name).toLowerCase().split('.');
        return parts.length > 1 ? parts.pop() : '';
    }

    function applyMediaTypeFlags(ctx, title, mimeType, urlOrPath) {
        const mime = String(mimeType || '').toLowerCase();
        const url = String(urlOrPath || '').toLowerCase();
        const ext = extensionFromName(title) || extensionFromName(urlOrPath);

        ctx.isImage = false;
        ctx.isPdf = false;
        ctx.isVideo = false;

        if (mime.startsWith('image/') || url.startsWith('data:image/') || IMAGE_EXTS.includes(ext)) {
            ctx.isImage = true;
            return;
        }
        if (mime === 'application/pdf' || url.startsWith('data:application/pdf') || ext === 'pdf') {
            ctx.isPdf = true;
            return;
        }
        if (mime.startsWith('video/') || url.startsWith('data:video/') || VIDEO_EXTS.includes(ext)) {
            ctx.isVideo = true;
        }
    }

    function mediaPreviewModal() {
        return {
            isOpen: false,
            isLoading: true,
            fileNotFound: false,
            title: '',
            fileUrl: '',
            downloadUrl: '',
            isImage: false,
            isPdf: false,
            isVideo: false,
            init() {
                const self = this;
                window.openMediaPreview = function(title, urlOrPath, options) {
                    self.open(title, urlOrPath, options || {});
                };
            },
            open(title, urlOrPath, options) {
                if (!urlOrPath) return;
                this.title = title || 'Preview';
                this.fileNotFound = false;
                this.isLoading = true;
                this.isImage = false;
                this.isPdf = false;
                this.isVideo = false;

                const isDirectUrl = options && options.isDirectUrl === true;
                const mimeType = (options && options.mimeType) ? String(options.mimeType) : '';

                if (isDirectUrl) {
                    this.fileUrl = urlOrPath;
                    this.downloadUrl = urlOrPath;
                    applyMediaTypeFlags(this, this.title, mimeType, urlOrPath);
                    this.isLoading = false;
                    this.isOpen = true;
                    document.body.style.overflow = 'hidden';
                    return;
                }

                const cleanPath = String(urlOrPath).replace(/^\/?(storage\/)?/, '');
                this.fileUrl = FILE_VIEW_URL + (FILE_VIEW_URL.indexOf('?') >= 0 ? '&' : '?') + 'path=' + encodeURIComponent(cleanPath);
                this.downloadUrl = FILE_DOWNLOAD_URL + (FILE_DOWNLOAD_URL.indexOf('?') >= 0 ? '&' : '?') + 'path=' + encodeURIComponent(cleanPath);
                applyMediaTypeFlags(this, this.title, mimeType, cleanPath);
                this.isOpen = true;
                document.body.style.overflow = 'hidden';

                fetch(this.fileUrl, { method: 'HEAD' })
                    .then(response => {
                        if (!response.ok) {
                            this.fileNotFound = true;
                            this.isLoading = false;
                        } else if (!this.isImage) {
                            this.isLoading = false;
                        }
                    })
                    .catch(() => {
                        this.fileNotFound = true;
                        this.isLoading = false;
                    });
            },
            close() {
                this.isOpen = false;
                this.isLoading = true;
                this.fileNotFound = false;
                this.fileUrl = '';
                this.downloadUrl = '';
                this.isImage = false;
                this.isPdf = false;
                this.isVideo = false;
                document.body.style.overflow = '';
            }
        };
    }

    if (typeof window !== 'undefined') {
        window.mediaPreviewModal = mediaPreviewModal;
    }
})();
</script>
