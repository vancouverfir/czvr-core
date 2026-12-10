(() => {
    'use strict';

    const FLAKE_COUNT = 36;
    const COLOURS = ['#aaaacc', '#ddddff', '#ccccdd', '#f3f3f3', '#f0ffff'];
    const FONTS = ['Times', 'Arial', 'Times', 'Verdana'];
    const MIN_SIZE = 8;
    const MAX_SIZE = 30;
    const FALL_SPEED_PER_PX_OF_SIZE = 2.4;
    const FRAME_MS = 1000 / 30;
    const MAX_STEP_SECONDS = 0.1;

    const random = (range) => Math.floor(range * Math.random());

    const start = () => {
        const field = document.createElement('div');
        field.setAttribute('aria-hidden', 'true');
        field.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:0;overflow:hidden;pointer-events:none;z-index:1000;';

        let width = 0;
        let height = 0;

        const measure = () => {
            const newWidth = document.documentElement.clientWidth;
            const newHeight = Math.max(document.body.offsetHeight, document.documentElement.clientHeight);

            if (!newWidth || !newHeight) {
                return;
            }

            width = newWidth;
            height = newHeight;
            field.style.height = `${height}px`;
        };

        const place = (flake, anywhere) => {
            flake.x = random(Math.max(1, width - flake.size - 15));
            flake.y = anywhere ? random(Math.max(1, height - 2 * flake.size)) : 0;
        };

        measure();

        const flakes = [];

        for (let i = 0; i < FLAKE_COUNT; i++) {
            const element = document.createElement('span');
            const size = random(MAX_SIZE - MIN_SIZE) + MIN_SIZE;
            const flake = {
                element,
                size,
                speed: FALL_SPEED_PER_PX_OF_SIZE * size,
                swayWidth: Math.random() * 15,
                swaySpeed: 20 * (0.03 + Math.random() / 10),
                phase: 0,
                x: 0,
                y: 0,
            };

            element.textContent = '*';
            element.style.cssText = `position:absolute;top:0;left:0;line-height:1;user-select:none;will-change:transform;font-family:${FONTS[random(FONTS.length)]};font-size:${size}px;color:${COLOURS[random(COLOURS.length)]};`;
            place(flake, true);
            field.appendChild(element);
            flakes.push(flake);
        }

        document.body.appendChild(field);

        new ResizeObserver(measure).observe(document.body);
        window.addEventListener('resize', measure, { passive: true });

        let last = performance.now();

        const tick = () => {
            const now = performance.now();

            if (document.hidden || !width || !height) {
                last = now;
                return;
            }

            const seconds = Math.min(MAX_STEP_SECONDS, (now - last) / 1000);
            last = now;

            const top = window.scrollY - MAX_SIZE;
            const bottom = window.scrollY + window.innerHeight;

            for (const flake of flakes) {
                flake.phase += flake.swaySpeed * seconds;
                flake.y += flake.speed * seconds;

                let x = flake.x + flake.swayWidth * Math.sin(flake.phase);

                if (flake.y >= height - 2 * flake.size || x > width - 15 - 3 * flake.swayWidth) {
                    place(flake, false);
                    x = flake.x;
                }

                const offscreen = flake.y < top || flake.y > bottom;

                if (!offscreen) {
                    flake.element.style.transform = `translate3d(${x.toFixed(1)}px, ${flake.y.toFixed(1)}px, 0)`;
                } else if (!flake.offscreen) {
                    flake.element.style.transform = 'translate3d(-9999px, 0, 0)';
                }

                flake.offscreen = offscreen;
            }
        };

        tick();
        window.setInterval(tick, FRAME_MS);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
