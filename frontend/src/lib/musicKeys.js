// Keys of the sheet music (song.musicKey: "D", "Bb", "Em"), named the way
// Lithuanian music schools do (D-dur, e-moll, B-dur = B-flat, h-moll = B minor)
// with their key signature: how many sharps (♯) or flats (♭).

const MAJOR = {
    C: ['C-dur', 0], G: ['G-dur', 1], D: ['D-dur', 2], A: ['A-dur', 3],
    E: ['E-dur', 4], B: ['H-dur', 5], 'F#': ['Fis-dur', 6], 'C#': ['Cis-dur', 7],
    F: ['F-dur', -1], Bb: ['B-dur', -2], Eb: ['Es-dur', -3], Ab: ['As-dur', -4],
    Db: ['Des-dur', -5], Gb: ['Ges-dur', -6], Cb: ['Ces-dur', -7],
};
const MINOR = {
    A: ['a-moll', 0], E: ['e-moll', 1], B: ['h-moll', 2], 'F#': ['fis-moll', 3],
    'C#': ['cis-moll', 4], 'G#': ['gis-moll', 5], 'D#': ['dis-moll', 6], 'A#': ['ais-moll', 7],
    D: ['d-moll', -1], G: ['g-moll', -2], C: ['c-moll', -3], F: ['f-moll', -4],
    Bb: ['b-moll', -5], Eb: ['es-moll', -6], Ab: ['as-moll', -7],
};

/** { key, name, signs, signature, minor } for a stored key, or null. */
export function musicKeyInfo(value) {
    const key = String(value || '').trim();
    const match = /^([A-G][b#]?)(m?)$/u.exec(key);
    if (!match) return null;
    const minor = match[2] === 'm';
    const entry = (minor ? MINOR : MAJOR)[match[1]];
    if (!entry) return null;
    const [name, signs] = entry;
    const signature =
        signs === 0 ? 'be ženklų' : signs > 0 ? `${signs}♯` : `${-signs}♭`;
    return { key, name, signs, signature, minor };
}

/**
 * The keys the songs are in, in key-signature order (no signs, then 1♯…7♯,
 * then 1♭…7♭), majors before minors, each with its songs.
 */
export function groupSongsByKey(songs) {
    const groups = new Map();
    (Array.isArray(songs) ? songs : []).forEach(song => {
        const info = musicKeyInfo(song?.musicKey);
        if (!info) return;
        if (!groups.has(info.key)) groups.set(info.key, { ...info, songs: [] });
        groups.get(info.key).songs.push(song);
    });
    const order = signs => (signs >= 0 ? signs : 10 - signs);
    return [...groups.values()].sort(
        (left, right) =>
            Number(left.minor) - Number(right.minor) ||
            order(left.signs) - order(right.signs),
    );
}
