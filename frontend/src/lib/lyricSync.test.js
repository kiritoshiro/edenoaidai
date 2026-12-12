import test from 'node:test';
import assert from 'node:assert/strict';

import {
    lineParts,
    lyricSyncUrl,
    normalizeLyricSync,
    seekTime,
    sheetAt,
    sheetSeekTime,
    sungAt,
} from './lyricSync.js';

const blocks = [
    { text: 'Verse one a\nVerse one b' },
    { text: 'Chorus a\nChorus b' },
    { text: 'Verse two a\nVerse two b' },
];

const file = {
    v: 1,
    song: '2',
    sections: [
        { name: 'Įžanga', start: 0, end: 8 },
        {
            name: '1 posmas',
            start: 9,
            end: 30,
            verse: 1,
            lines: [
                [0, 0, 9, [[0, 5, 9], [6, 9, 10], [10, 11, 12]]],
                [0, 1, 14],
                [1, 0, 19],
                [1, 1, 24],
            ],
        },
        {
            name: '2 posmas',
            start: 31,
            end: 52,
            verse: 2,
            lines: [[2, 0, 31], [2, 1, 36], [1, 0, 41], [1, 1, 46]],
        },
    ],
};

test('builds the URL next to the MP3', () => {
    assert.equal(
        lyricSyncUrl('/files/audio', 'piano-natos', '27 A'),
        '/files/audio/piano-natos/27%20A.sync.json',
    );
    assert.equal(lyricSyncUrl('/files/audio', '', '7'), '');
    assert.equal(
        lyricSyncUrl('/files/audio', 'piano-natos', '27 A', 1796126431),
        '/files/audio/piano-natos/27%20A.sync.json?v=1796126431',
    );
});

test('finds the sung line and word, nothing in the intro or between verses', () => {
    const sync = normalizeLyricSync(file, blocks);
    assert.equal(sungAt(sync, 3), null);
    assert.deepEqual(sungAt(sync, 9), { block: 0, line: 0, word: 0 });
    assert.deepEqual(sungAt(sync, 11), { block: 0, line: 0, word: 1 });
    assert.deepEqual(sungAt(sync, 20), { block: 1, line: 0, word: -1 });
    assert.equal(sungAt(sync, 30.5), null);
    assert.deepEqual(sungAt(sync, 47), { block: 1, line: 1, word: -1 });
    assert.equal(sungAt(sync, 60), null);
});

test('splits a line into words and the text between them', () => {
    const sync = normalizeLyricSync(file, blocks);
    assert.deepEqual(lineParts(sync, 0, 0, 'Verse one a'), [
        { text: 'Verse', word: 0 },
        { text: ' ', word: -1 },
        { text: 'one', word: 1 },
        { text: ' ', word: -1 },
        { text: 'a', word: 2 },
    ]);
    assert.deepEqual(lineParts(sync, 0, 1, 'Verse one b'), [
        { text: 'Verse one b', word: -1 },
    ]);
});

test('drops lines and words that do not fit the current text', () => {
    const sync = normalizeLyricSync(
        {
            ...file,
            sections: [
                {
                    start: 0,
                    end: 9,
                    lines: [[0, 5, 1], [9, 0, 2], [0, 1, 3, [[0, 50, 3]]]],
                },
            ],
        },
        blocks,
    );
    assert.deepEqual(sync.sections[0].lines, [
        { block: 0, line: 1, start: 3, words: [] },
    ]);
});

test('keeps whole verse numbers, drops odd ones', () => {
    const sync = normalizeLyricSync(file, blocks);
    assert.deepEqual(sync.sections.map(section => section.verse), [null, 1, 2]);
    const odd = normalizeLyricSync(
        {
            ...file,
            sections: file.sections.map((section, index) =>
                index === 1 ? { ...section, verse: '1' } : index === 2 ? { ...section, verse: 1.5 } : section,
            ),
        },
        blocks,
    );
    assert.deepEqual(odd.sections.map(section => section.verse), [null, null, null]);
});

test('rejects unknown or empty files', () => {
    assert.equal(normalizeLyricSync(null, blocks), null);
    assert.equal(normalizeLyricSync({ v: 2, sections: [] }, blocks), null);
    assert.equal(normalizeLyricSync({ v: 1, sections: [{ start: 0, end: 5 }] }, blocks), null);
});

test('a tapped line or word seeks to its next occurrence', () => {
    const sync = normalizeLyricSync(file, blocks);
    assert.equal(seekTime(sync, 1, 0, -1, 0), 19);
    assert.equal(seekTime(sync, 1, 0, -1, 32), 41);
    assert.equal(seekTime(sync, 1, 0, -1, 50), 19);
    assert.equal(seekTime(sync, 0, 0, 2), 12);
    assert.equal(seekTime(sync, 7, 0), null);
});

test('follows the bars on the sheet, page by page, back to the start each verse', () => {
    const sheetFile = {
        ...file,
        sheet: {
            systems: [
                { page: 0, top: 0.1, bottom: 0.3, left: 0.1, right: 0.9, bars: [[1, 0.1, 0.5], [2, 0.5, 0.9]] },
                { page: 1, top: 0.2, bottom: 0.4, left: 0.1, right: 0.9, bars: [[3, 0.1, 0.9]] },
                { page: 1, top: 2, bottom: 0.4, left: 0.1, right: 0.9, bars: [[4, 0.1, 0.9]] },
            ],
        },
        sections: file.sections.map((section, index) => ({
            ...section,
            bars: index === 0 ? [[3, 0]] : [[1, section.start], [2, section.start + 7], [3, section.start + 14], [4, section.start + 16]],
        })),
    };
    const sync = normalizeLyricSync(sheetFile, blocks);
    assert.equal(sheetAt(sync, 3).bar, 3);
    assert.deepEqual(
        [sheetAt(sync, 10).bar, sheetAt(sync, 10).page, sheetAt(sync, 10).section],
        [1, 0, '1 posmas'],
    );
    assert.equal(sheetAt(sync, 17).bar, 2);
    assert.equal(sheetAt(sync, 24).page, 1);
    assert.equal(sheetAt(sync, 26).bar, 3); // bar 4's system was invalid: stays on bar 3
    assert.equal(sheetAt(sync, 32).bar, 1);
    assert.equal(sheetSeekTime(sync, 0, 0.7, 0.2, 20), 38);
    assert.equal(sheetSeekTime(sync, 0, 0.7, 0.6), null);
    assert.equal(sheetAt(normalizeLyricSync(file, blocks), 10), null);
});
