<template>
    <div class="list">
        <!-- Keyed by songId: a data update re-creates the rows with new ids -->
        <article
            v-for="song in songs"
            :id="`song-${song.songId}`"
            :key="song.songId"
            class="element"
        >
            <router-link class="element__main" :to="`/song/${song.songId}`">
                <span class="element__number">
                    <template
                        v-for="(segment, index) in numberSegments(song)"
                        :key="`number-${index}`"
                    >
                        <mark v-if="segment.highlighted">{{ segment.text }}</mark>
                        <span v-else>{{ segment.text }}</span>
                    </template>
                </span>

                <div class="element__copy">
                    <p class="element__title">
                        <template
                            v-for="(segment, index) in titleSegments(song)"
                            :key="`title-${index}`"
                        >
                            <mark v-if="segment.highlighted">{{ segment.text }}</mark>
                            <span v-else>{{ segment.text }}</span>
                        </template>
                    </p>
                    <p
                        v-if="excerptSegments(song).length"
                        class="element__excerpt"
                    >
                        <template
                            v-for="(segment, index) in excerptSegments(song)"
                            :key="`excerpt-${index}`"
                        >
                            <mark v-if="segment.highlighted">{{ segment.text }}</mark>
                            <span v-else>{{ segment.text }}</span>
                        </template>
                    </p>
                </div>
            </router-link>

            <div class="icons">
                <router-link
                    v-for="type in orderedTypes(song)"
                    :key="type"
                    class="icons__choice"
                    :to="{
                        name: 'single',
                        params: { songId: song.songId },
                        query: { audio: type },
                    }"
                    :aria-label="`Atidaryti giesmę ${song.songId} su įrašu ${type}`"
                    :title="`Atidaryti su įrašu: ${type}`"
                >
                    <song-icon :name="type" />
                </router-link>
            </div>
        </article>
    </div>
</template>

<script>
import SongIcon from './SongIcon.vue';

export default {
    name: 'List',
    components: {
        SongIcon,
    },
    props: {
        songs: {
            type: Array,
            required: true,
        },
        searchMatches: {
            type: Object,
            default: () => ({}),
        },
    },
    watch: {
        songs() {
            this.tryScrollToLast();
        },
    },
    mounted() {
        this.tryScrollToLast();
    },
    activated() {
        this.tryScrollToLast();
    },
    methods: {
        // The sync recording (the default one) goes last, at the right end
        orderedTypes(song) {
            const lists = Array.isArray(song?.lists) ? song.lists : [];
            return [
                ...lists.filter(type => type !== 'piano-natos'),
                ...lists.filter(type => type === 'piano-natos'),
            ];
        },
        matchFor(song) {
            return this.searchMatches[String(song?.songId || '')] || null;
        },
        numberSegments(song) {
            const segments = this.matchFor(song)?.numberSegments;
            return Array.isArray(segments) && segments.length
                ? segments
                : [{ text: String(song?.songId || ''), highlighted: false }];
        },
        titleSegments(song) {
            const segments = this.matchFor(song)?.titleSegments;
            const title = Array.isArray(song?.title)
                ? song.title.filter(Boolean).join(' ')
                : String(song?.title || '');
            return Array.isArray(segments) && segments.length
                ? segments
                : [{ text: title, highlighted: false }];
        },
        excerptSegments(song) {
            const segments = this.matchFor(song)?.excerptSegments;
            return Array.isArray(segments) ? segments : [];
        },
        // When returning from a song view, centre the list on that song
        tryScrollToLast() {
            const target = window.__scrollToSong;
            if (!target) return;

            this.$nextTick(() => {
                const element = document.getElementById(`song-${target}`);
                if (element) {
                    element.scrollIntoView({ block: 'center' });
                    window.__scrollToSong = null;
                }
            });
        },
    },
};
</script>

<style lang="scss">
.list {
    display: grid;
    gap: 10px;
}

.element {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    min-height: 66px;
    overflow: hidden;
    border: 1px solid var(--app-border);
    border-radius: 16px;
    background: var(--app-surface);
    box-shadow: var(--app-shadow-small);
    font-size: 16px;
    line-height: 1.45;
    transition: border-color 0.18s ease, box-shadow 0.18s ease,
        transform 0.18s ease;

    &__main {
        display: grid;
        grid-template-columns: 74px minmax(0, 1fr);
        align-items: center;
        align-self: stretch;
        color: var(--app-text);
        text-decoration: none;
    }

    // The number fills the card's whole left edge as one tinted block
    // (the card's rounded corners and overflow clip it)
    &__number {
        display: flex;
        align-self: stretch;
        align-items: center;
        justify-content: center;
        margin: 7px 0 7px 7px;
        padding: 0 2px;
        border-radius: 11px;
        border-right: 1px solid var(--app-border);
        border-radius: 0;
        color: var(--app-accent-strong);
        font-family: Georgia, 'Times New Roman', serif;
        font-size: 20px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    &__copy {
        min-width: 0;
        padding: 12px 8px 12px 14px;
    }

    &__title {
        min-width: 0;
        margin: 0;
        font-weight: 650;
    }

    &__excerpt {
        margin: 4px 0 0;
        color: var(--app-muted);
        font-size: 13px;
        line-height: 1.45;
    }

    mark {
        padding: 0 0.08em;
        border-radius: 3px;
        color: inherit;
        background: color-mix(in srgb, var(--app-accent) 34%, transparent);
        box-decoration-break: clone;
        -webkit-box-decoration-break: clone;
    }

    &:hover {
        border-color: color-mix(in srgb, var(--app-accent) 45%, transparent);
        background: var(--app-surface);
        box-shadow: 0 10px 26px rgba(47, 38, 26, 0.12);
        transform: translateY(-1px);
    }
}

.icons {
    display: flex;
    align-items: center;
    gap: 3px;
    padding-right: 12px;

    &__choice {
        display: grid;
        width: 36px;
        height: 36px;
        place-items: center;
        border-radius: 10px;
        color: var(--app-text);
        text-decoration: none;

        &:hover {
            color: var(--app-accent-strong);
            background: var(--app-accent-soft);
        }
    }
}

.icon-audio {
    width: 27px;
    height: 27px;
    stroke-width: 0;
    stroke: currentColor;
    fill: currentColor;
    margin: 0;
}

.icon-audio--img {
    width: 27px;
    height: 27px;
    object-fit: contain;
}

.icon-audio--letter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 27px;
    height: 27px;
    padding: 0;
    margin: 0;
    border-radius: 50%;
    color: var(--app-accent-strong);
    background: var(--app-accent-soft);
    font-size: 12px;
    font-weight: bold;
}

@media (max-width: 480px) {
    .element {
        grid-template-columns: minmax(0, 1fr) auto;
        min-height: 62px;
        border-radius: 14px;

        &__main {
            grid-template-columns: 68px minmax(0, 1fr);
        }

        &__number {
            font-size: 18px;
        }

        &__copy {
            padding-top: 10px;
            padding-bottom: 10px;
            padding-left: 12px;
        }

        &__title {
            font-size: 15px;
        }

        &__excerpt {
            font-size: 12px;
        }
    }

    .icons {
        gap: 1px;
        padding-right: 8px;

        &__choice {
            width: 34px;
            height: 34px;
        }
    }

    .icon-audio,
    .icon-audio--img,
    .icon-audio--letter {
        width: 24px;
        height: 24px;
    }
}
</style>
