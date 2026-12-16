import './bootstrap';

import maplibregl from 'maplibre-gl';
window.maplibregl = maplibregl;
import MaplibreGeocoder from '@maplibre/maplibre-gl-geocoder';
window.MaplibreGeocoder = MaplibreGeocoder;

import 'cropperjs';

import { Calendar } from 'fullcalendar';
import deLocale from '@fullcalendar/core/locales/de';

document.addEventListener('alpine:init', () => {
    Alpine.data('lendingsCalendar', (events, locale) => {
        const smallScreen = window.matchMedia('(max-width: 639px)');
        const view = () => (smallScreen.matches ? 'listMonth' : 'dayGridMonth');
        // Not properties: Alpine's proxies would break the calendar
        let calendar = null;
        let observer = null;
        let width = 0;

        return {
            init() {
                // The calendar can only measure its size while the flyout is open
                observer = new ResizeObserver(([entry]) => {
                    if (entry.contentRect.width === width) {
                        return;
                    }
                    width = entry.contentRect.width;
                    if (width > 0) {
                        this.show();
                    }
                });
                observer.observe(this.$el);
            },

            show() {
                if (calendar) {
                    calendar.changeView(view());
                    calendar.updateSize();
                    return;
                }

                calendar = new Calendar(this.$root, {
                    initialView: view(),
                    locales: [deLocale],
                    locale,
                    firstDay: 1,
                    height: 'auto',
                    displayEventTime: false,
                    handleWindowResize: false,
                    events,
                });
                calendar.render();
            },

            destroy() {
                observer.disconnect();
                calendar?.destroy();
            },
        };
    });

    Alpine.data('cropper', () => ({
        saving: false,

        async initCropper() {
            const image = this.$refs.canvas.querySelector('cropper-image');
            const selection = this.$refs.selection;

            // Cropper.js 2 does not keep the selection within the image by itself
            let clamping = false;
            selection.addEventListener('change', (event) => {
                const bounds = this.imageBounds();
                if (clamping || bounds.width === 0 || bounds.height === 0) {
                    return;
                }

                const { detail } = event;
                const scale = Math.min(1, bounds.width / detail.width, bounds.height / detail.height);
                const width = detail.width * scale;
                const height = detail.height * scale;
                const x = Math.min(Math.max(detail.x, bounds.x), bounds.x + bounds.width - width);
                const y = Math.min(Math.max(detail.y, bounds.y), bounds.y + bounds.height - height);

                if (x !== detail.x || y !== detail.y || width !== detail.width || height !== detail.height) {
                    event.preventDefault();
                    clamping = true;
                    selection.$change(x, y, width, height);
                    clamping = false;
                }
            });

            await image.$ready();
            await new Promise(requestAnimationFrame);
            const bounds = this.imageBounds();
            const size = Math.min(bounds.width, bounds.height) * 0.8;
            selection.$change(
                bounds.x + (bounds.width - size) / 2,
                bounds.y + (bounds.height - size) / 2,
                size,
                size,
            );
        },

        imageBounds() {
            const canvas = this.$refs.canvas.getBoundingClientRect();
            const image = this.$refs.canvas.querySelector('cropper-image').getBoundingClientRect();

            return { x: image.left - canvas.left, y: image.top - canvas.top, width: image.width, height: image.height };
        },

        async cropImage() {
            if (this.saving) {
                return;
            }
            this.saving = true;

            const selection = this.$refs.selection;
            const { naturalWidth, naturalHeight } = this.$refs.canvas.querySelector('cropper-image').$image;
            const bounds = this.imageBounds();
            const toPixels = (value, length, natural) => Math.min(Math.max(Math.round((value / length) * natural), 0), natural);

            const left = toPixels(selection.x - bounds.x, bounds.width, naturalWidth);
            const top = toPixels(selection.y - bounds.y, bounds.height, naturalHeight);
            const right = toPixels(selection.x - bounds.x + selection.width, bounds.width, naturalWidth);
            const bottom = toPixels(selection.y - bounds.y + selection.height, bounds.height, naturalHeight);

            try {
                await this.$wire.uploadImage(left, top, right - left, bottom - top);
            } finally {
                this.saving = false;
            }
        },
    }));
});
