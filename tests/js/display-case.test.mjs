import assert from 'node:assert/strict';
import test from 'node:test';
import { formatDisplayText } from '../../public/assets-dashboard/js/display-case.js';

test('title case normalizes saved names and job titles', () => {
    assert.equal(formatDisplayText('HAROLD KING CHOMBA', 'title'), 'Harold King Chomba');
    assert.equal(formatDisplayText('alex de souza', 'title'), 'Alex de Souza');
    assert.equal(formatDisplayText('CHIEF ACCOUNTANT OF ZESCO', 'title'), 'Chief Accountant of ZESCO');
    assert.equal(formatDisplayText('real estate SME', 'title'), 'Real Estate SME');
});

test('sentence case handles descriptions and preserves recognized acronyms', () => {
    assert.equal(formatDisplayText('OFFICE FURNITURE. MANAGED BY ZESCO.', 'sentence'), 'Office furniture. Managed by ZESCO.');
});

test('uppercase and lowercase format readable words without changing exact tokens', () => {
    const text = 'Ngoni Banda (Ngoni.Banda@Example.com), Ab-100, https://Example.com/RaW';
    assert.equal(formatDisplayText(text, 'uppercase'), 'NGONI BANDA (Ngoni.Banda@Example.com), Ab-100, https://Example.com/RaW');
    assert.equal(formatDisplayText(text, 'lowercase'), 'ngoni banda (Ngoni.Banda@Example.com), Ab-100, https://Example.com/RaW');
});
