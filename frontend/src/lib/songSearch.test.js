import test from 'node:test';
import assert from 'node:assert/strict';

import {
    createSongSearchResults,
    parseMusicKey,
    findWordPrefixMatch,
    highlightSegments,
} from './songSearch.js';

const songs = [
    {
        id: 1,
        songId: '36 A',
        title: 'Ramybė širdžiai',
        body: 'Mes apgiedame malonę ir viltį.',
    },
    {
        id: 2,
        songId: '36',
        title: 'Giedame Dievo meilę',
        body: 'Pirmoji eilutė.<br />Dievo meilė lydi mus kasdien.',
    },
    {
        id: 3,
        songId: '160',
        title: 'Vilties giesmė',
        body: 'Tyliai giedame prie upės.',
    },
    {
        id: 4,
        songId: '238',
        title: 'Šviesa kelyje',
        body: '<img src=x onerror=alert(1)> Saugi šviesa mums spindi.',
    },
];

test('matches only at the beginning of words', () => {
    assert.ok(findWordPrefixMatch('Tyliai giedame', 'gied'));
    assert.equal(findWordPrefixMatch('Mes apgiedame', 'gied'), null);
});

test('matches Lithuanian text without requiring diacritics', () => {
    const match = findWordPrefixMatch('Šviesa kelyje', 'svie');
    assert.deepEqual(match.ranges, [{ start: 0, end: 4 }]);
});

test('supports consecutive multi-word prefixes', () => {
    const match = findWordPrefixMatch('Giedame Dievo meilę', 'diev mei');
    assert.deepEqual(match.ranges, [
        { start: 8, end: 12 },
        { start: 14, end: 17 },
    ]);
});

test('orders title matches before content matches', () => {
    const results = createSongSearchResults(songs, 'gied');
    assert.deepEqual(
        results.map(result => [result.song.songId, result.matchType]),
        [
            ['36', 'title'],
            ['160', 'content'],
        ],
    );
});

test('orders exact and prefix song-number matches numerically', () => {
    const results = createSongSearchResults(songs, '36');
    assert.deepEqual(
        results.map(result => result.song.songId),
        ['36', '36 A'],
    );
    assert.equal(results[0].matchType, 'number');
});

test('accepts A and decimal-key spellings for song numbers', () => {
    assert.deepEqual(
        createSongSearchResults(songs, '36a').map(result => result.song.songId),
        ['36 A'],
    );
    assert.deepEqual(
        createSongSearchResults(songs, '36.').map(result => result.song.songId),
        ['36 A'],
    );
});

test('creates a safe highlighted excerpt for a content match', () => {
    const [result] = createSongSearchResults(songs, 'saugi');
    const excerpt = result.excerptSegments.map(segment => segment.text).join('');
    const highlighted = result.excerptSegments
        .filter(segment => segment.highlighted)
        .map(segment => segment.text)
        .join('');

    assert.equal(result.matchType, 'content');
    assert.match(excerpt, /Saugi šviesa/u);
    assert.equal(highlighted, 'Saugi');
    assert.doesNotMatch(excerpt, /<img|onerror/u);
});

test('splits highlighted text without adding markup', () => {
    assert.deepEqual(highlightSegments('Dievo meilė', [{ start: 0, end: 4 }]), [
        { text: 'Diev', highlighted: true },
        { text: 'o meilė', highlighted: false },
    ]);
});

test('returns every match when the limit is 0', () => {
    const many = Array.from({ length: 5 }, (_, index) => ({
        id: index + 1,
        songId: String(index + 1),
        title: `Giesmė ${index + 1}`,
        body: '',
    }));
    assert.equal(createSongSearchResults(many, 'gies', 2).length, 2);
    assert.equal(createSongSearchResults(many, 'gies', 0).length, 5);
});

test('finds a song again after its lyrics change', () => {
    const song = { id: 1, songId: '1', title: 'Pirmoji', body: 'Senas tekstas' };
    assert.equal(createSongSearchResults([song], 'senas').length, 1);
    song.body = 'Naujas tekstas';
    assert.equal(createSongSearchResults([song], 'senas').length, 0);
    assert.equal(createSongSearchResults([song], 'naujas').length, 1);
});

test('finds songs by author in the copyright text, after title matches', () => {
    const songs = [
        { songId: '1', title: 'Malda', body: '<p>Žodžiai</p>', copyright: 'Žodžiai ir muzika<br>Jono Petraičio' },
        { songId: '2', title: 'Petraičio giesmė', body: '<p>Tekstas</p>', copyright: '' },
        { songId: '3', title: 'Kita', body: '<p>Petraitis gieda</p>', copyright: 'Nežinomas' },
    ];
    const results = createSongSearchResults(songs, 'petraic');
    assert.deepEqual(
        results.map(result => [result.song.songId, result.matchType]),
        [['2', 'title'], ['1', 'author']],
    );
    assert.ok(results[1].excerptSegments.some(part => part.highlighted && part.text === 'Petraič'));
});

test('reads keys in English, Lithuanian and German notation', () => {
    const read = text => parseMusicKey(text);
    assert.deepEqual(read('D'), { tonics: ['D'], minor: null });
    assert.deepEqual(read('B♭'), { tonics: ['Bb'], minor: null });
    assert.deepEqual(read('Bb'), { tonics: ['Bb'], minor: null });
    assert.deepEqual(read('B'), { tonics: ['Bb', 'B'], minor: null });
    assert.deepEqual(read('Bm'), { tonics: ['B'], minor: true });
    assert.deepEqual(read('B minor'), { tonics: ['B'], minor: true });
    assert.deepEqual(read('b-moll'), { tonics: ['Bb'], minor: true });
    assert.deepEqual(read('B-dur'), { tonics: ['Bb'], minor: false });
    assert.deepEqual(read('H-dur'), { tonics: ['B'], minor: false });
    assert.deepEqual(read('h-moll'), { tonics: ['B'], minor: true });
    assert.deepEqual(read('Em'), { tonics: ['E'], minor: true });
    assert.deepEqual(read('e-moll'), { tonics: ['E'], minor: true });
    assert.deepEqual(read('Es-dur'), { tonics: ['Eb'], minor: false });
    assert.deepEqual(read('tonacija F#'), { tonics: ['F#'], minor: null });
    assert.equal(read('as'), null);
    assert.equal(read('Dievas'), null);
});

test('finds songs by the key of their sheet music', () => {
    const songs = [
        { songId: '1', title: 'Viena', body: '', musicKey: 'Bb' },
        { songId: '2', title: 'Antra', body: '', musicKey: 'Em' },
        { songId: '3', title: 'Trečia', body: '', musicKey: 'E' },
        { songId: '4', title: 'Ketvirta', body: '', musicKey: '' },
        { songId: '112', title: 'Penkta', body: '', musicKey: 'Bm' },
        { songId: '232', title: 'Šešta', body: '', musicKey: 'Bbm' },
    ];
    const ids = query =>
        createSongSearchResults(songs, query)
            .filter(result => result.matchType === 'key')
            .map(result => result.song.songId);
    assert.deepEqual(ids('Bb'), ['1', '232']);
    assert.deepEqual(ids('E'), ['2', '3']);
    assert.deepEqual(ids('Em'), ['2']);
    assert.deepEqual(ids('E-dur'), ['3']);
    assert.deepEqual(ids('Bm'), ['112']);
    assert.deepEqual(ids('h-moll'), ['112']);
    assert.deepEqual(ids('b-moll'), ['232']);
    assert.deepEqual(ids('Bbm'), ['232']);
});
