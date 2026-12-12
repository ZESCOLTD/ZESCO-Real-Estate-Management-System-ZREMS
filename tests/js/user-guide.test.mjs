import assert from 'node:assert/strict';
import test from 'node:test';
import { placeGuidePanel } from '../../public/assets-dashboard/js/user-guide.js';

test('places the instructions alongside an edge target and toward the screen center', () => {
    const viewport = { width: 1280, height: 800 };
    const panel = { width: 368, height: 200 };

    assert.deepEqual(
        placeGuidePanel({ left: 20, right: 100, top: 345, bottom: 385 }, panel, viewport),
        { side: 'right', left: 130, top: 265 },
    );
    assert.deepEqual(
        placeGuidePanel({ left: 1170, right: 1260, top: 345, bottom: 385 }, panel, viewport),
        { side: 'left', left: 772, top: 265 },
    );
});

test('places a full-width phone panel above or below without covering the spotlight', () => {
    const viewport = { width: 390, height: 800 };
    const panel = { width: 358, height: 220 };

    assert.deepEqual(
        placeGuidePanel({ left: 20, right: 370, top: 120, bottom: 170 }, panel, viewport),
        { side: 'below', left: 16, top: 200 },
    );
    assert.deepEqual(
        placeGuidePanel({ left: 20, right: 370, top: 610, bottom: 660 }, panel, viewport),
        { side: 'above', left: 16, top: 360 },
    );
});

test('caps the card height in tight layouts instead of drawing over the target', () => {
    const viewport = { width: 390, height: 420 };
    const panel = { width: 358, height: 240 };

    assert.deepEqual(
        placeGuidePanel({ left: 20, right: 370, top: 180, bottom: 235 }, panel, viewport),
        { side: 'below', left: 16, top: 265, maxHeight: 143 },
    );
    assert.equal(
        placeGuidePanel({ left: 20, right: 370, top: 30, bottom: 390 }, panel, viewport),
        null,
    );
});
