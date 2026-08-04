<?php if (! $__env->hasRenderedOnce('acdd6e14-25f3-4f58-9d31-c692a6b54c86')): $__env->markAsRenderedOnce('acdd6e14-25f3-4f58-9d31-c692a6b54c86'); ?>
    
    <script data-navigate-track="reload">
        (function () {
            if (window.__hrmsFlatpickrDateInitBound) {
                if (typeof window.initHrmsFlatpickrDates === 'function') {
                    window.initHrmsFlatpickrDates(document);
                }
                return;
            }
            window.__hrmsFlatpickrDateInitBound = true;

            function initHrmsFlatpickrDates(root) {
                if (typeof flatpickr === 'undefined') {
                    return false;
                }

                const scope = root && root.querySelectorAll ? root : document;
                scope.querySelectorAll('input.hrms-flatpickr-date-input').forEach(function (input) {
                    if (input._flatpickr) {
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
                        appendTo: document.body,
                    };

                    if (input.dataset.maxDate === 'today') {
                        config.maxDate = 'today';
                    } else if (input.dataset.maxDate) {
                        config.maxDate = input.dataset.maxDate;
                    }

                    if (input.dataset.minDate === 'today') {
                        config.minDate = 'today';
                    } else if (input.dataset.minDate) {
                        config.minDate = input.dataset.minDate;
                    }

                    input.setAttribute('readonly', 'readonly');

                    try {
                        flatpickr(input, Object.assign(config, {
                            onChange: function (selectedDates, dateStr, instance) {
                                instance.input.value = dateStr;
                                instance.input.dispatchEvent(new Event('input', { bubbles: true }));
                                instance.input.dispatchEvent(new Event('change', { bubbles: true }));
                            },
                            onReady: function (_dates, _str, instance) {
                                if (instance.calendarContainer) {
                                    instance.calendarContainer.style.zIndex = '99998';
                                    instance.calendarContainer.classList.add('hrms-flatpickr-calendar');
                                }
                            },
                            onOpen: function (_dates, _str, instance) {
                                if (instance.calendarContainer) {
                                    instance.calendarContainer.style.zIndex = '99998';
                                }
                            },
                        }));
                    } catch (e) {
                        console.warn('HRMS flatpickr init failed', e);
                    }
                });

                return true;
            }

            window.initHrmsFlatpickrDates = initHrmsFlatpickrDates;

            function scheduleInit() {
                var attempts = 0;
                var timer = setInterval(function () {
                    attempts += 1;
                    if (initHrmsFlatpickrDates(document) || attempts >= 60) {
                        clearInterval(timer);
                    }
                }, 50);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', scheduleInit);
            } else {
                scheduleInit();
            }

            document.addEventListener('livewire:init', scheduleInit);
            document.addEventListener('livewire:navigated', scheduleInit);
            document.addEventListener('hrms-flatpickr-refresh', scheduleInit);

            document.addEventListener('livewire:init', function () {
                Livewire.hook('morph.updated', function () {
                    setTimeout(function () {
                        initHrmsFlatpickrDates(document);
                    }, 50);
                });
                Livewire.on('hrms-flatpickr-refresh', scheduleInit);
            });

            // Click fallback: if Livewire remorph left an unbound input, init then open.
            document.addEventListener('click', function (event) {
                var input = event.target && event.target.closest
                    ? event.target.closest('input.hrms-flatpickr-date-input')
                    : null;
                if (! input || typeof flatpickr === 'undefined') {
                    return;
                }
                if (input._flatpickr) {
                    return;
                }
                initHrmsFlatpickrDates(document);
                if (input._flatpickr) {
                    setTimeout(function () {
                        try {
                            input._flatpickr.open();
                        } catch (e) {
                            // ignore
                        }
                    }, 0);
                }
            }, true);
        })();
    </script>
<?php endif; ?>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/flatpickr-date-init.blade.php ENDPATH**/ ?>