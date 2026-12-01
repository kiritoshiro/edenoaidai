// Turns the public db.json and tracks.json into what the app stores:
// IndexedDB song rows and the recording types kept in localStorage.

export function buildSongRows(songs, trackLists, favoriteIds = new Set()) {
    return songs.map(song => {
        const {
            songId,
            title,
            verse,
            body,
            slides,
            copyright,
            musicKey,
            pages,
            notePages,
            noteVersions,
        } = song;
        const lists = trackLists
            .filter(
                type =>
                    Array.isArray(type.tracks) && type.tracks.includes(songId),
            )
            .map(type => type.name);

        return {
            songId,
            title,
            verse,
            body,
            slides: Array.isArray(slides) ? slides : [],
            copyright,
            musicKey: typeof musicKey === 'string' ? musicKey : '',
            pages: pages || null,
            notePages: notePages || null,
            noteVersions: noteVersions || null,
            favorited: favoriteIds.has(songId) ? 1 : 0,
            lists,
        };
    });
}

export function buildTrackTypes(trackLists) {
    return trackLists.map(({ name, label, icon, versions, syncVersions }) => ({
        name,
        label: label || name,
        icon: icon || null,
        versions: versions && typeof versions === 'object' ? versions : {},
        syncVersions: syncVersions && typeof syncVersions === 'object' ? syncVersions : {},
    }));
}

// { <type>: { <songId>: <mtime> } } for the audio URLs of one song view
export function audioVersionsByType(trackTypes, field = 'versions') {
    return Object.fromEntries(
        (Array.isArray(trackTypes) ? trackTypes : [])
            .filter(type => type?.name)
            .map(type => [type.name, type[field] || {}]),
    );
}

// The same for the lyric timing files (<song>.sync.json) next to the MP3s
export function syncVersionsByType(trackTypes) {
    return audioVersionsByType(trackTypes, 'syncVersions');
}
