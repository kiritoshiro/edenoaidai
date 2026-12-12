// Lyric timings for a recording: <audio folder>/<type>/<song>.sync.json next to
// the MP3, made by the piano project's tools/make_sync.py. Format v1:
// { v: 1, song, sections: [{ name, start, end, verse?, lines?: [[block, line, start, words?]] }] }
// block = index in the song's reading blocks, line = index in
// block.text.split('\n'), words = [[first char, end char, start]] in that line.
// A missing or unusable file simply means no highlight.

// version = the file's mtime from tracks.json (syncVersions): a corrected file
// gets a new URL, so Cloudflare and the browser cannot serve the old one.
export function lyricSyncUrl(audioBase, type, songId, version = '') {
    if (!type || !songId) return '';
    const url = `${audioBase}/${encodeURIComponent(type)}/${encodeURIComponent(songId)}.sync.json`;
    return version ? `${url}?v=${encodeURIComponent(version)}` : url;
}

function normalizeWords(words, length) {
    if (!Array.isArray(words)) return [];
    let previousEnd = 0;
    const out = [];
    for (const word of words) {
        if (
            !Array.isArray(word) ||
            !Number.isInteger(word[0]) ||
            !Number.isInteger(word[1]) ||
            !Number.isFinite(word[2]) ||
            word[0] < previousEnd ||
            word[1] <= word[0] ||
            word[1] > length
        ) {
            return []; // words that do not fit this text: line only
        }
        out.push({ from: word[0], to: word[1], start: word[2] });
        previousEnd = word[1];
    }
    return out;
}

// Keeps only sections and lines that fit the blocks shown now, so a file made
// before the text was edited cannot point at the wrong line.
export function normalizeLyricSync(data, blocks) {
    if (!data || data.v !== 1 || !Array.isArray(data.sections)) return null;
    const lines = (blocks || []).map(block =>
        String(block?.text ?? '').split('\n'),
    );
    const sections = data.sections
        .filter(
            section =>
                section &&
                Number.isFinite(section.start) &&
                Number.isFinite(section.end),
        )
        .map(section => ({
            name: String(section.name || ''),
            start: section.start,
            end: section.end,
            // Verse number for the verse buttons: a whole number 1-99, else null
            verse:
                Number.isInteger(section.verse) && section.verse >= 1 && section.verse <= 99
                    ? section.verse
                    : null,
            rawBars: section.bars,
            lines: (Array.isArray(section.lines) ? section.lines : [])
                .filter(
                    entry =>
                        Array.isArray(entry) &&
                        Number.isInteger(entry[0]) &&
                        Number.isInteger(entry[1]) &&
                        Number.isFinite(entry[2]) &&
                        entry[0] >= 0 &&
                        entry[0] < lines.length &&
                        entry[1] >= 0 &&
                        entry[1] < lines[entry[0]].length,
                )
                .map(([block, line, start, words]) => ({
                    block,
                    line,
                    start,
                    words: normalizeWords(words, lines[block][line].length),
                }))
                .sort((a, b) => a.start - b.start),
        }))
        .sort((a, b) => a.start - b.start);
    if (!sections.some(section => section.lines.length)) return null;
    // Sheet music (optional): systems of the pages with their bars, and when
    // each section plays which bar
    const sheet = normalizeSheet(data.sheet);
    sections.forEach(section => {
        const raw = section.rawBars;
        delete section.rawBars;
        if (!sheet) return;
        {
            section.bars = (Array.isArray(raw) ? raw : [])
                .filter(
                    entry =>
                        Array.isArray(entry) &&
                        sheet.barSystem.has(entry[0]) &&
                        Number.isFinite(entry[1]),
                )
                .map(([bar, start]) => ({ bar, start }))
                .sort((a, b) => a.start - b.start);
        }
    });
    return { sections, sheet };
}

function normalizeSheet(sheet) {
    if (!sheet || !Array.isArray(sheet.systems)) return null;
    const fraction = value => Number.isFinite(value) && value >= 0 && value <= 1;
    const barSystem = new Map();
    const systems = sheet.systems
        .filter(
            system =>
                system &&
                Number.isInteger(system.page) &&
                ['top', 'bottom', 'left', 'right'].every(key => fraction(system[key])),
        )
        .map((system, index) => {
            const bars = (Array.isArray(system.bars) ? system.bars : []).filter(
                bar =>
                    Array.isArray(bar) &&
                    Number.isInteger(bar[0]) &&
                    fraction(bar[1]) &&
                    fraction(bar[2]),
            );
            bars.forEach(bar => barSystem.set(bar[0], index));
            return {
                page: system.page,
                top: system.top,
                bottom: system.bottom,
                left: system.left,
                right: system.right,
                bars: new Map(bars.map(bar => [bar[0], { x0: bar[1], x1: bar[2] }])),
            };
        });
    return systems.length ? { systems, barSystem } : null;
}

// Where the music is at `time` on the sheet: { page, system, bar, top, bottom,
// left, right, x0, x1, section } or null.
export function sheetAt(sync, time) {
    if (!sync?.sheet || !Number.isFinite(time)) return null;
    const section = sync.sections.find(
        entry => time >= entry.start && time < entry.end,
    );
    if (!section?.bars?.length) return null;
    let current = null;
    for (const entry of section.bars) {
        if (entry.start > time) break;
        current = entry;
    }
    if (!current) return null;
    const index = sync.sheet.barSystem.get(current.bar);
    const system = sync.sheet.systems[index];
    const bar = system?.bars.get(current.bar);
    if (!bar) return null;
    return {
        page: system.page,
        system: index,
        bar: current.bar,
        top: system.top,
        bottom: system.bottom,
        left: system.left,
        right: system.right,
        x0: bar.x0,
        x1: bar.x1,
        section: section.name,
    };
}

// The bar at a point of a page (fractions), for seeking when the sheet is
// tapped: the next time that bar plays after `fromTime`, else the first.
export function sheetSeekTime(sync, page, x, y, fromTime = 0) {
    if (!sync?.sheet) return null;
    let barNumber = null;
    for (const system of sync.sheet.systems) {
        if (system.page !== page || y < system.top || y > system.bottom) continue;
        for (const [bar, extent] of system.bars) {
            if (x >= extent.x0 && x <= extent.x1) barNumber = bar;
        }
    }
    if (barNumber === null) return null;
    const starts = sync.sections
        .flatMap(section => section.bars || [])
        .filter(entry => entry.bar === barNumber)
        .map(entry => entry.start);
    if (!starts.length) return null;
    return starts.find(start => start >= fromTime - 0.5) ?? starts[0];
}

// What is sung at `time` seconds: { block, line, word } (word = index in the
// line's words, -1 when the line has no word times) or null in the intro,
// between verses and after the end.
export function sungAt(sync, time) {
    if (!sync || !Number.isFinite(time)) return null;
    const section = sync.sections.find(
        entry => time >= entry.start && time < entry.end,
    );
    if (!section) return null;
    let current = null;
    for (const entry of section.lines) {
        if (entry.start > time) break;
        current = entry;
    }
    if (!current) return null;
    let word = -1;
    current.words.forEach((entry, index) => {
        if (entry.start <= time) word = index;
    });
    return { block: current.block, line: current.line, word };
}

// The words and the text between them, for drawing one line:
// [{ text, word }] with word = index in the line's words or -1.
export function lineParts(sync, block, line, text) {
    const timed = sync?.sections
        .flatMap(section => section.lines)
        .find(entry => entry.block === block && entry.line === line && entry.words.length);
    if (!timed) return [{ text, word: -1 }];
    const parts = [];
    let at = 0;
    timed.words.forEach((entry, index) => {
        if (entry.from > at) parts.push({ text: text.slice(at, entry.from), word: -1 });
        parts.push({ text: text.slice(entry.from, entry.to), word: index });
        at = entry.to;
    });
    if (at < text.length) parts.push({ text: text.slice(at), word: -1 });
    return parts;
}

// Start time of a line (or of one of its words), for seeking when it is
// tapped. With a repeated chorus the occurrence closest after `fromTime` wins,
// else the first one.
export function seekTime(sync, block, line, word = -1, fromTime = 0) {
    if (!sync) return null;
    const starts = sync.sections
        .flatMap(section => section.lines)
        .filter(entry => entry.block === block && entry.line === line)
        .map(entry => entry.words[word]?.start ?? entry.start);
    if (!starts.length) return null;
    return starts.find(start => start >= fromTime - 0.5) ?? starts[0];
}
