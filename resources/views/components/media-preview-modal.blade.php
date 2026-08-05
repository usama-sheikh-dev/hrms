{{--
    Reusable Media Preview Modal
    Supports: images, documents (PDF), and videos.
    API: window.openMediaPreview(title, urlOrPath, options)
    - urlOrPath: server path or direct URL (blob/data/http) when isDirectUrl is true.
    - options: { isDirectUrl: true, mimeType: 'application/pdf' }
--}}
@php
    $fileViewUrl = route('file.view');
    $fileDownloadUrl = route('file.download');
    $canDownloadStoredFiles = \App\Support\Hrms::canDownloadStoredFiles();
@endphp
<div x-data="window.mediaPreviewModal()" x-init="init()" x-cloak>
    <div x-show="isOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-4 bg-black/60"
         @click.self="close()" @keydown.escape.window="close()">
        <div x-show="isOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             :class="isPdf ? 'max-w-[min(96vw,1400px)] h-[min(92vh,900px)]' : 'max-w-4xl max-h-[90vh]'"
             class="bg-white dark:bg-bodybg rounded-lg shadow-xl w-full flex flex-col"
             @click.stop>
            <div class="flex items-center justify-between p-4 border-b border-defaultborder dark:border-defaultborder/10 shrink-0">
                <h5 class="font-semibold text-base truncate pr-4" x-text="title"></h5>
                <div class="flex items-center gap-2 shrink-0">
                    <template x-if="!fileNotFound && (isImage || isPdf || isVideo)">
                        <a :href="fileUrl" target="_blank" rel="noopener noreferrer" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave" title="Open in new tab">
                            <i class="ri-external-link-line"></i>
                        </a>
                    </template>
                    <template x-if="canDownload && !fileNotFound && (isImage || isPdf || isVideo)">
                        <a :href="downloadUrl" target="_blank" rel="noopener noreferrer" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave" title="Download">
                            <i class="ri-download-2-line"></i>
                        </a>
                    </template>
                    <template x-if="canDownload && !fileNotFound && !isImage && !isPdf && !isVideo">
                        <a :href="downloadUrl" target="_blank" rel="noopener noreferrer" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave" title="Download">
                            <i class="ri-download-2-line"></i>
                        </a>
                    </template>
                    <button @click="close()" class="ti-btn ti-btn-sm ti-btn-outline-danger btn-wave" type="button">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
            </div>
            <div
                :class="isPdf ? 'p-0 overflow-hidden flex-1 min-h-0 hrms-media-preview-pdf-canvas' : 'p-4 overflow-auto flex-1 flex items-center justify-center min-h-[300px]'"
            >
                <template x-if="isLoading">
                    <div class="text-center w-full py-12">
                        <div class="ti-spinner text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p class="text-textmuted mt-3 text-sm">Loading preview...</p>
                    </div>
                </template>
                <template x-if="!isLoading && fileNotFound">
                    <div class="text-center w-full py-12">
                        <i class="ri-file-damage-line text-6xl text-danger/60 mb-3"></i>
                        <p class="font-semibold text-danger mb-1">File Not Found</p>
                        <p class="text-textmuted text-sm mb-3">The file for "<span x-text="title"></span>" could not be found.</p>
                    </div>
                </template>
                <template x-if="!fileNotFound && isImage">
                    <img :src="fileUrl" :alt="title"
                         class="max-w-full max-h-[70vh] object-contain rounded mx-auto"
                         x-show="!isLoading"
                         x-on:load="isLoading = false"
                         x-on:error="fileNotFound = true; isLoading = false" />
                </template>
                <template x-if="!fileNotFound && isPdf">
                    <iframe
                        :src="pdfViewerSrc()"
                        class="w-full h-full min-h-[calc(92vh-73px)] border-0 bg-white"
                        title="PDF preview"
                        x-show="!isLoading"
                        x-on:load="isLoading = false"
                        x-on:error="fileNotFound = true; isLoading = false"
                    ></iframe>
                </template>
                <template x-if="!fileNotFound && isVideo">
                    <video :src="fileUrl" controls class="max-w-full max-h-[70vh] rounded mx-auto"
                           x-show="!isLoading"
                           x-on:loadeddata="isLoading = false"
                           x-on:error="fileNotFound = true; isLoading = false"></video>
                </template>
                <template x-if="!isLoading && !fileNotFound && !isImage && !isPdf && !isVideo">
                    <div class="text-center w-full py-12">
                        <i class="ri-file-text-line text-6xl text-textmuted mb-3"></i>
                        <p class="text-textmuted mb-3">This file type cannot be previewed inline.</p>
                        <template x-if="canDownload">
                            <a :href="downloadUrl" target="_blank" class="ti-btn ti-btn-primary btn-wave">
                                <i class="ri-download-2-line me-1"></i>Download / Open in New Tab
                            </a>
                        </template>
                        <template x-if="!canDownload">
                            <p class="text-sm text-slate-500 mb-0">{{ __('Download is not available for your role.') }}</p>
                        </template>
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
    const CAN_DOWNLOAD = @json($canDownloadStoredFiles);
    const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    const VIDEO_EXTS = ['mp4', 'webm', 'ogg', 'avi', 'mov', 'm4v'];
    const PDF_VIEWER_HASH = 'toolbar=1&navpanes=1&scrollbar=1&view=FitH';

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
        if (mime === 'application/pdf' || url.startsWith('data:application/pdf') || url.includes('.pdf') || ext === 'pdf') {
            ctx.isPdf = true;
            return;
        }
        if (mime.startsWith('video/') || url.startsWith('data:video/') || VIDEO_EXTS.includes(ext)) {
            ctx.isVideo = true;
        }
    }

    function dataUrlToBlobUrl(dataUrl) {
        const parts = String(dataUrl).split(',');
        if (parts.length < 2) return null;
        const mimeMatch = parts[0].match(/:(.*?);/);
        const mime = mimeMatch ? mimeMatch[1] : 'application/pdf';
        const binary = atob(parts[1]);
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return URL.createObjectURL(new Blob([bytes], { type: mime }));
    }

    function mediaPreviewModal() {
        return {
            isOpen: false,
            isLoading: true,
            fileNotFound: false,
            title: '',
            fileUrl: '',
            downloadUrl: '',
            canDownload: CAN_DOWNLOAD,
            isImage: false,
            isPdf: false,
            isVideo: false,
            managedBlobUrl: null,
            init() {
                const self = this;
                window.openMediaPreview = function(title, urlOrPath, options) {
                    self.open(title, urlOrPath, options || {});
                };
            },
            pdfViewerSrc() {
                if (!this.fileUrl) return '';
                const base = this.fileUrl;
                if (base.includes('#')) return base;
                return base + '#' + PDF_VIEWER_HASH;
            },
            revokeManagedBlob() {
                if (this.managedBlobUrl) {
                    try {
                        URL.revokeObjectURL(this.managedBlobUrl);
                    } catch (e) {}
                    this.managedBlobUrl = null;
                }
            },
            open(title, urlOrPath, options) {
                if (!urlOrPath) return;
                this.revokeManagedBlob();
                this.title = title || 'Preview';
                this.fileNotFound = false;
                this.isLoading = true;
                this.isImage = false;
                this.isPdf = false;
                this.isVideo = false;

                const isDirectUrl = options && options.isDirectUrl === true;
                const mimeType = (options && options.mimeType) ? String(options.mimeType) : '';

                if (isDirectUrl) {
                    let previewUrl = urlOrPath;
                    applyMediaTypeFlags(this, this.title, mimeType, urlOrPath);

                    if (this.isPdf && String(urlOrPath).startsWith('data:')) {
                        const blobUrl = dataUrlToBlobUrl(urlOrPath);
                        if (blobUrl) {
                            previewUrl = blobUrl;
                            this.managedBlobUrl = blobUrl;
                        }
                    } else if (this.isPdf && String(urlOrPath).startsWith('blob:')) {
                        this.managedBlobUrl = urlOrPath;
                    }

                    this.fileUrl = previewUrl;
                    this.downloadUrl = previewUrl;
                    this.isOpen = true;
                    document.body.style.overflow = 'hidden';
                    if (!this.isImage) {
                        this.isLoading = false;
                    }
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
                this.revokeManagedBlob();
                document.body.style.overflow = '';
            }
        };
    }

    if (typeof window !== 'undefined') {
        window.mediaPreviewModal = mediaPreviewModal;
    }
})();
</script>
