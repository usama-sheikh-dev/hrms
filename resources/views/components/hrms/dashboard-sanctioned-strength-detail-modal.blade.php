{{-- Read-only detail popup for sanctioned strength dashboard rows. --}}
<div
    x-data="{
        isOpen: false,
        kind: 'post',
        row: {},
        formatNum(v) {
            if (v === null || v === undefined || v === '') return '—';
            if (typeof v === 'number' || (typeof v === 'string' && v !== '' && !isNaN(v))) {
                return Number(v).toLocaleString();
            }
            return String(v);
        },
        open(detail) {
            this.kind = detail?.kind ?? 'post';
            this.row = detail?.row ?? {};
            this.isOpen = true;
            document.body.classList.add('overflow-hidden');
        },
        close() {
            this.isOpen = false;
            document.body.classList.remove('overflow-hidden');
        },
        get title() {
            if (this.kind === 'office') {
                return this.row.office ?? '{{ __('Office details') }}';
            }
            const serial = this.row.serial ?? '';
            const name = this.row.postName ?? '{{ __('Post details') }}';
            return serial ? `#${serial} · ${name}` : name;
        },
        get utilizationPct() {
            const sanctioned = Number(this.row.sanctioned ?? 0);
            const filled = Number(this.row.filled ?? 0);
            if (!sanctioned) return 0;
            return Math.round((filled / sanctioned) * 100);
        },
    }"
    x-init="
        window.addEventListener('hrms-ss-detail:open', (e) => open(e.detail ?? {}));
        window.HrmsSsDetailModal = {
            open(row, kind = 'post') {
                window.dispatchEvent(new CustomEvent('hrms-ss-detail:open', { detail: { kind, row } }));
            },
        };
    "
    x-cloak
>
    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="hrms-ss-detail-modal__backdrop"
        @click.self="close()"
        @keydown.escape.window="isOpen && close()"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="isOpen ? 'hrms-ss-detail-title' : null"
    >
        <div
            x-show="isOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="hrms-ss-detail-modal__panel"
            @click.stop
        >
            <div class="hrms-ss-detail-modal__header">
                <div>
                    <p class="hrms-ss-detail-modal__eyebrow" x-text="kind === 'office' ? '{{ __('Naib Qasid (BPS 1–3) — HQ & regional offices') }}' : '{{ __('Approved posts & vacancy summary') }}'"></p>
                    <h4 id="hrms-ss-detail-title" class="hrms-ss-detail-modal__title" x-text="title"></h4>
                </div>
                <button type="button" class="hrms-ss-detail-modal__close" @click="close()" aria-label="{{ __('Close') }}">
                    <i class="ri-close-line" aria-hidden="true"></i>
                </button>
            </div>

            <div class="hrms-ss-detail-modal__body">
                <template x-if="kind === 'post'">
                    <dl class="hrms-ss-detail-modal__grid">
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('BPS') }}</dt>
                            <dd x-text="row.bps ?? '—'"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Sanctioned') }}</dt>
                            <dd class="tabular-nums" x-text="formatNum(row.sanctioned)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Regular') }}</dt>
                            <dd class="tabular-nums" x-text="formatNum(row.regular)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Deputation') }}</dt>
                            <dd class="tabular-nums" x-text="formatNum(row.deputation)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Filled') }}</dt>
                            <dd class="tabular-nums hrms-ss-detail-modal__positive" x-text="formatNum(row.filled)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Vacant') }}</dt>
                            <dd class="tabular-nums" :class="Number(row.vacant ?? 0) > 0 ? 'hrms-ss-detail-modal__warn' : ''" x-text="formatNum(row.vacant)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Cont./DPL') }}</dt>
                            <dd class="tabular-nums" x-text="formatNum(row.contingentDpl)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Actual regular strength') }}</dt>
                            <dd class="tabular-nums" x-text="formatNum(row.actualRegularStrength)"></dd>
                        </div>
                    </dl>
                </template>

                <template x-if="kind === 'office'">
                    <dl class="hrms-ss-detail-modal__grid">
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Sanctioned') }}</dt>
                            <dd class="tabular-nums" x-text="formatNum(row.sanctioned)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Filled') }}</dt>
                            <dd class="tabular-nums hrms-ss-detail-modal__positive" x-text="formatNum(row.filled)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Vacant') }}</dt>
                            <dd class="tabular-nums" :class="Number(row.vacant ?? 0) > 0 ? 'hrms-ss-detail-modal__warn' : ''" x-text="formatNum(row.vacant)"></dd>
                        </div>
                        <div class="hrms-ss-detail-modal__item">
                            <dt>{{ __('Utilization') }}</dt>
                            <dd class="tabular-nums" x-text="utilizationPct + '%'"></dd>
                        </div>
                    </dl>
                </template>

                <template x-if="kind === 'post' && row.remarks">
                    <div class="hrms-ss-detail-modal__remarks">
                        <p class="hrms-ss-detail-modal__remarks-label">{{ __('Remarks') }}</p>
                        <p class="hrms-ss-detail-modal__remarks-text" x-text="row.remarks"></p>
                    </div>
                </template>
            </div>

            <div class="hrms-ss-detail-modal__footer">
                <button type="button" class="ti-btn ti-btn-primary btn-wave" @click="close()">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
