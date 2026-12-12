// Area script for "admin". Owned by one agent only. Register Alpine components with:
//   document.addEventListener('alpine:init', () => { window.Alpine.data('name', () => ({ /* ... */ })); });

document.addEventListener('alpine:init', () => {
    // Landing content studio: switch section panels and drive the live-preview iframe.
    window.Alpine.data('landingStudio', (initial) => ({
        active: initial,
        // Preview device frame: 'desktop' (full width) or 'mobile' (centered phone frame).
        device: 'desktop',

        setActive(panel, section) {
            this.active = panel;
            const url = new URL(window.location.href);
            url.searchParams.set('panel', panel);
            window.history.replaceState({}, '', url);
            this.scrollPreview(section);
        },

        setDevice(device) {
            this.device = device;
        },

        // Scroll the preview iframe to a section (same-origin, so this is allowed).
        scrollPreview(section) {
            if (!section) return;
            const frame = this.$refs.preview;
            if (!frame) return;
            try {
                const doc = frame.contentWindow && frame.contentWindow.document;
                const el = doc && doc.getElementById(section);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (e) {
                /* iframe not ready */
            }
        },

        reloadPreview() {
            const frame = this.$refs.preview;
            if (frame && frame.contentWindow) frame.contentWindow.location.reload();
        },

        // Type-as-you-go: mirror a text field into matching [data-preview-key] nodes in the iframe.
        live(event) {
            const el = event.target;
            const key = el && el.dataset ? el.dataset.live : null;
            if (!key) return;
            const frame = this.$refs.preview;
            if (!frame) return;
            try {
                const doc = frame.contentWindow && frame.contentWindow.document;
                if (!doc) return;
                doc.querySelectorAll('[data-preview-key="' + key + '"]').forEach((node) => {
                    node.textContent = el.value;
                });
            } catch (e) {
                /* iframe not ready */
            }
        },
    }));
});
