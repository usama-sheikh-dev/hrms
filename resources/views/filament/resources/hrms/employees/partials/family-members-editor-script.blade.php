@once
    {{-- Must live outside lazy Livewire accordion bodies — morph-injected <script> tags do not run. --}}
    <script>
        window.hrmsFamilyMembersEditor = function (config) {
            config = config || {};
            return {
                rows: config.fallbackRows || {},
                genderOptions: config.genderOptions || {},
                relationshipOptions: config.relationshipOptions || {},
                confirmTitle: config.confirmTitle || 'Remove family member',
                confirmMessage: config.confirmMessage || 'Are you sure?',
                confirmAccept: config.confirmAccept || 'Remove',
                confirmCancel: config.confirmCancel || 'Cancel',
                adding: false,
                removingKey: null,

                get rowKeys() {
                    return Object.keys(this.rows || {});
                },

                init() {
                    window.addEventListener('hrms-family-members-hydrate', (e) => {
                        const next = e?.detail?.rows;
                        if (! next || typeof next !== 'object') {
                            return;
                        }
                        this.rows = JSON.parse(JSON.stringify(next));
                        this.$nextTick(() => {
                            window.initHrmsFlatpickrDates?.(this.$el);
                        });
                    });

                    const form = this.$el.closest('form');
                    if (form && ! form.dataset.hrmsFamilyFlushBound) {
                        form.dataset.hrmsFamilyFlushBound = '1';
                        form.addEventListener('submit', () => {
                            document.querySelectorAll('.hrms-family-members-field').forEach((el) => {
                                const data = el._x_dataStack && el._x_dataStack[0];
                                if (! data || ! data.rows) {
                                    return;
                                }
                                data.rows = JSON.parse(JSON.stringify(data.rows));
                            });
                        }, true);
                    }

                    this.$nextTick(() => {
                        window.initHrmsFlatpickrDates?.(this.$el);
                    });
                },

                addRow() {
                    if (this.adding) {
                        return;
                    }
                    this.adding = true;
                    // Defer the row mutation so Alpine can paint the button loader first.
                    // (Sync work + Livewire entangle otherwise finishes before a frame paints.)
                    setTimeout(() => {
                        try {
                            const key = 'fm_' + Math.random().toString(36).slice(2, 10);
                            this.rows = {
                                ...(this.rows || {}),
                                [key]: {
                                    dbId: '',
                                    name: '',
                                    dateOfBirth: '',
                                    gender: '',
                                    relationship: '',
                                },
                            };
                            // Do not await $nextTick — under Livewire it can hang.
                            queueTimeout(() => {
                                try {
                                    window.initHrmsFlatpickrDates?.(this.$el);
                                } catch (e) {}
                            }, 0);
                        } finally {
                            setTimeout(() => {
                                this.adding = false;
                            }, 450);
                        }
                    }, 40);
                },

                confirmRemove(key) {
                    if (this.removingKey) {
                        return;
                    }
                    const rid = 'remove-family-' + key + '-' + Date.now();
                    const handler = (e) => {
                        if (e?.detail?.id !== rid) {
                            return;
                        }
                        window.removeEventListener('confirmation-modal:result', handler);
                        if (! e?.detail?.accepted) {
                            this.removingKey = null;
                            return;
                        }
                        // Modal accept() already set processing=true (loader on Confirm/Remove).
                        this.removingKey = key;
                        const next = { ...(this.rows || {}) };
                        delete next[key];
                        this.rows = next;
                        // Let the confirmation-button spinner show before closing.
                        setTimeout(() => {
                            this.removingKey = null;
                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                        }, 350);
                    };
                    window.addEventListener('confirmation-modal:result', handler);
                    window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                        detail: {
                            id: rid,
                            title: this.confirmTitle,
                            message: this.confirmMessage,
                            acceptText: this.confirmAccept,
                            cancelText: this.confirmCancel,
                            variant: 'danger',
                        },
                    }));
                },
            };
        };
    </script>
@endonce