{{-- Invoice and receipt preview, as in Anysio PMS (preview-invoice-modal there). Open it with
     $dispatch('open-document-preview', { url, title }): the document comes filled from the server. --}}
<div x-data="{
        openPreview: false,
        shakeModal: false,
        loadingDocument: false,
        errorMessage: '',
        requestId: 0,
        async load(detail) {
            const requestId = ++this.requestId;
            this.openPreview = true;
            this.loadingDocument = true;
            this.errorMessage = '';
            this.$refs.title.innerText = detail.title || 'Document Preview';
            this.$refs.content.innerHTML = '';
            document.body.style.overflow = 'hidden';
            try {
                const response = await fetch(detail.url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await response.json().catch(() => ({}));
                if (requestId !== this.requestId) return;
                if (!response.ok) throw new Error(data.message || 'The document could not be opened. Please try again.');
                this.$refs.title.innerText = data.title || detail.title;
                this.$refs.content.innerHTML = data.content;
            } catch (error) {
                if (requestId === this.requestId) this.errorMessage = error.message || 'The document could not be opened. Please try again.';
            } finally {
                if (requestId === this.requestId) this.loadingDocument = false;
            }
        },
        closeModal() {
            this.requestId++;
            this.openPreview = false;
            document.body.style.overflow = '';
        },
        printDocument() {
            const contentHtml = this.$refs.content.innerHTML;
            const titleText = this.$refs.title.innerText || 'Document Preview';
            const printWindow = window.open('', '_blank', 'height=600,width=800');
            printWindow.document.write(`<!DOCTYPE html><html><head><title>${titleText.replace(/</g, '&lt;')}</title><style>body { font-family: sans-serif; padding: 20px; color: #0f172a; margin: 0; } table { width: 100%; border-collapse: collapse; } th, td { padding: 12px 15px; }</style></head><body>${contentHtml}</body></html>`);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => { printWindow.print(); printWindow.close(); }, 500);
        }
    }"
    @open-document-preview.window="load($event.detail)"
    x-cloak>
    <template x-teleport="body">
        <div x-show="openPreview" role="dialog" aria-modal="true"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            class="fixed inset-0 overflow-y-auto" style="z-index: 9999;">
            <div class="flex items-center justify-center min-h-screen px-4 py-6">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="shakeModal = true; setTimeout(() => shakeModal = false, 400)"></div>

                <div class="relative bg-white rounded-[2rem] shadow-2xl max-w-4xl w-full overflow-hidden transition-all duration-300 border border-white/20"
                    x-show="openPreview"
                    x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95 translate-y-4" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    :class="{ 'animate-shake': shakeModal }" @click.stop>

                    <div class="px-8 py-6 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                        <div>
                            <h3 x-ref="title" class="text-2xl font-black text-slate-800 tracking-tight">Invoice Preview</h3>
                            <p class="text-xs text-slate-500 mt-1 uppercase tracking-widest font-bold">Please review the document carefully</p>
                        </div>
                        <button type="button" @click="closeModal()" aria-label="Close preview" class="p-2 rounded-full hover:bg-gray-200 text-gray-400 transition-colors">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="px-10 py-8 max-h-[65vh] overflow-y-auto bg-white max-w-none">
                        <div x-show="loadingDocument" class="space-y-3 animate-pulse" aria-label="Loading document">
                            <div class="h-8 w-1/3 mx-auto rounded bg-slate-200"></div>
                            <div class="h-4 w-1/4 ml-auto rounded bg-slate-100"></div>
                            <div class="h-4 w-1/4 ml-auto rounded bg-slate-100"></div>
                            <div class="h-24 rounded bg-slate-100"></div>
                            <div class="h-32 rounded bg-slate-100"></div>
                        </div>
                        <div x-show="errorMessage" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" role="alert" x-text="errorMessage"></div>
                        <div x-ref="content" x-show="!loadingDocument && !errorMessage"></div>
                    </div>

                    <div class="px-8 py-6 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                        <span class="text-xs text-slate-400 font-bold uppercase tracking-widest">End of Document</span>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="printDocument()" :disabled="loadingDocument || !!errorMessage"
                                class="inline-flex items-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold text-sm hover:bg-indigo-700 shadow-lg shadow-indigo-100 transition-all active:scale-[0.98] disabled:opacity-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                Print
                            </button>
                            <button type="button" @click="closeModal()" class="px-8 py-3 bg-slate-900 text-white rounded-xl font-bold text-sm hover:bg-slate-800 shadow-lg shadow-slate-200 transition-all active:scale-[0.98]">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
