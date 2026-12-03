/*
| Pictures on admin bar charts. A dataset opts in through lists that run in the
| same order as its data, one entry per bar:
|
| - `images`: a url drawn as a round picture on top of the bar
| - `details`: the lines its tooltip shows under the bar's label
| - `badges`: `{ name, image, value }` entries its tooltip lists as a scrolling
|   set of badges, for a bar that stands for several things at once
|
| Charts without them are left alone. The tooltip is HTML rather than canvas so
| the badges can scroll, and it stays open while the pointer is on it.
*/

const SIZE = 40;
const GAP = 4;
const HIDE_DELAY = 200;

const pictures = new Map();
const tooltips = new WeakMap();

function pictureFor(url, chart) {
    if (!pictures.has(url)) {
        const picture = new Image();

        picture.addEventListener('load', () => chart.canvas && chart.draw());
        picture.src = url;

        pictures.set(url, picture);
    }

    return pictures.get(url);
}

window.filamentChartJsPlugins ??= [];

window.filamentChartJsPlugins.push({
    id: 'barImages',

    afterDatasetsDraw(chart) {
        const { ctx } = chart;

        chart.data.datasets.forEach((dataset, index) => {
            if (!Array.isArray(dataset.images) || !chart.isDatasetVisible(index)) {
                return;
            }

            chart.getDatasetMeta(index).data.forEach((bar, position) => {
                const url = dataset.images[position];

                if (!url) {
                    return;
                }

                const picture = pictureFor(url, chart);

                if (!picture.complete || picture.naturalWidth === 0) {
                    return;
                }

                const size = Math.min(bar.width, SIZE);
                const top = bar.y - size - GAP;

                ctx.save();
                ctx.beginPath();
                ctx.arc(bar.x, top + size / 2, size / 2, 0, Math.PI * 2);
                ctx.clip();
                ctx.drawImage(picture, bar.x - size / 2, top, size, size);
                ctx.restore();
            });
        });
    },

    afterDestroy(chart) {
        tooltips.get(chart)?.element.remove();
        tooltips.delete(chart);
    },
});


function tooltipFor(chart) {
    if (!tooltips.has(chart)) {
        const element = document.createElement('div');
        const tooltip = { element, key: null, hideTimer: null, hovered: false };

        Object.assign(element.style, {
            position: 'absolute',
            zIndex: '50',
            display: 'none',
            boxSizing: 'border-box',
            padding: '10px 12px',
            borderStyle: 'solid',
            fontSize: '13px',
            lineHeight: '1.4',
            boxShadow: '0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)',
        });

        /* Chart.js hears the pointer leave the canvas a frame late, after it has already
           arrived here, so the tooltip has to remember it is hovered rather than just
           cancel the hide that is about to be asked for. */
        element.addEventListener('mouseenter', () => {
            tooltip.hovered = true;
            clearTimeout(tooltip.hideTimer);
        });

        element.addEventListener('mouseleave', () => {
            tooltip.hovered = false;
            hideSoon(tooltip);
        });

        document.body.appendChild(element);
        tooltips.set(chart, tooltip);
    }

    return tooltips.get(chart);
}

function hideSoon(tooltip) {
    clearTimeout(tooltip.hideTimer);

    if (tooltip.hovered) {
        return;
    }

    tooltip.hideTimer = setTimeout(() => {
        tooltip.element.style.display = 'none';
        tooltip.key = null;
    }, HIDE_DELAY);
}

function badge(entry) {
    const element = document.createElement('span');

    Object.assign(element.style, {
        display: 'flex',
        alignItems: 'center',
        gap: '6px',
        minWidth: '0',
        padding: '3px 8px 3px 3px',
        borderRadius: '9999px',
        background: 'color-mix(in srgb, currentColor 8%, transparent)',
    });

    element.title = entry.name;

    if (entry.image) {
        const picture = document.createElement('img');

        Object.assign(picture.style, { width: '22px', height: '22px', flexShrink: '0', borderRadius: '9999px', objectFit: 'cover' });
        picture.src = entry.image;
        picture.alt = '';
        element.appendChild(picture);
    }

    const name = document.createElement('span');
    name.textContent = entry.name;
    Object.assign(name.style, { flex: '1', minWidth: '0', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' });
    element.appendChild(name);

    if (entry.value != null) {
        const value = document.createElement('span');
        value.textContent = entry.value;
        Object.assign(value.style, { flexShrink: '0', opacity: '0.6', fontVariantNumeric: 'tabular-nums' });
        element.appendChild(value);
    }

    return element;
}

function isDark() {
    return document.documentElement.classList.contains('dark');
}

/* Filament paints its own chart tooltips dark in either theme. This one is a card
   like the rest of the panel, so it takes the panel's light or dark colors. */
function themeColors() {
    return isDark()
        ? { background: 'var(--gray-900)', text: 'var(--gray-300)', title: '#fff', border: 'rgb(255 255 255 / 0.1)' }
        : { background: '#fff', text: 'var(--gray-600)', title: 'var(--gray-950)', border: 'color-mix(in srgb, var(--gray-950) 10%, transparent)' };
}

function render(tooltip, point) {
    const { element } = tooltip;
    const colors = themeColors();
    const dataset = point.dataset;
    const badges = dataset.badges?.[point.dataIndex];

    Object.assign(element.style, {
        width: badges?.length ? '400px' : 'auto',
        maxWidth: '400px',
        background: colors.background,
        color: colors.text,
        borderColor: colors.border,
        borderWidth: '1px',
        borderRadius: '8px',
        pointerEvents: badges?.length ? 'auto' : 'none',
    });

    element.replaceChildren();

    const title = document.createElement('div');
    title.textContent = point.label;
    Object.assign(title.style, { fontWeight: '600', color: colors.title });
    element.appendChild(title);

    for (const line of dataset.details?.[point.dataIndex] ?? [`${dataset.label}: ${point.formattedValue}`]) {
        const detail = document.createElement('div');
        detail.textContent = line;
        Object.assign(detail.style, { fontSize: '12px', opacity: '0.75' });
        element.appendChild(detail);
    }

    if (badges?.length) {
        const list = document.createElement('div');

        Object.assign(list.style, {
            display: 'grid',
            gridTemplateColumns: 'repeat(2, minmax(0, 1fr))',
            gap: '6px',
            marginTop: '8px',
            paddingTop: '8px',
            borderTop: `1px solid ${colors.border}`,
            maxHeight: '240px',
            overflowX: 'hidden',
            overflowY: 'auto',
            overscrollBehavior: 'contain',
            scrollbarWidth: 'thin',
            fontSize: '12px',
        });

        badges.forEach((entry) => list.appendChild(badge(entry)));
        element.appendChild(list);
    }
}

/* Beside the bar, on whichever side has room, and kept inside the window. */
function place(tooltip, chart, model) {
    const { element } = tooltip;
    const canvas = chart.canvas.getBoundingClientRect();
    const x = canvas.left + model.caretX;
    const y = canvas.top + model.caretY;

    element.style.display = 'block';

    const { offsetWidth: width, offsetHeight: height } = element;
    const left = x + GAP + width > window.innerWidth ? x - GAP - width : x + GAP;
    const top = Math.min(Math.max(y - height / 2, GAP), window.innerHeight - height - GAP);

    element.style.left = `${window.scrollX + left}px`;
    element.style.top = `${window.scrollY + top}px`;
}

window.barImagesTooltip = ({ chart, tooltip: model }) => {
    const tooltip = tooltipFor(chart);
    const point = model.dataPoints?.[0];

    if (model.opacity === 0 || !point) {
        hideSoon(tooltip);

        return;
    }

    if (tooltip.hovered) {
        return;
    }

    clearTimeout(tooltip.hideTimer);

    const key = `${isDark()}:${point.datasetIndex}:${point.dataIndex}`;

    if (tooltip.key !== key) {
        tooltip.key = key;
        render(tooltip, point);
    }

    place(tooltip, chart, model);
};
