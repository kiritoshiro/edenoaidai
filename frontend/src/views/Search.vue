<template>
    <div class="public-page search-page">
        <header class="page-header">
            <h1>Paieška</h1>
            <p>Ieškokite pagal giesmės numerį, pavadinimą, autorių, tonaciją (pvz. D, Bb, Em) arba žodžius.</p>
        </header>

        <search-box v-model="draft" />
        <p class="visually-hidden" role="status">{{ statusText }}</p>

        <p
            v-if="query && results.length"
            class="search-page__count"
            aria-hidden="true"
        >
            Rasta: {{ results.length }}
        </p>

        <div v-if="results.length" class="search-results">
            <template v-for="group in resultGroups" :key="group.type">
                <section
                    v-if="group.songs.length"
                    class="search-results__group"
                    :aria-labelledby="`search-results-${group.type}`"
                >
                    <h2
                        :id="`search-results-${group.type}`"
                        class="search-results__heading"
                    >
                        {{ group.label }}
                        <span>{{ group.songs.length }}</span>
                    </h2>
                    <list
                        :songs="group.songs"
                        :search-matches="searchMatches"
                    />
                </section>
            </template>
        </div>

        <div v-else-if="query" class="empty-state">
            <div>
                <h2>Giesmių nerasta</h2>
                <p>Patikrinkite įrašą arba pabandykite trumpesnę frazę.</p>
            </div>
        </div>

        <section v-else class="search-browse" aria-label="Naršyti">
            <div class="search-browse__tabs" role="group" aria-label="Naršyti pagal">
                <button
                    v-for="tab in browseTabs"
                    :key="tab.id"
                    type="button"
                    class="search-browse__tab"
                    :class="{ 'is-active': browseTab === tab.id }"
                    :aria-pressed="browseTab === tab.id"
                    @click="toggleBrowseTab(tab.id)"
                >
                    {{ tab.label }}
                </button>
            </div>

            <template v-if="browseTab === 'keys'">
                <p class="search-browse__note">
                    Natų tonacija pagal ženklus prie rakto (diezai ♯, bemoliai ♭).
                </p>
                <div class="search-browse__chips">
                    <button
                        v-for="group in keyGroups"
                        :key="group.key"
                        type="button"
                        class="search-browse__chip"
                        :class="{ 'is-active': selectedKey === group.key }"
                        :aria-pressed="selectedKey === group.key"
                        @click="toggleKey(group.key)"
                    >
                        <strong>{{ group.name }}</strong>
                        <small>{{ group.signature }} · {{ group.songs.length }}</small>
                    </button>
                </div>
                <section v-if="selectedKeyGroup" class="search-results__group">
                    <h2 class="search-results__heading">
                        {{ selectedKeyGroup.name }} ({{ selectedKeyGroup.signature }})
                        <span>{{ selectedKeyGroup.songs.length }}</span>
                    </h2>
                    <list :songs="selectedKeyGroup.songs" />
                </section>
            </template>

            <template v-else-if="browseTab === 'authors'">
                <div class="search-browse__roles" role="group" aria-label="Autorystė">
                    <button
                        v-for="option in roleOptions"
                        :key="option.id"
                        type="button"
                        class="search-browse__tab search-browse__tab--small"
                        :class="{ 'is-active': authorRole === option.id }"
                        :aria-pressed="authorRole === option.id"
                        @click="authorRole = option.id"
                    >
                        {{ option.label }}
                    </button>
                </div>
                <!-- The list stays in the page's own scroll (no inner scroll box,
                     which trapped touch scrolling on phones); once an author is
                     picked it folds away so the songs sit right below. -->
                <template v-if="!selectedAuthorSongs.length">
                    <input
                        v-model="authorFilter"
                        class="search-browse__filter"
                        type="search"
                        placeholder="Filtruoti autorius"
                        aria-label="Filtruoti autorius"
                    />
                    <div class="search-browse__authors">
                        <button
                            v-for="author in shownAuthors"
                            :key="author.name"
                            type="button"
                            class="search-browse__author"
                            :data-author="author.name"
                            :class="{ 'is-active': selectedAuthor === author.name }"
                            :aria-pressed="selectedAuthor === author.name"
                            @click="toggleAuthor(author.name)"
                        >
                            <span class="search-browse__author-name">
                                {{ author.name }}
                                <small>{{ roleText(author.roles) }}</small>
                            </span>
                            <small>{{ author.count }}</small>
                        </button>
                    </div>
                </template>
                <section
                    v-else
                    ref="authorSongs"
                    class="search-results__group search-browse__picked"
                >
                    <button
                        type="button"
                        ref="authorBack"
                        class="search-browse__back"
                        @click="backToAuthors"
                    >
                        ← Visi autoriai
                    </button>
                    <h2 class="search-results__heading">
                        {{ selectedAuthor }}
                        <template v-if="authorRole">
                            – {{ roleOptions.find(option => option.id === authorRole).label.toLowerCase() }}
                        </template>
                        <span>{{ selectedAuthorSongs.length }}</span>
                    </h2>
                    <list :songs="selectedAuthorSongs" />
                </section>
            </template>
        </section>
    </div>
</template>

<script>
import List from '../components/List.vue';
import SearchBox from '../components/SearchBox.vue';
import { DATA_UPDATED_EVENT } from '../lib/dataSync';
import { debounce } from '../lib/debounce.js';
import { createSongSearchResults } from '../lib/songSearch.js';
import { groupSongsByKey } from '../lib/musicKeys.js';
import { buildCreditIndex } from '../lib/credits.js';

// Who wrote what: the roles the credits name ("tekstas", "muzika", "vertė", "aranžuotė")
const ROLE_NAMES = {
    text: 'žodžiai',
    music: 'muzika',
    translation: 'vertimas',
    arrangement: 'aranžuotė',
};

const NAME_COLLATOR = new Intl.Collator('lt', { sensitivity: 'base' });
const SONG_COLLATOR = new Intl.Collator('lt', { numeric: true });

export default {
    name: 'Search',
    components: {
        List,
        SearchBox,
    },
    props: {
        query: {
            type: String,
            default: '',
        },
    },
    data() {
        return {
            // What is in the box; the route catches up after a pause
            draft: this.query,
            // The route update we last sent, until its route change lands
            sentQuery: null,
            results: [],
            searchRequestId: 0,
            searchedAt: null,
            // Browsing while the box is empty: by key or by author
            allSongs: [],
            browseTabs: [
                { id: 'authors', label: 'Autoriai' },
                { id: 'keys', label: 'Tonacijos' },
            ],
            // Nothing opens until the user picks a tab
            browseTab: '',
            selectedKey: '',
            selectedAuthor: '',
            authorFilter: '',
            authorRole: '',
            // Where the page was in the author list when an author was picked
            authorListScroll: 0,
            roleOptions: [
                { id: '', label: 'Visi' },
                { id: 'text', label: 'Žodžių autoriai' },
                { id: 'music', label: 'Muzikos autoriai' },
                { id: 'translation', label: 'Vertėjai' },
                { id: 'arrangement', label: 'Aranžuotojai' },
            ],
        };
    },
    computed: {
        keyGroups() {
            return groupSongsByKey(this.allSongs);
        },
        selectedKeyGroup() {
            return this.keyGroups.find(group => group.key === this.selectedKey) || null;
        },
        authors() {
            return buildCreditIndex(this.allSongs, { role: this.authorRole }).sort((left, right) =>
                NAME_COLLATOR.compare(left.name, right.name),
            );
        },
        shownAuthors() {
            const filter = this.authorFilter.trim().toLocaleLowerCase('lt');
            return filter
                ? this.authors.filter(author =>
                      author.name.toLocaleLowerCase('lt').includes(filter),
                  )
                : this.authors;
        },
        selectedAuthorSongs() {
            const author = this.authors.find(entry => entry.name === this.selectedAuthor);
            if (!author) return [];
            const ids = new Set(author.songIds);
            return this.allSongs.filter(song => ids.has(String(song.songId)));
        },
        resultGroups() {
            const groups = [
                { type: 'number', label: 'Pagal numerį' },
                { type: 'title', label: 'Pagal pavadinimą' },
                { type: 'author', label: 'Pagal autorių' },
                { type: 'key', label: 'Pagal tonaciją' },
                { type: 'content', label: 'Giesmės žodžiuose' },
            ];

            return groups.map(group => ({
                ...group,
                songs: this.results
                    .filter(result => result.matchType === group.type)
                    .map(result => result.song),
            }));
        },
        searchMatches() {
            return Object.fromEntries(
                this.results.map(result => [String(result.song.songId), result]),
            );
        },
        statusText() {
            if (!this.query) return '';
            return this.results.length
                ? `Rasta: ${this.results.length}`
                : 'Giesmių nerasta';
        },
    },
    watch: {
        authorRole() {
            // A role that hides the picked author drops the pick, so it can't
            // come back unasked when the role changes again
            if (this.selectedAuthor && !this.selectedAuthorSongs.length) {
                this.selectedAuthor = '';
                this.authorListScroll = 0;
            }
        },
        // The prop only follows the search route, so opening a song from
        // the results no longer re-runs the whole search in the background.
        query(value) {
            // Navigation from elsewhere (the navbar link, a pasted URL)
            // replaces the box; our own route updates leave typing alone
            if (value !== this.sentQuery && value !== this.draft.trim()) {
                this.draft = value;
            }
            this.sentQuery = null;
            this.searchSongs();
        },
        draft(value) {
            const query = value.trim();
            if (query === this.query) {
                this.updateSearchUri.cancel();
            } else if (query) {
                this.updateSearchUri(query);
            } else {
                // Clearing empties the results straight away
                this.updateSearchUri.cancel();
                this.replaceSearchUri('');
            }
        },
    },
    created() {
        this.updateSearchUri = debounce(this.replaceSearchUri, 300);
        this.searchSongs();
        window.addEventListener(DATA_UPDATED_EVENT, this.searchSongs);
    },
    unmounted() {
        window.removeEventListener(DATA_UPDATED_EVENT, this.searchSongs);
    },
    activated() {
        // A pending update cancelled on the way out leaves the box ahead
        if (this.draft.trim() !== this.query) this.draft = this.query;
        // The database may have been refreshed while this view was cached
        if (this.searchedAt !== localStorage.getItem('lastInstall')) {
            this.searchSongs();
        }
    },
    deactivated() {
        // A keystroke just before leaving must not pull the user back here
        this.updateSearchUri.cancel();
    },
    methods: {
        replaceSearchUri(query) {
            if (this.$route.name !== 'search') return;

            this.sentQuery = query;
            // Replace while typing so history is not spammed per keystroke
            this.$router.replace(
                query ? { name: 'search', params: { query } } : { name: 'search' },
            );
        },
        toggleBrowseTab(id) {
            this.browseTab = this.browseTab === id ? '' : id;
        },
        toggleKey(key) {
            this.selectedKey = this.selectedKey === key ? '' : key;
        },
        roleText(roles) {
            return (roles || [])
                .map(role => ROLE_NAMES[role])
                .filter(Boolean)
                .join(', ');
        },
        toggleAuthor(name) {
            this.selectedAuthor = this.selectedAuthor === name ? '' : name;
            if (!this.selectedAuthor) return;
            this.authorListScroll = window.scrollY;
            // The long list folds away; bring the picked author's songs into view
            this.$nextTick(() => {
                const element = this.$refs.authorSongs;
                if (element && element.getBoundingClientRect().top < 0) {
                    element.scrollIntoView({ block: 'start' });
                }
                // The clicked button is gone; keep keyboard focus nearby
                this.$refs.authorBack?.focus({ preventScroll: true });
            });
        },
        backToAuthors() {
            const name = this.selectedAuthor;
            this.selectedAuthor = '';
            // Back to the same place in the list, so no scrolling through it again
            this.$nextTick(() => {
                window.scrollTo(0, this.authorListScroll);
                [...this.$el.querySelectorAll('.search-browse__author')]
                    .find(button => button.dataset.author === name)
                    ?.focus({ preventScroll: true });
            });
        },
        loadAllSongs() {
            this.$songs
                .toArray()
                .then(songs => {
                    this.allSongs = (songs || []).sort((left, right) =>
                        SONG_COLLATOR.compare(String(left.songId), String(right.songId)),
                    );
                })
                .catch(error => console.error(error));
        },
        searchSongs() {
            this.loadAllSongs();
            this.searchedAt = localStorage.getItem('lastInstall');
            const search = (this.query || '').trim();
            const requestId = ++this.searchRequestId;
            if (!search) {
                this.results = [];
                return;
            }

            this.$songs
                .toArray()
                .then(songs => {
                    if (requestId !== this.searchRequestId) return;
                    this.results = createSongSearchResults(
                        songs || [],
                        search,
                        300,
                    );
                })
                .catch(error => {
                    if (requestId === this.searchRequestId) this.results = [];
                    console.error(error);
                });
        },
    },
};
</script>

<style lang="scss">
.search-browse {
    display: grid;
    gap: 14px;
    margin-top: 6px;

    &__tabs {
        display: flex;
        gap: 6px;
    }

    &__tab {
        padding: 7px 14px;
        border: 1px solid var(--app-border);
        border-radius: 999px;
        color: var(--app-text);
        background: var(--app-surface);
        font: inherit;
        font-weight: 650;
        cursor: pointer;

        &.is-active {
            border-color: var(--app-accent);
            color: var(--app-accent-strong);
            background: var(--app-accent-soft);
        }
    }

    &__roles {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    &__tab--small {
        padding: 5px 11px;
        font-size: 13px;
        font-weight: 600;
    }

    &__author-name {
        display: flex;
        flex-direction: column;
        gap: 1px;
        min-width: 0;
    }

    &__note {
        margin: 0 4px;
        color: var(--app-muted);
        font-size: 13px;
    }

    &__chips {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(104px, 1fr));
        gap: 8px;
    }

    &__chip,
    &__author {
        display: flex;
        border: 1px solid var(--app-border);
        border-radius: 10px;
        color: var(--app-text);
        background: var(--app-surface);
        font: inherit;
        text-align: left;
        cursor: pointer;

        small {
            color: var(--app-muted);
            font-variant-numeric: tabular-nums;
        }

        &.is-active {
            border-color: var(--app-accent);
            background: var(--app-accent-soft);
        }
    }

    &__chip {
        flex-direction: column;
        gap: 2px;
        padding: 9px 11px;

        strong {
            font-size: 15px;
        }
    }

    &__filter {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid var(--app-border);
        border-radius: 10px;
        color: var(--app-text);
        background: var(--app-surface);
        font: inherit;
    }

    &__authors {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 6px;
    }

    &__picked {
        scroll-margin-top: 12px;
    }

    &__back {
        margin: 0 0 10px;
        padding: 5px 11px;
        border: 1px solid var(--app-border);
        border-radius: 999px;
        color: var(--app-text);
        background: var(--app-surface);
        font: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    &__author {
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 11px;
    }
}

.search-page {
    &__count {
        margin: -5px 4px 12px;
        color: var(--app-muted);
        font-size: 13px;
    }

    &__hint {
        display: grid;
        min-height: 190px;
        place-items: center;
        padding: 24px;
        color: var(--app-muted);
        text-align: center;

        span {
            display: block;
            margin-bottom: 8px;
            color: var(--app-accent-strong);
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 42px;
        }

        p {
            margin: 0;
        }
    }
}

.search-results {
    display: grid;
    gap: 22px;

    &__group {
        min-width: 0;
    }

    &__heading {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 4px 9px;
        color: var(--app-text);
        font-size: 15px;
        font-weight: 750;

        span {
            display: inline-flex;
            min-width: 24px;
            height: 24px;
            align-items: center;
            justify-content: center;
            padding: 0 7px;
            border-radius: 999px;
            color: var(--app-accent-strong);
            background: var(--app-accent-soft);
            font-size: 12px;
            font-variant-numeric: tabular-nums;
        }
    }
}
</style>
