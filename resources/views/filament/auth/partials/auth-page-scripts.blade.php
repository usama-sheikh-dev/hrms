@push('scripts')
<script>
    (function() {
        function replacePasswordIcon() {
            const passwordRevealButtons = document.querySelectorAll('.nvqf-login-page .fi-input-wrp-suffix button, .nvqf-login-page .fi-input-wrp-suffix [type="button"]');

            passwordRevealButtons.forEach(button => {
                const svg = button.querySelector('svg');
                if (!svg) return;
                if (button.querySelector('.ri-eye-off-line, .ri-eye-line')) return;

                const inputWrapper = button.closest('.fi-input-wrp');
                if (!inputWrapper) return;

                const passwordInput = inputWrapper.querySelector('input[type="password"], input.fi-revealable');
                if (!passwordInput) return;

                svg.style.display = 'none';

                const icon = document.createElement('i');
                icon.className = 'ri-eye-off-line align-middle';
                icon.style.display = 'inline-block';

                button.appendChild(icon);

                function updateIcon() {
                    const isRevealed = passwordInput.type === 'text';
                    if (isRevealed) {
                        icon.classList.remove('ri-eye-off-line');
                        icon.classList.add('ri-eye-line');
                    } else {
                        icon.classList.remove('ri-eye-line');
                        icon.classList.add('ri-eye-off-line');
                    }
                }

                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'type') {
                            updateIcon();
                        }
                    });
                });

                observer.observe(passwordInput, {
                    attributes: true,
                    attributeFilter: ['type']
                });

                button.addEventListener('click', function() {
                    setTimeout(updateIcon, 50);
                });

                updateIcon();
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', replacePasswordIcon);
        } else {
            replacePasswordIcon();
        }

        if (typeof Livewire !== 'undefined') {
            Livewire.hook('morph.updated', () => {
                setTimeout(replacePasswordIcon, 100);
            });
        }

        document.addEventListener('livewire:initialized', () => setTimeout(replacePasswordIcon, 100));
        document.addEventListener('livewire:navigated', () => setTimeout(replacePasswordIcon, 100));

        if (typeof Alpine !== 'undefined') {
            document.addEventListener('alpine:init', () => {
                setTimeout(replacePasswordIcon, 100);
            });
        }

        let attempts = 0;
        const maxAttempts = 15;
        const interval = setInterval(() => {
            replacePasswordIcon();
            attempts++;
            if (attempts >= maxAttempts) {
                clearInterval(interval);
            }
        }, 300);
    })();

    (function preloadAuthLoaderIcon() {
        if (!document.fonts || typeof document.fonts.load !== 'function') {
            return;
        }

        // Remix loader glyph used by Login / Forgot / Reset submit buttons
        document.fonts.load('1rem "remixicon"', '\ueec4').catch(function () {});
        document.fonts.load('1rem "remixicon"', '\ueec1').catch(function () {});
    })();
</script>
@endpush
