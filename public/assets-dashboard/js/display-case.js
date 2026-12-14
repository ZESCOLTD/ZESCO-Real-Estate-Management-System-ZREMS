const minorWords = new Set('a an and as at but by de for from in nor of on or the to via with'.split(' '));
const acronyms = new Set('AD API CSV FMS GIS HR ID LDAP NRC PDF PHCMS PHRIS SME SPMS SQL URL ZESCO ZREMS'.split(' '));
const tokens = /(?:[a-z][a-z\d+.-]*:\/\/|www\.)[^\s<>]+|[\p{L}\d._%+-]+@[\p{L}\d.-]+\.[\p{L}]{2,}|[\p{L}\p{N}]+(?:[-_/.:'\u2019][\p{L}\p{N}]+)*/giu;
const exact = '[data-display-case-exact], input, textarea, select, option, [contenteditable]:not([contenteditable="false"]), script, style, template, noscript, pre, code, kbd, samp, svg, [role="combobox"], .ts-dropdown, .select2-dropdown, .select2-selection, .highcharts-container';

function capitalize(word) {
    const [first, ...rest] = word;
    return first.toUpperCase() + rest.join('');
}

function isLiteral(token) {
    return /[@\p{N}_/.:]/u.test(token)
        || /^[A-Z]+(?:-[A-Z]+)+$/.test(token);
}

export function formatDisplayText(text, mode) {
    const matches = [...text.matchAll(tokens)];
    let previousEnd = 0;
    let index = 0;

    return text.replace(tokens, (token, offset) => {
        const first = index === 0;
        const last = ++index === matches.length;
        const startsSentence = first || /[.!?]\s|\n\s*\n/.test(text.slice(previousEnd, offset));
        previousEnd = offset + token.length;

        if (isLiteral(token)) return token;
        if (mode === 'lowercase') return token.toLowerCase();
        if (mode === 'uppercase') return token.toUpperCase();

        const lower = token.toLowerCase();
        if (acronyms.has(token) || (token !== token.toUpperCase() && /\p{Ll}\p{Lu}/u.test(token))) return token;

        if (mode === 'title') {
            if (!first && !last && !startsSentence && minorWords.has(lower)) return lower;
            return lower.split('-').map(capitalize).join('-');
        }

        return startsSentence ? capitalize(lower) : lower;
    });
}

function watchDisplayCase(document) {
    const body = document.body;
    const mode = body?.dataset.displayCase;
    if (!['sentence', 'title', 'lowercase', 'uppercase'].includes(mode)) return;

    const view = document.defaultView;
    const originals = new WeakMap();
    const pendingMorphs = new Set();
    let printing = false;

    function walk(node, visit) {
        if (node.nodeType === view.Node.TEXT_NODE) {
            visit(node);
        } else if (node.nodeType === view.Node.ELEMENT_NODE && !node.matches(exact)) {
            for (const child of node.childNodes) walk(child, visit);
        }
    }

    function apply(node) {
        if (printing || !body.contains(node)) return;
        const element = node.parentElement;
        if (!element || element.closest(exact) || [...pendingMorphs].some(root => root.contains(node))) return;
        if ([...pendingMorphs].some(root => node.contains(root))) {
            for (const child of node.childNodes) apply(child);
            return;
        }

        walk(node, text => {
            const previous = originals.get(text);
            if (previous?.formatted === text.data || !/\p{L}/u.test(text.data)) return;
            const formatted = formatDisplayText(text.data, mode);
            if (formatted !== text.data) {
                originals.set(text, { original: text.data, formatted });
                text.data = formatted;
            } else {
                originals.delete(text);
            }
        });
    }

    function restore(node) {
        walk(node, text => {
            const previous = originals.get(text);
            if (previous?.formatted === text.data) text.data = previous.original;
            originals.delete(text);
        });
    }

    const observer = new view.MutationObserver(records => {
        for (const record of records) {
            if (record.type === 'characterData') apply(record.target);
            else for (const node of record.addedNodes) apply(node);
        }
    });

    function beforeMorph(el) {
        if (!el) return;
        pendingMorphs.add(el);
        restore(el);
    }

    function afterMorph(el) {
        if (!el) return;
        pendingMorphs.delete(el);
        apply(el);
    }

    // Let Livewire compare server HTML against the original text, not the presentation.
    view.Livewire?.hook('morph', ({ el }) => beforeMorph(el));
    view.Livewire?.hook('morphed', ({ el }) => afterMorph(el));
    view.Livewire?.hook('island.morph', ({ startNode }) => beforeMorph(startNode.parentElement));
    view.Livewire?.hook('island.morphed', ({ startNode }) => afterMorph(startNode.parentElement));

    view.addEventListener('beforeprint', () => {
        printing = true;
        restore(body);
    });
    view.addEventListener('afterprint', () => {
        printing = false;
        apply(body);
    });

    apply(body);
    observer.observe(body, { subtree: true, childList: true, characterData: true });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => watchDisplayCase(document), { once: true });
    } else {
        watchDisplayCase(document);
    }
}
