@once
    @push('scripts')
        <script data-navigate-track="reload">
            (function () {
                function initHrmsFlatpickrDates(root) {
                    if (typeof flatpickr === 'undefined') {
                        return;
                    }

                    const scope = root && root.querySelectorAll ? root : document;
                    scope.querySelectorAll('input.hrms-flatpickr-date-input').forEach(function (input) {
                        if (input._flatpickr) {
                            // Re-bind if Livewire remorphed and left a stale instance.
                            if (input._flatpickr.input === input && document.body.contains(input)) {
                                if (! input.hasAttribute('readonly')) {
                                    input.setAttribute('readonly', 'readonly');
                                }
                                return;
                            }
                            try {
                                input._flatpickr.destroy();
                            } catch (e) {
                                // ignore
                            }
                        }

                        const config = {
                            dateFormat: 'd-m-Y',
                            altInput: false,
                            allowInput: false,
                            clickOpens: true,
                            disableMobile: true,
                            monthSelectorType: 'dropdown',
                        };

                        if (input.dataset.maxDate === 'today') {
                            config.maxDate = 'today';
                        }

                        if (input.dataset.minDate === 'today') {
                            config.minDate = 'today';
                        }

                        input.setAttribute('readonly', 'readonly');

                        try {
                            flatpickr(input, Object.assign(config, {
                                onChange: function (selectedDates, dateStr, instance) {
                                    instance.input.value = dateStr;
                                    instance.input.dispatchEvent(new Event('input', { bubbles: true }));
                                    instance.input.dispatchEvent(new Event('change', { bubbles: true }));
                                },
                            }));
                        } catch (e) {
                            console.warn('HRMS flatpickr init failed', e);
                        }
                    });
                }

                window.initHrmsFlatpickrDates = initHrmsFlatpickrDates;

                document.addEventListener('livewire:init', function () {
                    setTimeout(function () {
                        initHrmsFlatpickrDates(document);
                    }, 50);
                });

                document.addEventListener('DOMContentLoaded', function () {
                    initHrmsFlatpickrDates(document);
                });

                document.addEventListener('livewire:navigated', function () {
                    setTimeout(function () {
                        initHrmsFlatpickrDates(document);
                    }, 50);
                });

                document.addEventListener('hrms-flatpickr-refresh', function () {
                    setTimeout(function () {
                        initHrmsFlatpickrDates(document);
                    }, 50);
                });

                if (typeof Livewire !== 'undefined') {
                    Livewire.hook('morph.updated', function () {
                        setTimeout(function () {
                            initHrmsFlatpickrDates(document);
                        }, 50);
                    });

                    Livewire.on('hrms-flatpickr-refresh', function () {
                        setTimeout(function () {
                            initHrmsFlatpickrDates(document);
                        }, 50);
                    });
                }
            })();
        </script>
    @endpush
@endonce
