<!-- eslint-disable vue/no-v-html -->
<template>
    <div v-if="song" class="song">
        <header class="song-topbar">
            <router-link to="/" class="song-topbar__back">
                <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                <span>Visos giesmės</span>
            </router-link>

            <div class="song-topbar__actions">
                <button
                    class="song-topbar__icon-button song__favorite-button"
                    :class="{ 'is-active': song.favorited }"
                    :aria-label="song.favorited ? 'Pašalinti iš išsaugotų' : 'Išsaugoti giesmę'"
                    :title="song.favorited ? 'Išsaugota' : 'Išsaugoti'"
                    @click="toggleFavorite"
                >
                    <svg class="icon">
                        <use v-if="song.favorited" href="#icon-star-full"></use>
                        <use v-else href="#icon-star-empty"></use>
                    </svg>
                </button>

                <button
                    class="song-topbar__icon-button song__theme-button"
                    :aria-label="isDark ? 'Įjungti šviesią temą' : 'Įjungti tamsią temą'"
                    :title="isDark ? 'Šviesi tema' : 'Tamsi tema'"
                    @click="toggleTheme"
                >
                    <span aria-hidden="true">{{ isDark ? '☀' : '☾' }}</span>
                </button>
            </div>
        </header>

        <section class="song-heading" aria-labelledby="song-title">
            <div class="song-heading__number-row">
                <button
                    class="song-heading__navigation song-heading__navigation--previous"
                    :disabled="!previousSongId"
                    :aria-label="previousSongId ? `Ankstesnė giesmė ${previousSongId}` : 'Ankstesnės giesmės nėra'"
                    @click="onNavigationClick(previousSongId)"
                    @pointerdown="onNavigationPointerDown(-1, $event)"
                    @pointerup="onNavigationPointerEnd"
                    @pointercancel="onNavigationPointerEnd"
                    @lostpointercapture="onNavigationPointerEnd"
                    @contextmenu.prevent
                >
                    <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    <strong>{{ previousSongId || '—' }}</strong>
                </button>

                <label class="song-heading__number">
                    <span class="song-heading__number-label">Giesmė</span>
                    <input
                        class="song-heading__number-value"
                        type="text"
                        inputmode="decimal"
                        enterkeyhint="go"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        pattern="[0-9Aa., ]*"
                        :maxlength="songNumberMaxLength"
                        :value="songNumberInput"
                        :title="songNumberInputTitle"
                        aria-label="Giesmės numeris; taškas arba kablelis reiškia A"
                        @focus="onSongNumberFocus"
                        @input="onSongNumberInput"
                        @blur="finishSongNumberInput"
                        @keydown.enter.prevent="blurSongNumberInput"
                        @keydown.esc.prevent="cancelSongNumberInput"
                    />
                </label>

                <button
                    class="song-heading__navigation song-heading__navigation--next"
                    :disabled="!nextSongId"
                    :aria-label="nextSongId ? `Kita giesmė ${nextSongId}` : 'Kitos giesmės nėra'"
                    @click="onNavigationClick(nextSongId)"
                    @pointerdown="onNavigationPointerDown(1, $event)"
                    @pointerup="onNavigationPointerEnd"
                    @pointercancel="onNavigationPointerEnd"
                    @lostpointercapture="onNavigationPointerEnd"
                    @contextmenu.prevent
                >
                    <strong>{{ nextSongId || '—' }}</strong>
                    <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </button>
            </div>
            <h1 id="song-title" ref="songTitle">{{ song.title }}</h1>
            <p
                ref="songVerse"
                class="song-heading__verse"
                :aria-hidden="song.verse ? undefined : 'true'"
            >
                <em>{{ song.verse || '\u00a0' }}</em>
            </p>
        </section>

        <div
            class="song-action-row"
            :class="{
                'song-action-row--audio-only': !sourceSlides.length,
            }"
        >
            <section
                ref="audioPanel"
                class="song-audio song-panel"
                :class="{ 'song-audio--empty': !audioTypes.length, 'is-menu-open': audioMenuOpen }"
                aria-labelledby="song-audio-title"
            >
                <div class="song-audio__header">
                    <div class="song-audio__selector">
                        <span id="song-audio-title" class="visually-hidden">Garso įrašas</span>
                        <strong class="song-audio__current">
                            <span>{{ audioTypes.length ? audioTypeLabel(selectedAudioType) : 'Garso įrašų nėra' }}</span>
                            <em v-if="syncTypes.includes(selectedAudioType)" class="song-audio__sync-badge">sinchronizuotas</em>
                        </strong>
                    </div>
                    <div
                        v-if="audioTypes.length > 1"
                        class="song-audio__types"
                        role="group"
                        aria-label="Garso įrašo versija"
                    >
                        <button
                            v-for="type in orderedAudioTypes"
                            :key="type"
                            type="button"
                            class="song-audio__type"
                            :class="{
                                'is-selected': selectedAudioType === type,
                                'is-singalong': syncTypes.includes(type),
                            }"
                            :aria-pressed="selectedAudioType === type"
                            :aria-label="`Pasirinkti: ${audioOptionLabel(type)}`"
                            :title="audioOptionLabel(type)"
                            @click="pickAudioType(type)"
                        >
                            <span class="song-audio__type-icon" aria-hidden="true">
                                <song-icon :name="type" />
                            </span>
                            <span
                                v-if="syncTypes.includes(type)"
                                class="song-audio__singalong-badge"
                                aria-hidden="true"
                                >Aa</span
                            >
                        </button>
                    </div>
                    <div
                        v-else-if="audioTypes.length === 1"
                        class="song-audio__type song-audio__type--single is-selected"
                        :class="{ 'is-singalong': syncTypes.includes(audioTypes[0]) }"
                        role="img"
                        :aria-label="audioOptionLabel(audioTypes[0])"
                        :title="audioOptionLabel(audioTypes[0])"
                    >
                        <span class="song-audio__type-icon" aria-hidden="true">
                            <song-icon :name="audioTypes[0]" />
                        </span>
                        <span
                            v-if="syncTypes.includes(audioTypes[0])"
                            class="song-audio__singalong-badge"
                            aria-hidden="true"
                            >Aa</span
                        >
                    </div>
                </div>

                <audio
                    v-if="audioTypes.length"
                    ref="audioElement"
                    :key="`${selectedAudioType}-${song.songId}`"
                    class="song-audio__element"
                    :src="selectedAudioUrl"
                    preload="metadata"
                    @loadedmetadata="syncAudioMetadata"
                    @durationchange="syncAudioMetadata"
                    @timeupdate="syncAudioTime"
                    @play="audioPlaying = true"
                    @pause="audioPlaying = false"
                    @ended="onAudioEnded"
                ></audio>

                <div class="song-audio__controls">
                    <button
                        type="button"
                        class="song-audio__play"
                        :disabled="!audioTypes.length"
                        :aria-label="audioPlaying ? 'Pristabdyti įrašą' : 'Paleisti įrašą'"
                        :title="audioPlaying ? 'Pristabdyti' : 'Klausyti'"
                        @click="toggleAudio"
                    >
                        <svg class="song-audio__play-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <path v-if="audioPlaying" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" />
                            <path v-else d="M8 5.2v13.6a.8.8 0 0 0 1.2.7l10.6-6.8a.8.8 0 0 0 0-1.4L9.2 4.5A.8.8 0 0 0 8 5.2Z" />
                        </svg>
                    </button>
                    <div class="song-audio__timeline">
                        <input
                            class="song-audio__progress song-seek"
                            type="range"
                            :style="{ '--progress': audioProgress }"
                            min="0"
                            :max="audioDuration || 0"
                            step="0.1"
                            :value="audioCurrentTime"
                            :disabled="!audioDuration"
                            aria-label="Įrašo pozicija"
                            @input="seekAudio"
                        />
                        <div class="song-audio__times" aria-hidden="true">
                            <span class="song-audio__time">{{ formatMediaTime(audioCurrentTime) }}</span>
                            <span class="song-audio__time">{{ formatMediaTime(audioDuration) }}</span>
                        </div>
                        <!-- What is being sung now, also here when the lyrics are scrolled away below -->
                        <p v-if="lyricSync && currentSectionName" class="song-audio__sung">
                            <strong>{{ currentSectionName }}</strong>
                            <span v-if="sungLineText"> · {{ sungLineText }}</span>
                        </p>
                    </div>
                    <div
                        ref="volumeControl"
                        class="song-audio__volume"
                        :class="{ 'is-open': volumeControlOpen }"
                        @keydown.esc.stop.prevent="volumeControlOpen = false"
                    >
                        <button
                            type="button"
                            class="song-audio__volume-toggle"
                            :disabled="!audioTypes.length"
                            :aria-expanded="volumeControlOpen"
                            aria-label="Keisti garsumą"
                            title="Garsumas"
                            @click="toggleVolumeControl"
                        >
                            <svg
                                class="song-ui-icon"
                                aria-hidden="true"
                                viewBox="0 0 24 24"
                            >
                                <path d="M11 5 6.5 9H3v6h3.5L11 19Z" />
                                <path
                                    v-if="audioVolume > 0"
                                    d="M15 9.5a4 4 0 0 1 0 5M17.5 7a7.5 7.5 0 0 1 0 10"
                                />
                                <path v-else d="m15 9 6 6m0-6-6 6" />
                            </svg>
                        </button>
                        <div
                            v-if="volumeControlOpen"
                            class="song-audio__volume-popover"
                        >
                            <input
                                ref="volumeSlider"
                                type="range"
                                min="0"
                                max="1"
                                step="0.05"
                                :value="audioVolume"
                                :disabled="!audioTypes.length"
                                aria-label="Garsumas"
                                @input="setAudioVolume"
                            />
                        </div>
                    </div>
                    <button
                        type="button"
                        class="song-audio__mute"
                        :disabled="!audioTypes.length"
                        :aria-pressed="audioVolume === 0"
                        :aria-label="
                            audioVolume === 0
                                ? 'Įjungti garsą'
                                : 'Išjungti garsą'
                        "
                        :title="
                            audioVolume === 0
                                ? 'Įjungti garsą'
                                : 'Išjungti garsą'
                        "
                        @click="toggleAudioMute"
                    >
                        <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                            <path d="M11 5 6.5 9H3v6h3.5L11 19Z" />
                            <path
                                v-if="audioVolume > 0"
                                d="M15 9.5a4 4 0 0 1 0 5M17.5 7a7.5 7.5 0 0 1 0 10"
                            />
                            <path v-else d="m15 9 6 6m0-6-6 6" />
                        </svg>
                    </button>
                    <div
                        ref="audioMenu"
                        class="song-audio__more"
                        @keydown.esc.stop.prevent="closeAudioMenu"
                    >
                        <button
                            type="button"
                            class="song-audio__more-toggle"
                            :disabled="!audioTypes.length"
                            :aria-expanded="audioMenuOpen"
                            aria-haspopup="dialog"
                            aria-label="Daugiau įrašo nustatymų"
                            title="Daugiau"
                            @click="toggleAudioMenu"
                        >
                            <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                                <circle cx="12" cy="5.5" r="1.6" />
                                <circle cx="12" cy="12" r="1.6" />
                                <circle cx="12" cy="18.5" r="1.6" />
                            </svg>
                        </button>
                        <div v-if="audioMenuOpen" class="song-audio__menu" role="dialog" aria-label="Įrašo nustatymai">
                            <a
                                ref="audioMenuFirst"
                                class="song-audio__menu-item"
                                :href="selectedAudioUrl"
                                :download="audioDownloadName"
                                :target="audioSameOrigin ? undefined : '_blank'"
                                :rel="audioSameOrigin ? undefined : 'noopener'"
                                @click="audioMenuOpen = false"
                            >
                                <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M12 4v11m-5-5 5 5 5-5M5 20h14" />
                                </svg>
                                <span>Atsisiųsti įrašą</span>
                            </a>
                            <div class="song-audio__menu-item song-audio__speed-row">
                                <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M4 17a8 8 0 1 1 16 0M12 17l4-5" />
                                </svg>
                                <span>Greitis</span>
                                <div class="song-audio__stepper" role="group" aria-label="Greitis">
                                    <button
                                        type="button"
                                        aria-label="Lėčiau"
                                        :disabled="audioRate <= audioRateMin"
                                        @click="stepAudioRate(-1)"
                                    >−</button>
                                    <input
                                        class="song-audio__rate"
                                        type="text"
                                        inputmode="decimal"
                                        maxlength="6"
                                        autocomplete="off"
                                        spellcheck="false"
                                        :value="formatRate(audioRate)"
                                        :aria-label="`Greitis, nuo ${formatRate(audioRateMin)} iki ${formatRate(audioRateMax)}`"
                                        title="Įrašykite greitį, pvz. 0,85"
                                        @focus="$event.target.select()"
                                        @keydown.enter.prevent="commitRateInput"
                                        @keydown.esc="$event.target.value = formatRate(audioRate)"
                                        @blur="commitRateInput"
                                    />
                                    <button
                                        type="button"
                                        aria-label="Greičiau"
                                        :disabled="audioRate >= audioRateMax"
                                        @click="stepAudioRate(1)"
                                    >+</button>
                                </div>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                class="song-audio__menu-item"
                                :aria-checked="audioLoop"
                                @click="audioLoop = !audioLoop"
                            >
                                <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                                    <path d="M17 3l3 3-3 3M4 11V9a3 3 0 0 1 3-3h13M7 21l-3-3 3-3m13-2v2a3 3 0 0 1-3 3H4" />
                                </svg>
                                <span>Kartoti</span>
                                <span class="song-audio__switch" aria-hidden="true"></span>
                            </button>
                            <button
                                v-if="verseSections.length > 1"
                                type="button"
                                role="switch"
                                class="song-audio__menu-item"
                                :aria-checked="showVerseButtons"
                                @click="toggleVerseButtons"
                            >
                                <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                                    <rect x="3" y="7" width="5" height="10" rx="1.5" />
                                    <rect x="9.5" y="7" width="5" height="10" rx="1.5" />
                                    <rect x="16" y="7" width="5" height="10" rx="1.5" />
                                </svg>
                                <span>Posmų mygtukai</span>
                                <span class="song-audio__switch" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="showVerseButtons && verseSections.length > 1"
                    class="song-audio__verses"
                    role="group"
                    aria-label="Pereiti į posmą"
                >
                    <span class="song-audio__verses-label" aria-hidden="true">Posmas</span>
                    <button
                        v-for="section in verseSections"
                        :key="section.verse"
                        type="button"
                        class="song-audio__verse"
                        :class="{ 'is-current': currentVerse === section.verse }"
                        :aria-current="currentVerse === section.verse ? 'true' : undefined"
                        :aria-label="`${section.verse} posmas`"
                        @click="goToVerse(section)"
                    >
                        {{ section.verse }}
                    </button>
                </div>
            </section>

            <section
                v-if="sourceSlides.length"
                class="song-switcher"
                aria-label="Skaidrių veiksmai"
            >
                <button
                    class="song__slideshow-button song-switcher__slideshow"
                    aria-label="Rodyti skaidres"
                    title="Skaidrės"
                    @click="openSlideshow"
                >
                    <svg class="song-ui-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="13" rx="2" />
                        <path d="M8 21h8M12 17v4M7 8h10M7 12h7" />
                    </svg>
                    <span>Skaidrės</span>
                </button>
            </section>
        </div>

        <article class="song-lyrics song-panel" aria-labelledby="song-lyrics-title">
            <Teleport to="body">
            <div
                v-if="lyricSync && playerOffscreen"
                class="song-mini-player"
                role="region"
                aria-label="Grotuvas"
            >
                <button
                    type="button"
                    class="song-mini-player__play"
                    :aria-label="audioPlaying ? 'Pristabdyti įrašą' : 'Paleisti įrašą'"
                    @click="toggleAudio"
                >
                    <svg class="song-audio__play-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path v-if="audioPlaying" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" />
                        <path v-else d="M8 5.2v13.6a.8.8 0 0 0 1.2.7l10.6-6.8a.8.8 0 0 0 0-1.4L9.2 4.5A.8.8 0 0 0 8 5.2Z" />
                    </svg>
                </button>
                <div class="song-mini-player__info">
                    <strong>{{ song.songId }} · {{ currentSectionName || song.title }}</strong>
                    <span v-if="sungLineText" class="song-mini-player__words">{{ sungLineText }}</span>
                    <input
                        class="song-seek"
                        type="range"
                        :style="{ '--progress': audioProgress }"
                        min="0"
                        :max="audioDuration || 0"
                        step="0.1"
                        :value="audioCurrentTime"
                        :disabled="!audioDuration"
                        aria-label="Įrašo pozicija"
                        @input="seekAudio"
                    />
                </div>
                <span class="song-mini-player__time">
                    {{ formatMediaTime(audioCurrentTime) }} / {{ formatMediaTime(audioDuration) }}
                </span>
            </div>
            <button
                v-if="lyricSync && audioPlaying && !followingLyrics && sungLineOffscreen"
                type="button"
                class="song-lyrics__back"
                :class="{ 'is-raised': playerOffscreen }"
                @click="resumeFollowing"
            >
                ↓ Grįžti prie giedamos vietos
            </button>
            </Teleport>
            <header class="song-lyrics__header">
                <h2 v-if="!imageUrls.length" id="song-lyrics-title">Giesmės žodžiai</h2>
                <div
                    v-else
                    id="song-lyrics-title"
                    class="song-lyrics__tabs"
                    role="tablist"
                    aria-label="Rodyti"
                >
                    <button
                        type="button"
                        role="tab"
                        :class="{ 'is-selected': syncView === 'text' }"
                        :aria-selected="syncView === 'text'"
                        @click="syncView = 'text'"
                    >
                        Giesmės žodžiai
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :class="{ 'is-selected': syncView === 'sheet' }"
                        :aria-selected="syncView === 'sheet'"
                        @click="syncView = 'sheet'"
                    >
                        Natos
                    </button>
                </div>
                <button
                    v-if="syncTypes.length"
                    type="button"
                    class="song-lyrics__follow"
                    :class="{ 'is-on': lyricSync, 'is-unmapped': !syncMappedInView }"
                    role="switch"
                    :aria-checked="Boolean(lyricSync)"
                    :title="syncMappedInView
                        ? 'Tekste rodoma, kurį žodį dabar giedoti'
                        : 'Šių natų sinchronizuoti dar negalima – žiūrėkite tekste'"
                    @click="toggleSingAlong"
                >
                    <span class="song-lyrics__follow-track" aria-hidden="true"></span>
                    <span>Sinchronizuoti</span>
                </button>
                <div
                    v-if="!showSheetSync"
                    class="song-lyrics__text-size"
                    aria-label="Teksto dydis"
                >
                    <button
                        type="button"
                        aria-label="Mažinti giesmės tekstą"
                        @click="adjustFontSize(-2)"
                    >
                        A−
                    </button>
                    <span>{{ fontSizePercent }}%</span>
                    <button
                        type="button"
                        aria-label="Didinti giesmės tekstą"
                        @click="adjustFontSize(2)"
                    >
                        A+
                    </button>
                </div>
            </header>

            <div
                v-if="showSheetSync"
                ref="lyricsBody"
                class="song-sync-sheet"
                :class="{ 'song-image--svg': imageType === 'svg' }"
            >
                <div class="song-sync-sheet__toolbar">
                    <div
                        v-if="availableNoteFormats.length > 1"
                        class="image-format-container"
                        aria-label="Natų formatas"
                    >
                        <button
                            v-for="format in availableNoteFormats"
                            :key="format"
                            type="button"
                            :class="['image-format-button', { selected: imageType === format }]"
                            @click="selectNoteFormat(format)"
                        >
                            {{ noteFormatLabel(format) }}
                        </button>
                    </div>
                    <strong v-else class="song-notes__single-format">
                        {{ noteFormatLabel(availableNoteFormats[0]) }}
                    </strong>
                    <span class="song-sync-sheet__status" :class="{ 'is-on': lyricSync && lyricSync.sheet }">
                        {{ sheetSyncStatus }}
                    </span>
                    <button
                        type="button"
                        class="song-sync-sheet__fullscreen"
                        aria-label="Padidinti natas ir atidaryti per visą ekraną"
                        title="Padidinti natas"
                        @click="openNotesFullscreen"
                    >
                        ⛶
                    </button>
                </div>
                <div
                    v-for="(url, index) in imageUrls"
                    :key="url"
                    class="song-sync-sheet__page"
                    @click="seekToSheet($event, notePageIndexes[index])"
                >
                    <div v-if="!imageLoaded[index]" class="image-loader"></div>
                    <img
                        v-if="!imageErrored[index]"
                        :src="url"
                        :alt="`Giesmės ${song.songId} natų ${index + 1} puslapis`"
                        draggable="false"
                        @load="imageLoaded[index] = true"
                        @error="onImageError(index)"
                    />
                    <template
                        v-if="sheetPosition && sheetPosition.page === notePageIndexes[index]"
                    >
                        <div class="song-sync-sheet__system" :style="sheetSystemStyle">
                            <span class="song-sync-sheet__label">{{ sheetPosition.section }}</span>
                        </div>
                        <!-- not animated: following scrolls to where the line is going -->
                        <div class="song-sync-sheet__target" :style="sheetSystemStyle"></div>
                        <div class="song-sync-sheet__bar" :style="sheetBarStyle"></div>
                    </template>
                </div>
            </div>
            <div
                v-else
                ref="lyricsBody"
                class="song__body"
                :class="{ 'is-synced': lyricSync }"
                :style="fontSizeStyle"
            >
                <section
                    v-for="(block, index) in readingBlocks"
                    :key="`${block.isChorus ? 'chorus' : 'verse'}-${index}`"
                    :class="[
                        block.isChorus ? 'song-chorus' : 'song-stanza',
                        { 'is-singing': sungLine && sungLine.block === index },
                    ]"
                >
                    <span v-if="block.isChorus" class="song-chorus__label">Priegiesmis</span>
                    <span v-else class="song-stanza__number">{{ block.number }}.</span>
                    <div :class="block.isChorus ? 'song-chorus__text' : 'song-stanza__text'">
                        <span
                            v-for="(line, lineIndex) in block.text.split('\n')"
                            :key="lineIndex"
                            class="song-line"
                            :class="{ 'is-sung': isSungLine(index, lineIndex) }"
                            @click="seekToLine(index, lineIndex, -1)"
                            ><template v-if="!line">{{ '\u00a0' }}</template
                            ><template v-else
                                ><template
                                    v-for="(part, partIndex) in lineParts(index, lineIndex, line)"
                                    :key="partIndex"
                                    ><span
                                        v-if="part.word >= 0"
                                        class="song-word"
                                        :class="wordClass(index, lineIndex, part.word)"
                                        @click.stop="seekToLine(index, lineIndex, part.word)"
                                        >{{ part.text }}</span
                                    ><template v-else>{{ part.text }}</template></template
                                ></template
                            ></span
                        >
                    </div>
                </section>
            </div>
        </article>

        <section
            v-if="notesNeedAvif"
            class="song-notes song-panel song-notes--unsupported"
        >
            <p>
                Šios giesmės natos yra tik #2 formatu, o ši naršyklė jo nerodo.
                Atnaujinkite naršyklę ar įrenginio sistemą.
            </p>
        </section>

        <section
            v-if="song.copyright"
            class="song-details song-panel"
            aria-labelledby="song-details-title"
        >
            <div class="song-details__icon" aria-hidden="true">i</div>
            <div>
                <h2 id="song-details-title">Apie giesmę</h2>
                <div class="song-details__content" v-html="song.copyright"></div>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div
            v-if="notesFullscreenOpen && imageUrls.length"
            class="notes-viewer"
            :class="{
                'notes-viewer--dark': isDark,
                'notes-viewer--svg': imageType === 'svg',
            }"
            role="dialog"
            aria-modal="true"
            aria-label="Natos per visą ekraną"
        >
            <header class="notes-viewer__header">
                <strong>{{ song.songId }} {{ song.title }}</strong>
                <div class="notes-viewer__toolbar">
                    <div class="notes-viewer__controls">
                        <div
                            v-if="availableNoteFormats.length > 1"
                            class="notes-viewer__formats"
                        >
                            <button
                                v-for="format in availableNoteFormats"
                                :key="format"
                                type="button"
                                :class="{ selected: imageType === format }"
                                @click="selectNoteFormat(format)"
                            >
                                {{ noteFormatLabel(format) }}
                            </button>
                        </div>
                        <div class="notes-viewer__zoom-controls">
                            <button
                                type="button"
                                aria-label="Mažinti natas"
                                @click="adjustNotesZoom(-0.25)"
                            >
                                −
                            </button>
                            <button
                                type="button"
                                class="notes-viewer__zoom"
                                @click="notesZoom = 1"
                            >
                                {{ Math.round(notesZoom * 100) }}%
                            </button>
                            <button
                                type="button"
                                aria-label="Didinti natas"
                                @click="adjustNotesZoom(0.25)"
                            >
                                +
                            </button>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="notes-viewer__close"
                        aria-label="Uždaryti natas"
                        @click="closeNotesFullscreen"
                    >
                        <span aria-hidden="true">←</span>
                        Atgal
                    </button>
                </div>
            </header>

            <div ref="notesViewport" class="notes-viewer__viewport">
                <div class="notes-viewer__pages">
                    <img
                        v-for="(url, index) in imageUrls"
                        :key="url"
                        :src="url"
                        :alt="`Giesmės ${song.songId} natų ${index + 1} puslapis`"
                        :style="notesImageStyle"
                    />
                </div>
            </div>
        </div>
    </Teleport>

    <Teleport to="body">
        <div
            v-if="slideshowOpen"
            ref="slideshow"
            class="lyrics-show"
            :class="{
                'lyrics-show--light': slideshowTheme === 'light',
                'lyrics-show--no-wrap': !slideshowWrapLines,
                'lyrics-show--controller': presenterConnected,
            }"
            :style="slideshowStyle"
            role="dialog"
            aria-modal="true"
            aria-label="Giesmės skaidrės"
        >
            <button
                v-if="!presenterConnected"
                class="lyrics-show__click-zone lyrics-show__click-zone--left"
                :disabled="slideshowSettingsOpen || slideshowIndex === 0"
                tabindex="-1"
                aria-label="Ankstesnė skaidrė"
                @click="previousSlide"
            ></button>
            <button
                v-if="!presenterConnected"
                class="lyrics-show__click-zone lyrics-show__click-zone--right"
                :disabled="
                    slideshowSettingsOpen ||
                    slideshowSlides.length === 0 ||
                    slideshowIndex === slideshowSlides.length - 1
                "
                tabindex="-1"
                aria-label="Kita skaidrė"
                @click="nextSlide"
            ></button>

            <button
                class="lyrics-show__settings-button"
                aria-label="Skaidrių nustatymai"
                title="Skaidrių nustatymai"
                @click.stop="toggleSlideshowSettings"
            >
                &#9881;
            </button>

            <button
                class="lyrics-show__presenter-button"
                :class="{ 'is-active': presenterConnected }"
                :disabled="phoneViewport"
                :aria-label="
                    phoneViewport
                        ? 'Kitas ekranas telefone nepasiekiamas'
                        : presenterConnected
                          ? 'Uždaryti kitą ekraną'
                          : 'Rodyti skaidres kitame ekrane'
                "
                :title="
                    phoneViewport
                        ? 'Telefone ši funkcija nepasiekiama'
                        : presenterConnected
                          ? 'Uždaryti kitą ekraną'
                          : 'Kitas ekranas'
                "
                @click.stop="togglePresenterWindow"
            >
                ▱
            </button>

            <button
                v-if="presenterConnected"
                class="lyrics-show__songs-button"
                aria-label="Atidaryti giesmių galeriją"
                title="Giesmių galerija"
                @click.stop="openSongGallery"
            >
                <span aria-hidden="true">☰</span>
                <span class="lyrics-show__songs-label">Giesmės</span>
            </button>

            <button
                class="lyrics-show__close"
                aria-label="Uždaryti skaidres"
                title="Uždaryti (Esc)"
                @click.stop="requestCloseSlideshow"
            >
                ×
            </button>

            <header class="lyrics-show__header">
                <span>{{ song.songId }} {{ song.title }}</span>
            </header>

            <section class="lyrics-show__stage">
                <div v-if="presenterConnected" class="lyrics-show__overview">
                    <button
                        v-for="(slide, index) in slideshowSlides"
                        :key="`${song.songId}-${index}-${slide.text}`"
                        type="button"
                        ref="slidePreviewButtons"
                        class="lyrics-show__preview"
                        :class="{
                            'is-active': index === slideshowIndex,
                            'is-chorus': slide.isChorus,
                        }"
                        @click="selectSlide(index)"
                    >
                        <strong>{{ presentationSlideTitle(slide, index) }}</strong>
                        <span>{{ slide.text }}</span>
                    </button>
                    <p v-if="slideshowSlides.length === 0" class="lyrics-show__empty">
                        Nustatymuose pasirinkite bent vieną stulpelį.
                    </p>

                    <section
                        v-if="audioTypes.length"
                        class="lyrics-show__audio"
                        aria-label="Giesmės garso įrašas"
                    >
                        <div class="lyrics-show__audio-heading">
                            <div>
                                <small>Garso įrašas</small>
                                <strong>{{ audioTypeLabel(selectedAudioType) }}</strong>
                            </div>
                            <select
                                v-if="audioTypes.length > 1"
                                v-model="selectedAudioType"
                                aria-label="Įrašo versija"
                            >
                                <option
                                    v-for="type in audioTypes"
                                    :key="type"
                                    :value="type"
                                >
                                    {{ audioTypeLabel(type) }}
                                </option>
                            </select>
                        </div>

                        <div class="lyrics-show__audio-controls">
                            <button
                                type="button"
                                class="lyrics-show__audio-play"
                                :aria-label="
                                    audioPlaying
                                        ? 'Pristabdyti įrašą'
                                        : 'Paleisti įrašą'
                                "
                                @click="toggleAudio"
                            >
                                <span aria-hidden="true">
                                    {{ audioPlaying ? '❚❚' : '▶' }}
                                </span>
                                {{ audioPlaying ? 'Pristabdyti' : 'Paleisti' }}
                            </button>
                            <span class="lyrics-show__audio-time">
                                {{ formatMediaTime(audioCurrentTime) }}
                            </span>
                            <input
                                class="lyrics-show__audio-progress"
                                type="range"
                                min="0"
                                :max="audioDuration || 0"
                                step="0.1"
                                :value="audioCurrentTime"
                                :disabled="!audioDuration"
                                aria-label="Įrašo pozicija"
                                @input="seekAudio"
                            />
                            <span class="lyrics-show__audio-time">
                                {{ formatMediaTime(audioDuration) }}
                            </span>
                            <label class="lyrics-show__audio-volume" title="Garsumas">
                                <span aria-hidden="true">♪</span>
                                <input
                                    type="range"
                                    min="0"
                                    max="1"
                                    step="0.05"
                                    :value="audioVolume"
                                    aria-label="Garsumas"
                                    @input="setAudioVolume"
                                />
                            </label>
                        </div>
                    </section>
                </div>
                <div
                    v-else
                    ref="slideshowContent"
                    class="lyrics-show__content"
                    role="main"
                >
                    <span v-if="currentSlide">{{ currentSlideText }}</span>
                    <span v-else class="lyrics-show__empty">
                        Nustatymuose pasirinkite bent vieną stulpelį.
                    </span>
                </div>
            </section>

            <dialog
                v-if="slideshowSettingsOpen"
                ref="slideshowSettingsDialog"
                class="lyrics-show__settings"
                :style="slideshowSettingsStyle"
                aria-label="Skaidrių nustatymai"
                @cancel.prevent="closeSlideshowSettings"
                @click.stop
            >
                <div
                    class="lyrics-show__settings-header"
                    :class="{
                        'lyrics-show__settings-header--dragging':
                            slideshowSettingsDragging,
                    }"
                    @pointerdown="startSlideshowSettingsDrag"
                >
                    <div class="lyrics-show__settings-heading">
                        <span
                            v-if="!phoneViewport"
                            class="lyrics-show__drag-mark"
                            aria-hidden="true"
                        >
                            ⠿
                        </span>
                        <h2>Skaidrių nustatymai</h2>
                    </div>
                    <button
                        type="button"
                        aria-label="Uždaryti nustatymus"
                        @click="closeSlideshowSettings"
                    >
                        ×
                    </button>
                </div>

                <button
                    type="button"
                    class="lyrics-show__defaults-button"
                    @click="resetSlideshowSettings"
                >
                    <span aria-hidden="true">↺</span>
                    Numatytieji nustatymai
                </button>

                <section class="lyrics-show__setting-group">
                    <h3>Vaizdas</h3>
                    <div class="lyrics-show__theme-buttons">
                        <button
                            type="button"
                            :class="{ selected: slideshowTheme === 'dark' }"
                            @click="slideshowTheme = 'dark'"
                        >
                            Tamsus
                        </button>
                        <button
                            type="button"
                            :class="{ selected: slideshowTheme === 'light' }"
                            @click="slideshowTheme = 'light'"
                        >
                            Šviesus
                        </button>
                    </div>
                </section>

                <section class="lyrics-show__setting-group">
                    <div class="lyrics-show__setting-title">
                        <h3>Teksto dydis</h3>
                        <output>
                            {{ fittedSlideshowFontSize }} px
                            <small v-if="fittedSlideshowFontSize !== slideshowFontSize">
                                (norimas {{ slideshowFontSize }})
                            </small>
                        </output>
                    </div>
                    <div class="lyrics-show__font-control">
                        <button
                            type="button"
                            :disabled="slideshowFontSize <= 8"
                            @click="adjustSlideshowFontSize(-4)"
                        >
                            A−
                        </button>
                        <input
                            v-model.number="slideshowFontSize"
                            type="range"
                            min="8"
                            max="320"
                            step="2"
                        />
                        <button
                            type="button"
                            :disabled="slideshowFontSize >= 320"
                            @click="adjustSlideshowFontSize(4)"
                        >
                            A+
                        </button>
                    </div>
                    <p v-if="!slideshowStrictSize">
                        Tai didžiausias norimas dydis. Ilgesnis posmelis
                        automatiškai sumažinamas, kad visas tilptų skaidrėje.
                    </p>
                    <p v-else>
                        Naudojamas tikslus dydis. Netelpančios skaidrės bus
                        pažymėtos žemiau.
                    </p>
                </section>

                <section class="lyrics-show__setting-group">
                    <button
                        type="button"
                        class="lyrics-show__more-button"
                        :aria-expanded="advancedSettingsOpen"
                        @click="advancedSettingsOpen = !advancedSettingsOpen"
                    >
                        <span>Daugiau</span>
                        <span aria-hidden="true">{{ advancedSettingsOpen ? '⌃' : '⌄' }}</span>
                    </button>

                    <div v-if="advancedSettingsOpen" class="lyrics-show__advanced">
                        <label class="lyrics-show__toggle-row">
                            <input v-model="slideshowStrictSize" type="checkbox" />
                            <span>
                                <strong>Naudoti tikslų teksto dydį</strong>
                                <small>Tekstas nebus automatiškai mažinamas.</small>
                            </span>
                        </label>

                        <div class="lyrics-show__advanced-block">
                            <h3>Eilučių laužymas</h3>
                            <div class="lyrics-show__theme-buttons">
                                <button
                                    type="button"
                                    :class="{ selected: slideshowWrapLines }"
                                    @click="slideshowWrapLines = true"
                                >
                                    Laužyti
                                </button>
                                <button
                                    type="button"
                                    :class="{ selected: !slideshowWrapLines }"
                                    @click="slideshowWrapLines = false"
                                >
                                    Nelaužyti
                                </button>
                            </div>
                        </div>

                        <div class="lyrics-show__advanced-block">
                            <div class="lyrics-show__setting-title">
                                <h3>Teksto pozicija</h3>
                                <output>{{ slideshowOffsetX }}, {{ slideshowOffsetY }}</output>
                            </div>
                            <div class="lyrics-show__position-control" aria-label="Teksto pozicija">
                                <button type="button" aria-label="Pakelti tekstą" @click="moveSlideshowText(0, -5)">↑</button>
                                <button type="button" aria-label="Perkelti tekstą į kairę" @click="moveSlideshowText(-5, 0)">←</button>
                                <button type="button" aria-label="Atstatyti teksto poziciją" @click="resetSlideshowPosition">●</button>
                                <button type="button" aria-label="Perkelti tekstą į dešinę" @click="moveSlideshowText(5, 0)">→</button>
                                <button type="button" aria-label="Nuleisti tekstą" @click="moveSlideshowText(0, 5)">↓</button>
                            </div>
                            <p>Vienas paspaudimas perkelia tekstą 5 % ekrano.</p>
                        </div>

                        <div
                            v-if="hasSlideOverflow"
                            class="lyrics-show__overflow-alert"
                            role="alert"
                        >
                            <strong>! {{ slideshowOverflowIndexes.length }} skaidrė(-ės) netelpa.</strong>
                            <span>Prie jų sąraše parodytas šauktukas.</span>
                        </div>
                    </div>
                </section>

                <section class="lyrics-show__setting-group">
                    <div class="lyrics-show__setting-title">
                        <div>
                            <h3>Rodomi stulpeliai</h3>
                            <p>
                                Išjunkite bet kurį konkretų posmą arba priegiesmį
                                galutinėje skaidrių sekoje.
                            </p>
                        </div>
                        <div class="lyrics-show__selection-actions">
                            <button type="button" @click="setAllSlidesEnabled(true)">
                                Visi
                            </button>
                            <button type="button" @click="setAllSlidesEnabled(false)">
                                Nė vieno
                            </button>
                        </div>
                    </div>

                    <div class="lyrics-show__slide-options">
                        <label
                            v-for="(slide, index) in slideshowSequence"
                            :key="index"
                            class="lyrics-show__slide-option"
                            :class="{
                                'lyrics-show__slide-option--chorus': slide.isChorus,
                                'lyrics-show__slide-option--overflow': slideOverflows(index),
                            }"
                        >
                            <template v-if="slideshowOptions[index]">
                                <input
                                    v-model="slideshowOptions[index].enabled"
                                    type="checkbox"
                                />
                                <span>
                                    <strong>{{ slideOptionTitle(slide, index) }}</strong>
                                    <small>{{ slideOptionPreview(slide) }}</small>
                                </span>
                                <strong
                                    v-if="slideOverflows(index)"
                                    class="lyrics-show__overflow-mark"
                                    title="Šis tekstas netelpa su pasirinktais nustatymais"
                                    aria-label="Tekstas netelpa"
                                >
                                    !
                                </strong>
                            </template>
                        </label>
                    </div>
                </section>
            </dialog>

            <aside
                v-if="songGalleryOpen"
                class="lyrics-show__song-gallery"
                aria-label="Giesmių galerija"
                @click.stop
            >
                <div class="lyrics-show__settings-header">
                    <div>
                        <h2>Giesmės</h2>
                        <p>Pasirinkta giesmė iš karto pasirodys kitame ekrane.</p>
                    </div>
                    <button
                        type="button"
                        aria-label="Uždaryti giesmių galeriją"
                        @click="songGalleryOpen = false"
                    >
                        ×
                    </button>
                </div>
                <label class="lyrics-show__song-search">
                    <span>Ieškoti</span>
                    <input
                        v-model.trim="songSearch"
                        type="search"
                        placeholder="Numeris arba pavadinimas"
                        autocomplete="off"
                    />
                </label>
                <div class="lyrics-show__song-list">
                    <button
                        v-for="catalogSong in filteredSongCatalog"
                        :key="catalogSong.songId"
                        type="button"
                        :class="{ 'is-active': catalogSong.songId === song.songId }"
                        @click="selectPresentationSong(catalogSong.songId)"
                    >
                        <strong>{{ catalogSong.songId }}</strong>
                        <span>{{ catalogSong.title }}</span>
                    </button>
                    <p v-if="filteredSongCatalog.length === 0">
                        Giesmių nerasta.
                    </p>
                </div>
            </aside>

            <footer class="lyrics-show__controls" @click.stop>
                <button
                    :disabled="slideshowSlides.length === 0 || slideshowIndex === 0"
                    aria-label="Ankstesnė skaidrė"
                    @click="previousSlide"
                >
                    ←
                </button>
                <span>
                    {{ slideshowSlides.length ? slideshowIndex + 1 : 0 }} /
                    {{ slideshowSlides.length }}
                </span>
                <button
                    :disabled="
                        slideshowSlides.length === 0 ||
                        slideshowIndex === slideshowSlides.length - 1
                    "
                    aria-label="Kita skaidrė"
                    @click="nextSlide"
                >
                    →
                </button>
            </footer>
        </div>
    </Teleport>

    <Teleport to="body">
        <div
            v-if="song && sourceSlides.length"
            ref="slideshowMeasureStage"
            class="lyrics-measure-stage"
            :class="{ 'lyrics-measure-stage--no-wrap': !slideshowWrapLines }"
            :style="measurementStyle"
            aria-hidden="true"
        >
            <div></div>
            <div ref="slideshowMeasureArea" class="lyrics-measure-stage__area">
                <div ref="slideshowMeasureContent" class="lyrics-measure-stage__content"></div>
            </div>
            <div></div>
        </div>
    </Teleport>
</template>

<script>
import { markRaw } from 'vue';
import { getTrackTypes } from '../db';
import { config } from '../lib/config';
import { audioVersionsByType, syncVersionsByType } from '../lib/dataRows';
import { DATA_UPDATED_EVENT } from '../lib/dataSync';
import { lyricsToPlainText } from '../lib/lyrics';
import {
    lineParts as splitLineParts,
    lyricSyncUrl,
    normalizeLyricSync,
    seekTime,
    sheetAt,
    sheetSeekTime,
    sungAt,
} from '../lib/lyricSync';

// After the reader scrolls away from the sung line, following starts again
// once the sung line has been on screen this long without more scrolling.
const FOLLOW_RESUME_MS = 3000;
const SCROLL_KEYS = new Set([
    'ArrowUp',
    'ArrowDown',
    'PageUp',
    'PageDown',
    'Home',
    'End',
    ' ',
]);
const USER_SCROLL_EVENTS = ['wheel', 'touchmove', 'keydown', 'mousedown'];
import { withVersion } from '../lib/mediaUrl';
import {
    availableNoteFormats,
    normalizeNoteFormat,
    noteFormatLabel,
    notePageIndexes,
    notesNeedAvif,
    supportsAvif,
} from '../lib/noteFormats';
import {
    findSongIdByNumber,
    formatSongNumber,
    maximumSongNumber as getMaximumSongNumber,
    sanitizeSongNumberInput,
} from '../lib/songNumber';
import { appTheme, toggleAppTheme } from '../lib/theme';
import SongIcon from '../components/SongIcon.vue';

const MAX_SLIDESHOW_FONT_SIZE = 320;
const DEFAULT_LYRICS_FONT_SIZE = 22;
const MOBILE_LYRICS_FONT_SIZE = 18;
const DEFAULT_SLIDESHOW_FONT_SIZE = 36;
let presenterWindow = null;
let presenterPollTimer = null;

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, Number(value) || 0));
}

function initialLyricsFontSize() {
    const stored = parseInt(localStorage.getItem('fontSize'), 10);
    const compact = window.matchMedia('(max-width: 720px)').matches;
    const migrationKey = 'mobileLyricsDefault18';

    if (compact && localStorage.getItem(migrationKey) !== 'true') {
        localStorage.setItem(migrationKey, 'true');
        if (!stored || [DEFAULT_LYRICS_FONT_SIZE, 24, 20].includes(stored)) {
            localStorage.setItem('fontSize', String(MOBILE_LYRICS_FONT_SIZE));
            return MOBILE_LYRICS_FONT_SIZE;
        }
    }

    return stored || (compact ? MOBILE_LYRICS_FONT_SIZE : DEFAULT_LYRICS_FONT_SIZE);
}

const AUDIO_RATE_MIN = 0.5;
const AUDIO_RATE_MAX = 2;

// A number from 0.5 to 2 with two decimals, or null
function cleanAudioRate(value) {
    const rate = Number(value);
    if (!Number.isFinite(rate)) return null;
    return Math.round(Math.min(AUDIO_RATE_MAX, Math.max(AUDIO_RATE_MIN, rate)) * 100) / 100;
}

// The speed chosen last time (it may have been edited by hand in storage)
function storedAudioRate() {
    try {
        const stored = localStorage.getItem('audioRate');
        return (stored !== null && cleanAudioRate(stored)) || 1;
    } catch {
        return 1;
    }
}

function storedVerseButtons() {
    try {
        return localStorage.getItem('showVerseButtons') === 'true';
    } catch {
        return false;
    }
}

function initialSlideshowFontSize() {
    const stored = parseInt(localStorage.getItem('slideshowFontSize'), 10);
    const migrationKey = 'slideshowDefault36';

    if (localStorage.getItem(migrationKey) !== 'true') {
        localStorage.setItem(migrationKey, 'true');
        if (!stored || stored === 56) {
            localStorage.setItem(
                'slideshowFontSize',
                String(DEFAULT_SLIDESHOW_FONT_SIZE),
            );
            return DEFAULT_SLIDESHOW_FONT_SIZE;
        }
    }

    return stored || DEFAULT_SLIDESHOW_FONT_SIZE;
}

function normalizeSearch(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('lt');
}

function slidesFromBody(body) {
    const text = lyricsToPlainText(body);
    const blocks = text
        .split(/\n\s*\n+/)
        .map(value => value.trim())
        .filter(Boolean);
    return blocks.map(value => {
        let isChorus = false;
        const cleanText = value
            .replace(
                /(^|\n)[\t ]*priegiesmis(?:[\t ]*:[\t ]*|[\t ]*(?=\n|$))/giu,
                (_, lineStart) => {
                    isChorus = true;
                    return lineStart;
                },
            )
            .trim();
        return {
            text: cleanText,
            isChorus,
            chorusPart: false,
            chorusAfter: false,
        };
    });
}

export default {
    name: 'Single',
    components: {
        SongIcon,
    },
    props: {
        songId: {
            type: String,
            required: true,
        },
    },
    data() {
        return {
            song: null,
            songIds: [],
            songCatalog: [],
            songNumberInput: formatSongNumber(this.songId),
            songNumberEditing: false,
            imageType: normalizeNoteFormat(localStorage.getItem('notesFormat')),
            preferredNoteFormat: normalizeNoteFormat(
                localStorage.getItem('notesFormat'),
            ),
            avifSupported: true,
            // Set when a #2 page failed to load and this song switched to #1.
            avifFallback: false,
            imageLoaded: [],
            imageErrored: [],
            notesFullscreenOpen: false,
            notesHistoryOwned: false,
            notesOpening: false,
            notesVisible: localStorage.getItem('notesVisible') === 'true',
            notesZoom: 1,
            previousNotesBodyOverflow: '',
            selectedAudioType: '',
            audioTypesSongId: '',
            audioVersions: audioVersionsByType(getTrackTypes()),
            // Versions of the lyric timing files (<song>.sync.json), in their URL
            syncVersions: syncVersionsByType(getTrackTypes()),
            // Newer versions held back while a recording is in use
            pendingAudioVersions: null,
            pendingSyncVersions: null,
            audioPlaying: false,
            audioCurrentTime: 0,
            audioDuration: 0,
            // Lyric timings (<song>.sync.json) of this song's recordings:
            // type -> file data, or null when that recording has none
            syncFiles: {},
            syncFilesSongId: '',
            // Recording version each sync file was loaded for (a replaced
            // recording comes with new timings)
            syncFileVersions: {},
            // The reader chose a recording for this song: do not switch it
            audioTypePicked: false,
            singAlong: localStorage.getItem('singAlong') !== 'false',
            // Where the sing-along is shown: in the text or on the sheet music
            syncView: localStorage.getItem('syncView') === 'sheet' ? 'sheet' : 'text',
            // Playback time read every frame while a sing-along recording plays
            syncTime: 0,
            syncFrame: 0,
            lastFollowCheck: 0,
            // The page scrolls with the singing until the reader scrolls
            followingLyrics: true,
            sungLineOffscreen: false,
            // The player panel is scrolled out of view: show the mini player
            playerOffscreen: false,
            userScrolledAt: 0,
            sungVisibleSince: 0,
            audioVolume: 0.85,
            audioVolumeBeforeMute: 0.85,
            volumeControlOpen: false,
            audioMenuOpen: false,
            audioRateMin: AUDIO_RATE_MIN,
            audioRateMax: AUDIO_RATE_MAX,
            audioRate: storedAudioRate(),
            // Off unless turned on in the ⋮ menu; remembered on this device
            showVerseButtons: storedVerseButtons(),
            audioLoop: false,
            // { audio, sync }: what a repeat still waits for after an update
            repeatAfterReload: null,
            trackLabels: {},
            fontSize: initialLyricsFontSize(),
            slideshowOpen: false,
            slideshowIndex: 0,
            fullscreenActive: false,
            preserveSlideshowOnFullscreenExit: false,
            previousBodyOverflow: '',
            slideshowSettingsOpen: false,
            slideshowSettingsX: null,
            slideshowSettingsY: null,
            slideshowSettingsDragging: false,
            slideshowSettingsDragOffsetX: 0,
            slideshowSettingsDragOffsetY: 0,
            slideshowTheme:
                localStorage.getItem('slideshowTheme') === 'dark'
                    ? 'dark'
                    : 'light',
            slideshowFontSize: clamp(
                initialSlideshowFontSize(),
                8,
                MAX_SLIDESHOW_FONT_SIZE,
            ),
            fittedSlideshowFontSize: DEFAULT_SLIDESHOW_FONT_SIZE,
            slideshowFontLimit: MAX_SLIDESHOW_FONT_SIZE,
            slideshowOptions: [],
            advancedSettingsOpen: false,
            slideshowStrictSize:
                localStorage.getItem('slideshowStrictSize') === 'true',
            slideshowWrapLines:
                localStorage.getItem('slideshowWrapLines') !== 'false',
            slideshowOffsetX: clamp(
                localStorage.getItem('slideshowOffsetX'),
                -35,
                35,
            ),
            slideshowOffsetY: clamp(
                localStorage.getItem('slideshowOffsetY'),
                -35,
                35,
            ),
            slideshowOverflowIndexes: [],
            slideValidationFrame: 0,
            headingFitFrame: 0,
            songNavigationDirection: 0,
            songNavigationIndex: -1,
            songNavigationRepeatCount: 0,
            songNavigationTimer: 0,
            // Holding the ← / → hymn button (finger or mouse)
            navigationPressTimer: 0,
            navigationHeld: false,
            presenterConnected: false,
            presenterOpening: false,
            phoneViewport: window.matchMedia('(max-width: 720px)').matches,
            songGalleryOpen: false,
            songSearch: '',
        };
    },
    computed: {
        isDark() {
            return appTheme.value === 'dark';
        },
        fontSizeStyle() {
            return { fontSize: `${this.fontSize}px` };
        },
        fontSizePercent() {
            const defaultSize = this.phoneViewport
                ? MOBILE_LYRICS_FONT_SIZE
                : DEFAULT_LYRICS_FONT_SIZE;
            return Math.round(
                (this.fontSize / defaultSize) * 100,
            );
        },
        // Browsers honour download="name" only on the page's own origin; a
        // recording served elsewhere (VITE_AUDIO_BASE) opens in a new tab
        audioSameOrigin() {
            try {
                return new URL(this.selectedAudioUrl, window.location.href).origin === window.location.origin;
            } catch {
                return false;
            }
        },
        // "14 Giesmės pavadinimas (Pianinas).mp3"
        // The title and label come from the database: keep only what is
        // safe in a file name on every system (no path or reserved
        // characters, control or direction-override characters that could
        // disguise the extension, no trailing dots), and keep it short
        audioDownloadName() {
            const clean = text =>
                String(text || '')
                    .normalize('NFC')
                    .replace(/[\u0000-\u001f\u007f-\u009f]/g, ' ')
                    .replace(/[\u200b-\u200f\u202a-\u202e\u2066-\u2069\ufeff]/g, '')
                    .replace(/[\\/:*?"<>|]+/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            const title = clean(this.song.title).slice(0, 90).trim();
            const label = clean(this.audioTypeLabel(this.selectedAudioType)).slice(0, 40).trim();
            const name = clean(`${this.song.songId} ${title}${label ? ` (${label})` : ''}`)
                .replace(/^[\s.]+|[\s.]+$/g, '');
            return `${name || 'giesme'}.mp3`;
        },
        audioTypes() {
            return Array.isArray(this.song?.lists)
                ? this.song.lists.filter(Boolean)
                : [];
        },
        selectedAudioUrl() {
            return this.selectedAudioType
                ? this.audioUrl(this.selectedAudioType)
                : '';
        },
        // How far the recording has played, for the seek bar fill
        audioProgress() {
            if (!this.audioDuration) return '0%';
            return `${Math.min(100, (this.audioCurrentTime / this.audioDuration) * 100)}%`;
        },
        // The verses of a sing-along recording, from its timing file:
        // whole verse numbers 1-99 with a usable start, once each, in order
        // The selected recording's timings, checked against the lyrics (the
        // same check as the sing-along badge), whether or not the
        // "Sinchronizuoti" switch is on; null when there are none
        selectedSync() {
            return normalizeLyricSync(
                this.syncFiles[this.selectedAudioType],
                this.readingBlocks,
            );
        },
        // Verse buttons: verses whose lines still match the lyrics, with a
        // usable start, once each, in order
        verseSections() {
            const seen = new Set();
            return (this.selectedSync?.sections || [])
                .filter(({ verse, start, lines }) => {
                    if (!verse || !lines.length || start < 0 || seen.has(verse)) return false;
                    seen.add(verse);
                    return true;
                })
                .map(({ verse, start, end }) => ({ verse, start, end }));
        },
        // The verse playing now (none during the intro)
        currentVerse() {
            const time = this.audioCurrentTime;
            let current = 0;
            for (const section of this.verseSections) {
                if (time + 0.05 >= section.start) current = section.verse;
            }
            return current;
        },
        // Where "Kartoti" restarts: the first sung section of a sing-along
        // recording (after the intro), else the beginning
        repeatStart() {
            const start = this.selectedSync?.sections.find(section => section.lines.length)?.start;
            return Number.isFinite(start) && start > 0 && start < this.audioDuration ? start : 0;
        },
        syncFilesKey() {
            const songId = this.song?.songId || '';
            return `${songId}|${this.audioTypes
                .map(type => `${type}@${this.audioVersions[type]?.[songId] ?? ''}.${this.syncVersions[type]?.[songId] ?? ''}`)
                .join('|')}`;
        },
        // Recordings that come with lyric timings (the piano recordings made
        // from the sheet music): offered first and marked as sing-along
        syncTypes() {
            return this.audioTypes.filter(type =>
                normalizeLyricSync(this.syncFiles[type], this.readingBlocks),
            );
        },
        orderedAudioTypes() {
            return [
                ...this.syncTypes,
                ...this.audioTypes.filter(type => !this.syncTypes.includes(type)),
            ];
        },
        lyricSync() {
            if (!this.singAlong || !this.syncTypes.includes(this.selectedAudioType)) {
                return null;
            }
            return normalizeLyricSync(
                this.syncFiles[this.selectedAudioType],
                this.readingBlocks,
            );
        },
        // A string, so the lyrics re-render only when the word changes,
        // not on every frame
        sungKey() {
            const sung = sungAt(this.lyricSync, this.syncTime);
            return sung ? `${sung.block}:${sung.line}:${sung.word}` : '';
        },
        currentSectionName() {
            const time = this.syncTime;
            const section = this.lyricSync?.sections.find(
                entry => time >= entry.start && time < entry.end,
            );
            return section?.name || '';
        },
        // The words being sung now, shown in the mini player
        sungLineText() {
            const sung = this.sungLine;
            if (!sung) return '';
            const text = this.readingBlocks[sung.block]?.text || '';
            return (text.split('\n')[sung.line] || '').trim();
        },
        sheetSyncStatus() {
            if (this.lyricSync?.sheet) return 'Sinchronizuojama natose';
            if (this.lyricSync) return 'Šių natų sinchronizuoti dar negalima – žiūrėkite tekste';
            if (this.syncTypes.length) return 'Įjunkite „Sinchronizuoti“';
            return '';
        },
        showSheetSync() {
            return this.syncView === 'sheet' && this.imageUrls.length > 0;
        },
        // False when the open view (Natos) has no timings for this hymn, so
        // "Sinchronizuoti" is shown greyed out there. Text always has them.
        syncMappedInView() {
            if (!this.showSheetSync) return true;
            const type = this.syncTypes.includes(this.selectedAudioType)
                ? this.selectedAudioType
                : this.syncTypes[0];
            return Boolean(
                type && normalizeLyricSync(this.syncFiles[type], this.readingBlocks)?.sheet,
            );
        },
        // As a string, so the overlay moves only when the bar changes
        sheetKey() {
            if (!this.showSheetSync) return '';
            const position = sheetAt(this.lyricSync, this.syncTime);
            return position ? JSON.stringify(position) : '';
        },
        sheetPosition() {
            return this.sheetKey ? JSON.parse(this.sheetKey) : null;
        },
        sheetSystemKey() {
            const position = this.sheetPosition;
            return position ? `${position.page}:${position.system}` : '';
        },
        sheetSystemStyle() {
            const p = this.sheetPosition;
            if (!p) return {};
            return {
                left: `${p.left * 100}%`,
                width: `${(p.right - p.left) * 100}%`,
                top: `${p.top * 100}%`,
                height: `${(p.bottom - p.top) * 100}%`,
            };
        },
        sheetBarStyle() {
            const p = this.sheetPosition;
            if (!p) return {};
            return {
                left: `${p.x0 * 100}%`,
                width: `${(p.x1 - p.x0) * 100}%`,
                top: `${p.top * 100}%`,
                height: `${(p.bottom - p.top) * 100}%`,
            };
        },
        sungLine() {
            if (!this.sungKey) return null;
            const [block, line, word] = this.sungKey.split(':').map(Number);
            return { block, line, word };
        },
        availableNoteFormats() {
            return availableNoteFormats(this.song, this.avifSupported);
        },
        notesNeedAvif() {
            return notesNeedAvif(this.song, this.avifSupported);
        },
        hasNotes() {
            return this.availableNoteFormats.length > 0;
        },
        notePageIndexes() {
            return notePageIndexes(this.song, this.imageType);
        },
        imageUrls() {
            if (!this.song) return [];
            const base = `${config.notesBase}/${this.imageType}/${this.song.songId}`;
            const versions = this.song.noteVersions?.[this.imageType] || {};
            return this.notePageIndexes.map(page =>
                withVersion(
                    page === 0
                        ? `${base}.${this.imageType}`
                        : `${base}_${page}.${this.imageType}`,
                    versions[page],
                ),
            );
        },
        currentIndex() {
            return this.song ? this.songIds.indexOf(this.song.songId) : -1;
        },
        previousSongId() {
            return this.currentIndex > 0
                ? this.songIds[this.currentIndex - 1]
                : '';
        },
        nextSongId() {
            return this.currentIndex >= 0 &&
                this.currentIndex < this.songIds.length - 1
                ? this.songIds[this.currentIndex + 1]
                : '';
        },
        maximumSongNumber() {
            return getMaximumSongNumber(this.songIds);
        },
        songNumberMaxLength() {
            return this.maximumSongNumber
                ? String(this.maximumSongNumber).length + 2
                : 20;
        },
        songNumberInputTitle() {
            return this.maximumSongNumber
                ? `Įveskite giesmės numerį (taškas arba kablelis = A; iki ${this.maximumSongNumber})`
                : 'Įveskite giesmės numerį (taškas arba kablelis = A)';
        },
        sourceSlides() {
            if (!this.song) return [];
            const saved = Array.isArray(this.song.slides)
                ? this.song.slides
                      .filter(slide => slide)
                      .map(slide => ({
                          text: lyricsToPlainText(slide.text),
                          isChorus: slide.isChorus === true,
                          chorusPart:
                              slide.isChorus === true &&
                              slide.chorusPart === true,
                          chorusAfter:
                              slide.isChorus === true
                                  ? false
                                  : slide.chorusAfter !== false,
                      }))
                      .filter(slide => slide.text !== '')
                : [];
            return saved.length > 0 ? saved : slidesFromBody(this.song.body);
        },
        readingBlocks() {
            const blocks = [];
            let verseNumber = 0;

            this.sourceSlides.forEach(slide => {
                if (slide.isChorus) {
                    const previousBlock = blocks[blocks.length - 1];
                    if (slide.chorusPart && previousBlock?.isChorus) {
                        previousBlock.text += `\n\n${slide.text}`;
                        return;
                    }

                    blocks.push({
                        text: slide.text,
                        isChorus: true,
                    });
                    return;
                }

                verseNumber += 1;
                const numbered = String(slide.text || '').match(
                    /^\s*(\d+)[.)]\s*/u,
                );
                blocks.push({
                    text: numbered
                        ? String(slide.text).slice(numbered[0].length)
                        : slide.text,
                    isChorus: false,
                    number: numbered ? numbered[1] : verseNumber,
                });
            });

            return blocks;
        },
        slideshowSequence() {
            const choruses = this.sourceSlides.filter(slide => slide.isChorus);
            const verses = this.sourceSlides.filter(slide => !slide.isChorus);

            if (verses.length === 0) return choruses;

            const hasSavedSlides =
                Array.isArray(this.song?.slides) && this.song.slides.length > 0;
            const chorusKeys = choruses.map(slide =>
                lyricsToPlainText(slide.text)
                    .replace(/\s+/g, ' ')
                    .trim()
                    .toLocaleLowerCase('lt'),
            );
            const hasExplicitRepeatedChorus =
                chorusKeys.length > new Set(chorusKeys).size;
            const hasStructuredChorusParts = choruses.some(
                slide => slide.chorusPart,
            );

            // Legacy body text and already repeated choruses describe their final order.
            if (
                !hasSavedSlides ||
                (hasExplicitRepeatedChorus && !hasStructuredChorusParts)
            ) {
                return this.sourceSlides.map(slide => ({ ...slide }));
            }

            const sequence = [];
            for (const slide of this.sourceSlides) {
                if (!slide.isChorus) break;
                sequence.push({ ...slide });
            }
            verses.forEach(verse => {
                sequence.push({
                    text: verse.text,
                    isChorus: false,
                    chorusAfter: verse.chorusAfter,
                });
                if (choruses.length > 0 && verse.chorusAfter !== false) {
                    sequence.push(...choruses);
                }
            });
            return sequence;
        },
        slideshowSlides() {
            return this.slideshowSequence.filter(
                (_, index) => this.slideshowOptions[index]?.enabled !== false,
            );
        },
        notesImageStyle() {
            return {
                width: `${this.notesZoom * 100}%`,
            };
        },
        currentSlide() {
            return this.slideshowSlides[this.slideshowIndex] || null;
        },
        currentSlideText() {
            return lyricsToPlainText(this.currentSlide?.text);
        },
        hasSlideOverflow() {
            return this.slideshowOverflowIndexes.length > 0;
        },
        slideshowStyle() {
            return {
                '--lyrics-font-size': `${this.fittedSlideshowFontSize}px`,
                '--lyrics-offset-x': `${this.slideshowOffsetX}vw`,
                '--lyrics-offset-y': `${this.slideshowOffsetY}vh`,
            };
        },
        slideshowSettingsStyle() {
            if (
                this.phoneViewport ||
                this.slideshowSettingsX === null ||
                this.slideshowSettingsY === null
            ) {
                return {};
            }
            return {
                top: `${this.slideshowSettingsY}px`,
                right: 'auto',
                bottom: 'auto',
                left: `${this.slideshowSettingsX}px`,
            };
        },
        measurementStyle() {
            return {
                '--lyrics-font-size': `${this.slideshowFontSize}px`,
                '--lyrics-offset-x': `${this.slideshowOffsetX}vw`,
                '--lyrics-offset-y': `${this.slideshowOffsetY}vh`,
            };
        },
        filteredSongCatalog() {
            const query = normalizeSearch(this.songSearch);
            if (!query) return this.songCatalog;
            return this.songCatalog.filter(song =>
                normalizeSearch(`${song.songId} ${song.title}`).includes(query),
            );
        },
    },
    watch: {
        syncFilesKey: {
            immediate: true,
            handler: 'loadSyncFiles',
        },
        syncTypes() {
            this.preferSingAlong();
        },
        singAlong(value) {
            localStorage.setItem('singAlong', String(value));
        },
        syncView(value) {
            localStorage.setItem('syncView', value);
            this.followingLyrics = true;
            if (this.audioPlaying) this.scrollToSungLine();
        },
        sheetSystemKey(key) {
            if (key && this.audioPlaying) this.scrollToSungLine();
        },
        audioPlaying(playing) {
            if (!playing) return;
            // Starting from the top: lead the reader to the singing again
            if ((this.$refs.audioElement?.currentTime || 0) < 1) {
                this.followingLyrics = true;
            }
            this.followSyncTime();
        },
        lyricSync() {
            if (this.audioPlaying) this.followSyncTime();
        },
        sungLine(line, previous) {
            if (
                line &&
                !this.showSheetSync &&
                this.audioPlaying &&
                (!previous || previous.block !== line.block || previous.line !== line.line)
            ) {
                this.scrollToSungLine();
            }
        },
        '$route.query.notes'(value) {
            if (value === 'fullscreen') {
                this.showNotesFullscreen();
            } else {
                this.notesHistoryOwned = false;
                this.finishCloseNotesFullscreen();
            }
        },
        '$route.query.audio'(value) {
            const requested = String(value || '');
            if (this.audioTypes.includes(requested)) {
                this.selectedAudioType = requested;
            }
        },
        songId(value) {
            if (!this.songNumberEditing) {
                this.songNumberInput = formatSongNumber(value);
            }
            this.closeNotesFullscreen();
            this.resetAudioState();
            this.applyPendingAudioVersions();
            if (!this.presenterConnected) this.closeSlideshow();
            this.fetchTrackLabels();
            this.fetchSong();
        },
        imageUrls(value, previous = []) {
            // Pages are keyed by URL, so an unchanged page keeps its <img>
            // and never fires "load" again: keep its state, reset the rest
            const loaded = new Map();
            const errored = new Map();
            previous.forEach((url, index) => {
                loaded.set(url, this.imageLoaded[index]);
                errored.set(url, this.imageErrored[index]);
            });
            this.imageLoaded = value.map(url => loaded.get(url) === true);
            this.imageErrored = value.map(url => errored.get(url) === true);
            if (value.length === 0) this.closeNotesFullscreen();
        },
        notesVisible(value) {
            localStorage.setItem('notesVisible', String(value));
        },
        availableNoteFormats(formats) {
            this.avifFallback = false;
            this.imageType = formats.includes(this.preferredNoteFormat)
                ? this.preferredNoteFormat
                : formats[0] || this.preferredNoteFormat;
        },
        audioTypes(types) {
            // A data update re-reads the open song: keep the recording the
            // user picked (and its playback) while it still exists
            const songId = this.song?.songId || '';
            const sameSong = songId === this.audioTypesSongId;
            this.audioTypesSongId = songId;
            if (sameSong && types.includes(this.selectedAudioType)) return;

            const requested = String(this.$route.query.audio || '');
            if (types.includes(requested)) {
                this.selectedAudioType = requested;
            } else if (!types.includes(this.selectedAudioType)) {
                this.selectedAudioType = types[0] || '';
            }
            if (types.length === 0) this.resetAudioState();
        },
        // The selected recording's new timings have arrived: a waiting
        // repeat may go on
        syncFileVersions(versions) {
            const waiting = this.repeatAfterReload;
            if (waiting?.sync && versions[waiting.type] === waiting.expected) {
                waiting.sync = false;
                this.finishRepeatAfterReload();
            }
        },
        audioLoop(on) {
            if (!on) this.cancelRepeatAfterReload();
        },
        selectedAudioType() {
            this.applyPendingAudioVersions();
            this.onAudioVersionChange();
        },
        fontSize(value) {
            localStorage.setItem('fontSize', String(value));
        },
        slideshowTheme(value) {
            localStorage.setItem('slideshowTheme', value);
            this.scheduleSlideFit();
            this.renderPresenterWindow();
        },
        slideshowFontSize(value) {
            const normalized = Math.min(
                MAX_SLIDESHOW_FONT_SIZE,
                Math.max(4, Number(value) || DEFAULT_SLIDESHOW_FONT_SIZE),
            );
            localStorage.setItem('slideshowFontSize', String(normalized));
            this.scheduleSlideFit();
            this.scheduleSlideValidation();
            this.renderPresenterWindow();
        },
        slideshowStrictSize(value) {
            localStorage.setItem('slideshowStrictSize', String(value));
            this.scheduleSlideFit();
            this.scheduleSlideValidation();
            this.renderPresenterWindow();
        },
        slideshowWrapLines(value) {
            localStorage.setItem('slideshowWrapLines', String(value));
            this.scheduleSlideFit();
            this.scheduleSlideValidation();
            this.renderPresenterWindow();
        },
        slideshowOffsetX(value) {
            localStorage.setItem('slideshowOffsetX', String(value));
            this.scheduleSlideFit();
            this.scheduleSlideValidation();
            this.renderPresenterWindow();
        },
        slideshowOffsetY(value) {
            localStorage.setItem('slideshowOffsetY', String(value));
            this.scheduleSlideFit();
            this.scheduleSlideValidation();
            this.renderPresenterWindow();
        },
        currentSlideText() {
            this.scheduleSlideFit();
            this.renderPresenterWindow();
            this.scrollActivePreviewIntoView();
        },
        fittedSlideshowFontSize() {
            this.renderPresenterWindow();
        },
        slideshowSlides(value) {
            if (value.length === 0) {
                this.slideshowIndex = 0;
            } else if (this.slideshowIndex >= value.length) {
                this.slideshowIndex = value.length - 1;
            }
            this.scheduleSlideFit();
            this.scheduleSlideValidation();
            this.renderPresenterWindow();
        },
    },
    created() {
        supportsAvif().then(supported => {
            this.avifSupported = supported;
        });
        this.fetchSongIds();
        this.fetchTrackLabels();
        this.fetchSong();
        window.addEventListener(DATA_UPDATED_EVENT, this.onDataUpdated);
    },
    mounted() {
        USER_SCROLL_EVENTS.forEach(type =>
            window.addEventListener(type, this.onUserScroll, { passive: true }),
        );
        window.addEventListener('scroll', this.updatePlayerOffscreen, { passive: true });
        window.addEventListener('resize', this.updatePlayerOffscreen);
        document.addEventListener('keydown', this.onSlideshowKeydown);
        document.addEventListener('keydown', this.onSongNavigationKeydown);
        document.addEventListener('keydown', this.onPlayerKeydown);
        document.addEventListener('keyup', this.onSongNavigationKeyup);
        document.addEventListener('pointerdown', this.onDocumentPointerDown);
        document.addEventListener('fullscreenchange', this.onFullscreenChange);
        window.addEventListener('blur', this.stopSongNavigationHold);
        window.addEventListener('blur', this.onNavigationPointerEnd);
        window.addEventListener('resize', this.scheduleSlideFit);
        window.addEventListener('resize', this.scheduleHeadingFit);
        window.addEventListener('resize', this.updatePhoneViewport);
        this.updatePhoneViewport();
        document.fonts?.ready.then(() => {
            this.scheduleSlideFit();
            this.scheduleHeadingFit();
            this.scheduleSlideValidation();
        });
        this.scheduleHeadingFit();
        this.scheduleSlideValidation();
    },
    beforeRouteLeave(to, from, next) {
        if (this.notesFullscreenOpen) {
            this.closeNotesFullscreen();
            next(false);
            return;
        }
        if (this.songGalleryOpen) {
            this.songGalleryOpen = false;
            next(false);
            return;
        }
        if (this.slideshowSettingsOpen) {
            this.closeSlideshowSettings();
            next(false);
            return;
        }
        if (this.slideshowOpen) {
            this.closeSlideshow();
            next(false);
            return;
        }
        next();
    },
    beforeUnmount() {
        USER_SCROLL_EVENTS.forEach(type =>
            window.removeEventListener(type, this.onUserScroll),
        );
        window.removeEventListener('scroll', this.updatePlayerOffscreen);
        window.removeEventListener('resize', this.updatePlayerOffscreen);
        window.removeEventListener(DATA_UPDATED_EVENT, this.onDataUpdated);
        document.removeEventListener('keydown', this.onSlideshowKeydown);
        document.removeEventListener('keydown', this.onSongNavigationKeydown);
        document.removeEventListener('keydown', this.onPlayerKeydown);
        document.removeEventListener('keyup', this.onSongNavigationKeyup);
        document.removeEventListener('pointerdown', this.onDocumentPointerDown);
        document.removeEventListener('fullscreenchange', this.onFullscreenChange);
        window.removeEventListener('blur', this.stopSongNavigationHold);
        window.removeEventListener('blur', this.onNavigationPointerEnd);
        window.removeEventListener('resize', this.scheduleSlideFit);
        window.removeEventListener('resize', this.scheduleHeadingFit);
        window.removeEventListener('resize', this.updatePhoneViewport);
        if (this.headingFitFrame) {
            window.cancelAnimationFrame(this.headingFitFrame);
        }
        if (this.slideValidationFrame) {
            window.cancelAnimationFrame(this.slideValidationFrame);
        }
        this.onNavigationPointerEnd();
        this.cancelRepeatAfterReload();
        this.stopSongNavigationHold();
        this.stopSlideshowSettingsDrag();
        this.closePresenterWindow();
        this.closeSlideshow();
        this.finishCloseNotesFullscreen();
        this.resetAudioState();
    },
    methods: {
        toggleTheme() {
            toggleAppTheme();
        },
        onSongNumberFocus(event) {
            this.songNumberEditing = true;
            event.currentTarget?.select();
        },
        onSongNumberInput(event) {
            const sanitized = sanitizeSongNumberInput(
                event.currentTarget?.value,
                this.maximumSongNumber,
            );
            this.songNumberInput = sanitized;
            if (event.currentTarget && event.currentTarget.value !== sanitized) {
                event.currentTarget.value = sanitized;
            }
            this.openTypedSong();
        },
        openTypedSong() {
            const matchingSongId = findSongIdByNumber(
                this.songNumberInput,
                this.songIds,
            );
            if (!matchingSongId || matchingSongId === this.songId) return;

            this.$router.replace({
                name: 'single',
                params: { songId: matchingSongId },
            });
        },
        finishSongNumberInput(event) {
            const matchingSongId = findSongIdByNumber(
                this.songNumberInput,
                this.songIds,
            );
            this.songNumberEditing = false;
            this.songNumberInput = formatSongNumber(
                matchingSongId || this.songId,
            );

            if (matchingSongId && matchingSongId !== this.songId) {
                this.$router.replace({
                    name: 'single',
                    params: { songId: matchingSongId },
                });
            }
        },
        blurSongNumberInput(event) {
            event.currentTarget?.blur();
        },
        cancelSongNumberInput(event) {
            this.songNumberEditing = false;
            this.songNumberInput = formatSongNumber(this.songId);
            event.currentTarget?.blur();
        },
        toggleSlideshowSettings() {
            if (this.slideshowSettingsOpen) {
                this.closeSlideshowSettings();
            } else {
                this.songGalleryOpen = false;
                this.slideshowSettingsOpen = true;
                this.scheduleSlideValidation();
                this.$nextTick(() => this.showSlideshowSettingsDialog());
            }
        },
        showSlideshowSettingsDialog() {
            const dialog = this.$refs.slideshowSettingsDialog;
            if (!dialog || dialog.open) return;
            if (this.phoneViewport && typeof dialog.showModal === 'function') {
                try {
                    dialog.showModal();
                    return;
                } catch {
                    // Fall back to a regular open dialog below.
                }
            }
            if (typeof dialog.show === 'function') {
                dialog.show();
            } else {
                dialog.setAttribute('open', '');
            }
        },
        startSlideshowSettingsDrag(event) {
            if (
                this.phoneViewport ||
                event.button !== 0 ||
                event.target.closest('button, input, select, textarea, a')
            ) {
                return;
            }
            const dialog = this.$refs.slideshowSettingsDialog;
            if (!dialog) return;

            const rect = dialog.getBoundingClientRect();
            event.preventDefault();
            this.slideshowSettingsX = rect.left;
            this.slideshowSettingsY = rect.top;
            this.slideshowSettingsDragOffsetX = event.clientX - rect.left;
            this.slideshowSettingsDragOffsetY = event.clientY - rect.top;
            this.slideshowSettingsDragging = true;
            window.addEventListener('pointermove', this.moveSlideshowSettings);
            window.addEventListener('pointerup', this.stopSlideshowSettingsDrag);
            window.addEventListener(
                'pointercancel',
                this.stopSlideshowSettingsDrag,
            );
        },
        moveSlideshowSettings(event) {
            if (!this.slideshowSettingsDragging) return;
            const dialog = this.$refs.slideshowSettingsDialog;
            if (!dialog) return;

            event.preventDefault();
            const rect = dialog.getBoundingClientRect();
            const maxX = Math.max(8, window.innerWidth - rect.width - 8);
            const maxY = Math.max(8, window.innerHeight - rect.height - 8);
            this.slideshowSettingsX = clamp(
                event.clientX - this.slideshowSettingsDragOffsetX,
                8,
                maxX,
            );
            this.slideshowSettingsY = clamp(
                event.clientY - this.slideshowSettingsDragOffsetY,
                8,
                maxY,
            );
        },
        stopSlideshowSettingsDrag() {
            this.slideshowSettingsDragging = false;
            window.removeEventListener('pointermove', this.moveSlideshowSettings);
            window.removeEventListener('pointerup', this.stopSlideshowSettingsDrag);
            window.removeEventListener(
                'pointercancel',
                this.stopSlideshowSettingsDrag,
            );
        },
        clampSlideshowSettingsPosition() {
            if (
                this.phoneViewport ||
                this.slideshowSettingsX === null ||
                this.slideshowSettingsY === null
            ) {
                return;
            }
            this.$nextTick(() => {
                const dialog = this.$refs.slideshowSettingsDialog;
                if (!dialog) return;
                const rect = dialog.getBoundingClientRect();
                this.slideshowSettingsX = clamp(
                    this.slideshowSettingsX,
                    8,
                    Math.max(8, window.innerWidth - rect.width - 8),
                );
                this.slideshowSettingsY = clamp(
                    this.slideshowSettingsY,
                    8,
                    Math.max(8, window.innerHeight - rect.height - 8),
                );
            });
        },
        closeSlideshowSettings() {
            this.validateAllSlides();
            this.stopSlideshowSettingsDrag();
            const dialog = this.$refs.slideshowSettingsDialog;
            if (dialog?.open && typeof dialog.close === 'function') {
                dialog.close();
            }
            this.slideshowSettingsOpen = false;
        },
        resetSlideshowSettings() {
            this.slideshowTheme = 'light';
            this.slideshowFontSize = DEFAULT_SLIDESHOW_FONT_SIZE;
            this.slideshowStrictSize = false;
            this.slideshowWrapLines = true;
            this.slideshowOffsetX = 0;
            this.slideshowOffsetY = 0;
            this.advancedSettingsOpen = false;
            this.slideshowOptions = this.slideshowSequence.map(() => ({
                enabled: true,
            }));
            this.$nextTick(() => {
                this.scheduleSlideFit();
                this.scheduleSlideValidation();
                this.renderPresenterWindow();
            });
        },
        openSlideshow() {
            if (this.sourceSlides.length === 0) return;
            this.prepareSlideshowOptions();
            this.slideshowIndex = 0;
            this.slideshowSettingsX = null;
            this.slideshowSettingsY = null;
            this.slideshowSettingsOpen = this.slideshowSlides.length === 0;
            this.songGalleryOpen = false;
            this.previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            this.slideshowOpen = true;
            this.fittedSlideshowFontSize = this.slideshowFontSize;
            this.scheduleSlideFit();
            this.$nextTick(() => {
                this.enterSlideshowFullscreen().finally(() => {
                    this.showSlideshowSettingsDialog();
                });
            });
        },
        enterSlideshowFullscreen() {
            const element = this.$refs.slideshow;
            if (!element?.requestFullscreen || document.fullscreenElement) {
                this.scheduleSlideFit();
                return Promise.resolve(false);
            }
            return element
                .requestFullscreen()
                .then(() => {
                    this.fullscreenActive = true;
                    this.scheduleSlideFit();
                    return true;
                })
                .catch(() => {
                    this.fullscreenActive = false;
                    this.scheduleSlideFit();
                    return false;
                });
        },
        closeSlideshow() {
            if (!this.slideshowOpen && !this.fullscreenActive) return;
            this.slideshowOpen = false;
            this.slideshowSettingsOpen = false;
            this.songGalleryOpen = false;
            this.preserveSlideshowOnFullscreenExit = false;
            this.closePresenterWindow();
            document.body.style.overflow = this.previousBodyOverflow;
            if (document.fullscreenElement) {
                document.exitFullscreen().catch(() => {});
            }
            this.fullscreenActive = false;
        },
        requestCloseSlideshow() {
            if (this.songGalleryOpen) {
                this.songGalleryOpen = false;
                return;
            }
            if (this.slideshowSettingsOpen) {
                this.closeSlideshowSettings();
                return;
            }
            this.closeSlideshow();
        },
        previousSlide() {
            this.slideshowIndex = Math.max(0, this.slideshowIndex - 1);
        },
        nextSlide() {
            if (this.slideshowSlides.length === 0) return;
            this.slideshowIndex = Math.min(
                this.slideshowSlides.length - 1,
                this.slideshowIndex + 1,
            );
        },
        selectSlide(index) {
            this.slideshowIndex = clamp(
                index,
                0,
                Math.max(0, this.slideshowSlides.length - 1),
            );
        },
        scrollActivePreviewIntoView() {
            if (!this.presenterConnected) return;
            this.$nextTick(() => {
                const previews = this.$refs.slidePreviewButtons;
                const active = Array.isArray(previews)
                    ? previews[this.slideshowIndex]
                    : previews;
                active?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            });
        },
        onSongNavigationKeydown(event) {
            const direction =
                event.key === 'ArrowLeft'
                    ? -1
                    : event.key === 'ArrowRight'
                      ? 1
                      : 0;
            if (!direction) return;
            if (
                event.defaultPrevented ||
                event.ctrlKey ||
                event.metaKey ||
                event.altKey ||
                // Shift + arrows seek in the recording (onPlayerKeydown)
                event.shiftKey ||
                this.notesFullscreenOpen ||
                this.slideshowOpen ||
                this.presenterConnected ||
                this.songGalleryOpen ||
                this.slideshowSettingsOpen ||
                event.target.closest?.(
                    'input, select, textarea, [contenteditable="true"]',
                )
            ) {
                return;
            }

            event.preventDefault();
            if (event.repeat) return;
            this.startSongNavigationHold(direction);
        },
        // Space plays or pauses; Shift + ←/→ goes 5 s back or forward
        // (plain arrows already switch to the previous or next hymn)
        onPlayerKeydown(event) {
            const space = event.key === ' ' || event.code === 'Space';
            const seek =
                event.shiftKey && event.key === 'ArrowLeft'
                    ? -5
                    : event.shiftKey && event.key === 'ArrowRight'
                      ? 5
                      : 0;
            if (!space && !seek) return;
            if (
                event.defaultPrevented ||
                event.ctrlKey ||
                event.metaKey ||
                event.altKey ||
                (space && event.shiftKey) ||
                !this.audioTypes.length ||
                this.notesFullscreenOpen ||
                this.slideshowOpen ||
                this.presenterConnected ||
                this.songGalleryOpen ||
                this.slideshowSettingsOpen ||
                // Typing, or Space on a focused button or link, stays theirs
                event.target.closest?.(
                    space
                        ? 'input, select, textarea, button, a, summary, [contenteditable="true"], [role="button"], [role="switch"], [role="tab"], [role="radio"], [role="slider"]'
                        : 'input, select, textarea, [contenteditable="true"]',
                )
            ) {
                return;
            }
            event.preventDefault();
            if (space) {
                if (!event.repeat) this.toggleAudio();
            } else {
                this.seekAudioBy(seek);
            }
        },
        seekAudioBy(seconds) {
            const audio = this.$refs.audioElement;
            if (!audio || !Number.isFinite(audio.duration)) return;
            const next = Math.min(audio.duration, Math.max(0, audio.currentTime + seconds));
            audio.currentTime = next;
            this.audioCurrentTime = next;
        },
        toggleVerseButtons() {
            this.showVerseButtons = !this.showVerseButtons;
            try {
                localStorage.setItem('showVerseButtons', String(this.showVerseButtons));
            } catch {
                // the choice holds for this visit
            }
        },
        // Verse buttons: go to the start of that verse; a paused recording
        // stays paused there, a playing one plays on from it
        goToVerse(section) {
            const audio = this.$refs.audioElement;
            if (!audio) return;
            const end = Number.isFinite(audio.duration) ? audio.duration : Infinity;
            if (!(section.start < end)) return;
            audio.currentTime = section.start;
            this.audioCurrentTime = section.start;
            this.syncTime = section.start;
        },
        onSongNavigationKeyup(event) {
            const direction =
                event.key === 'ArrowLeft'
                    ? -1
                    : event.key === 'ArrowRight'
                      ? 1
                      : 0;
            if (
                direction &&
                direction === this.songNavigationDirection
            ) {
                this.stopSongNavigationHold();
            }
        },
        // A tap goes one hymn (the click); holding the button for 0.4 s
        // runs through the hymns faster and faster, like holding ← / →
        onNavigationPointerDown(direction, event) {
            if (event.button !== 0 || event.currentTarget.disabled) return;
            this.onNavigationPointerEnd();
            this.navigationHeld = false;
            try {
                // Keeps the press while the finger drifts off the button
                event.currentTarget.setPointerCapture(event.pointerId);
            } catch {
                // no active pointer to capture: the hold still works
            }
            this.navigationPressTimer = window.setTimeout(() => {
                this.navigationPressTimer = 0;
                this.navigationHeld = true;
                this.startSongNavigationHold(direction);
            }, 400);
        },
        onNavigationPointerEnd() {
            if (this.navigationPressTimer) {
                window.clearTimeout(this.navigationPressTimer);
                this.navigationPressTimer = 0;
            }
            if (!this.navigationHeld) return;
            this.stopSongNavigationHold();
            // Swallow only the click of this press (it comes right after
            // pointerup); with no click (cancel, button disabled at the end
            // of the list) the flag must not eat a later keyboard press
            window.setTimeout(() => {
                this.navigationHeld = false;
            }, 0);
        },
        onNavigationClick(songId) {
            // The click that ends a hold: the hold already moved
            if (this.navigationHeld) {
                this.navigationHeld = false;
                return;
            }
            this.goTo(songId);
        },
        startSongNavigationHold(direction) {
            this.stopSongNavigationHold();
            this.songNavigationDirection = direction;
            this.songNavigationIndex = this.songIds.indexOf(this.songId);
            this.songNavigationRepeatCount = 0;
            if (!this.stepSongNavigation(direction)) {
                this.stopSongNavigationHold();
                return;
            }
            this.scheduleSongNavigationRepeat(440);
        },
        scheduleSongNavigationRepeat(delay) {
            this.songNavigationTimer = window.setTimeout(() => {
                this.songNavigationTimer = 0;
                if (
                    !this.songNavigationDirection ||
                    !this.stepSongNavigation(this.songNavigationDirection)
                ) {
                    this.stopSongNavigationHold();
                    return;
                }
                this.songNavigationRepeatCount += 1;
                const nextDelay = Math.max(
                    70,
                    220 - this.songNavigationRepeatCount * 18,
                );
                this.scheduleSongNavigationRepeat(nextDelay);
            }, delay);
        },
        stepSongNavigation(direction) {
            if (!this.songIds.length) return false;
            const currentIndex =
                this.songNavigationIndex >= 0
                    ? this.songNavigationIndex
                    : this.songIds.indexOf(this.songId);
            const nextIndex = currentIndex + direction;
            if (nextIndex < 0 || nextIndex >= this.songIds.length) return false;

            this.songNavigationIndex = nextIndex;
            this.goTo(this.songIds[nextIndex]);
            return true;
        },
        stopSongNavigationHold() {
            if (this.songNavigationTimer) {
                window.clearTimeout(this.songNavigationTimer);
            }
            this.songNavigationTimer = 0;
            this.songNavigationDirection = 0;
            this.songNavigationIndex = -1;
            this.songNavigationRepeatCount = 0;
        },
        onSlideshowKeydown(event) {
            if (this.notesFullscreenOpen) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.closeNotesFullscreen();
                } else if (['+', '='].includes(event.key)) {
                    event.preventDefault();
                    this.adjustNotesZoom(0.25);
                } else if (event.key === '-') {
                    event.preventDefault();
                    this.adjustNotesZoom(-0.25);
                }
                return;
            }
            if (!this.slideshowOpen && !this.presenterConnected) return;
            const settingsInput = event.target.closest?.(
                '.lyrics-show__settings input, .lyrics-show__settings select, .lyrics-show__settings textarea, .lyrics-show__settings [contenteditable="true"]',
            );
            if (
                event.key !== 'Escape' &&
                event.target.closest?.('.lyrics-show__audio')
            ) {
                return;
            }
            if (this.songGalleryOpen) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.songGalleryOpen = false;
                }
                return;
            }
            if (this.slideshowSettingsOpen) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.preserveSlideshowOnFullscreenExit = true;
                    window.setTimeout(() => {
                        this.preserveSlideshowOnFullscreenExit = false;
                    }, 1000);
                    this.closeSlideshowSettings();
                }
                if (
                    !this.presenterConnected ||
                    settingsInput ||
                    event.key === ' '
                ) {
                    return;
                }
            }
            if (['ArrowRight', 'PageDown', ' '].includes(event.key)) {
                event.preventDefault();
                this.nextSlide();
            } else if (['ArrowLeft', 'PageUp'].includes(event.key)) {
                event.preventDefault();
                this.previousSlide();
            } else if (event.key === 'Home') {
                event.preventDefault();
                this.slideshowIndex = 0;
            } else if (event.key === 'End') {
                event.preventDefault();
                this.slideshowIndex = this.slideshowSlides.length - 1;
            } else if (event.key === 'Escape') {
                if (this.slideshowOpen) this.requestCloseSlideshow();
                else this.closePresenterWindow();
            }
        },
        prepareSlideshowOptions() {
            if (this.slideshowOptions.length === this.slideshowSequence.length) return;
            this.slideshowOptions = this.slideshowSequence.map(() => ({
                enabled: true,
            }));
        },
        setAllSlidesEnabled(enabled) {
            this.slideshowOptions.forEach(option => {
                option.enabled = enabled;
            });
        },
        adjustSlideshowFontSize(delta) {
            const current = Math.min(
                MAX_SLIDESHOW_FONT_SIZE,
                Math.max(
                    4,
                    Number(this.slideshowFontSize) ||
                        DEFAULT_SLIDESHOW_FONT_SIZE,
                ),
            );
            this.slideshowFontSize = Math.min(
                MAX_SLIDESHOW_FONT_SIZE,
                Math.max(4, current + delta),
            );
        },
        moveSlideshowText(deltaX, deltaY) {
            this.slideshowOffsetX = clamp(
                this.slideshowOffsetX + deltaX,
                -35,
                35,
            );
            this.slideshowOffsetY = clamp(
                this.slideshowOffsetY + deltaY,
                -35,
                35,
            );
        },
        resetSlideshowPosition() {
            this.slideshowOffsetX = 0;
            this.slideshowOffsetY = 0;
        },
        scheduleSlideFit() {
            if (!this.slideshowOpen) return;
            this.$nextTick(() => {
                window.requestAnimationFrame(() => this.fitCurrentSlide());
            });
        },
        scheduleHeadingFit() {
            this.$nextTick(() => {
                if (this.headingFitFrame) {
                    window.cancelAnimationFrame(this.headingFitFrame);
                }
                this.headingFitFrame = window.requestAnimationFrame(() => {
                    this.headingFitFrame = 0;
                    this.fitHeadingText();
                });
            });
        },
        fitHeadingElement(element, minimum, maximum, singleLineMinimum) {
            if (!element) return;

            const text = element.textContent.trim();
            if (!text) {
                element.style.fontSize = `${maximum}px`;
                return;
            }

            element.style.whiteSpace = 'nowrap';
            element.style.fontSize = `${singleLineMinimum}px`;
            const keepOnOneLine = element.scrollWidth <= element.clientWidth + 1;
            element.style.whiteSpace = keepOnOneLine ? 'nowrap' : '';

            const fits = size => {
                element.style.fontSize = `${size}px`;
                return (
                    element.scrollHeight <= element.clientHeight + 1 &&
                    element.scrollWidth <= element.clientWidth + 1
                );
            };

            let low = keepOnOneLine ? singleLineMinimum : minimum;
            let high = maximum;
            let best = low;
            while (low <= high) {
                const size = Math.floor((low + high) / 2);
                if (fits(size)) {
                    best = size;
                    low = size + 1;
                } else {
                    high = size - 1;
                }
            }
            element.style.fontSize = `${best}px`;
        },
        fitHeadingText() {
            const compact = window.matchMedia('(max-width: 680px)').matches;
            if (compact) {
                [this.$refs.songTitle, this.$refs.songVerse].forEach(element => {
                    if (!element) return;
                    element.style.removeProperty('font-size');
                    element.style.removeProperty('white-space');
                });
                return;
            }

            this.fitHeadingElement(
                this.$refs.songTitle,
                25,
                40,
                32,
            );
            this.fitHeadingElement(
                this.$refs.songVerse,
                13,
                16,
                15,
            );
        },
        fitCurrentSlide() {
            const content = this.$refs.slideshowContent;
            const preferred = Math.min(
                MAX_SLIDESHOW_FONT_SIZE,
                Math.max(
                    4,
                    Number(this.slideshowFontSize) ||
                        DEFAULT_SLIDESHOW_FONT_SIZE,
                ),
            );
            if (!content || !this.currentSlide) {
                this.fittedSlideshowFontSize = preferred;
                this.slideshowFontLimit = MAX_SLIDESHOW_FONT_SIZE;
                return;
            }

            const fits = size => {
                content.style.fontSize = `${size}px`;
                return (
                    content.scrollHeight <= content.clientHeight + 1 &&
                    content.scrollWidth <= content.clientWidth + 1
                );
            };

            let low = 4;
            let high = MAX_SLIDESHOW_FONT_SIZE;
            let best = 4;
            while (low <= high) {
                const size = Math.floor((low + high) / 2);
                if (fits(size)) {
                    best = size;
                    low = size + 1;
                } else {
                    high = size - 1;
                }
            }

            const displayed = this.slideshowStrictSize
                ? preferred
                : Math.min(preferred, best);
            content.style.fontSize = `${displayed}px`;
            this.slideshowFontLimit = best;
            this.fittedSlideshowFontSize = displayed;
            this.scheduleSlideValidation();
        },
        scheduleSlideValidation() {
            if (this.slideValidationFrame) {
                window.cancelAnimationFrame(this.slideValidationFrame);
            }
            this.$nextTick(() => {
                this.slideValidationFrame = window.requestAnimationFrame(() => {
                    this.slideValidationFrame = 0;
                    this.validateAllSlides();
                });
            });
        },
        validateAllSlides() {
            let area = this.$refs.slideshowMeasureArea;
            let content = this.$refs.slideshowMeasureContent;
            if (this.presenterConnected && presenterWindow && !presenterWindow.closed) {
                const presenterArea =
                    presenterWindow.document.getElementById('measure-area');
                const presenterContent =
                    presenterWindow.document.getElementById('measure-content');
                if (presenterArea && presenterContent) {
                    area = presenterArea;
                    content = presenterContent;
                }
            }
            if (!area || !content || this.slideshowSequence.length === 0) {
                this.slideshowOverflowIndexes = [];
                return [];
            }

            const preferred = clamp(
                this.slideshowFontSize,
                4,
                MAX_SLIDESHOW_FONT_SIZE,
            );
            const areaRect = area.getBoundingClientRect();
            const overflowIndexes = [];

            const dimensionsFit = size => {
                content.style.fontSize = `${size}px`;
                return (
                    content.scrollHeight <= content.clientHeight + 1 &&
                    content.scrollWidth <= content.clientWidth + 1
                );
            };

            this.slideshowSequence.forEach((slide, index) => {
                content.textContent = lyricsToPlainText(slide.text);
                let displayed = preferred;

                if (!this.slideshowStrictSize) {
                    let low = 4;
                    let high = MAX_SLIDESHOW_FONT_SIZE;
                    let best = 4;
                    while (low <= high) {
                        const size = Math.floor((low + high) / 2);
                        if (dimensionsFit(size)) {
                            best = size;
                            low = size + 1;
                        } else {
                            high = size - 1;
                        }
                    }
                    displayed = Math.min(preferred, best);
                }

                content.style.fontSize = `${displayed}px`;
                const textRange = content.ownerDocument.createRange();
                textRange.selectNodeContents(content);
                const textRect = textRange.getBoundingClientRect();
                textRange.detach?.();
                const fits =
                    dimensionsFit(displayed) &&
                    textRect.left >= areaRect.left - 2 &&
                    textRect.right <= areaRect.right + 2 &&
                    textRect.top >= areaRect.top - 2 &&
                    textRect.bottom <= areaRect.bottom + 2;
                if (!fits) overflowIndexes.push(index);
            });

            content.textContent = '';
            this.slideshowOverflowIndexes = overflowIndexes;
            return overflowIndexes;
        },
        slideOverflows(index) {
            return this.slideshowOverflowIndexes.includes(index);
        },
        async togglePresenterWindow() {
            if (this.phoneViewport) return;
            if (this.presenterConnected || (presenterWindow && !presenterWindow.closed)) {
                this.closePresenterWindow();
                return;
            }
            if (this.sourceSlides.length === 0) return;
            this.prepareSlideshowOptions();
            this.validateAllSlides();

            this.presenterOpening = true;
            presenterWindow = window.open(
                '',
                'edeno-aidai-presenter',
                'popup=yes,width=1280,height=720,left=40,top=40',
            );
            if (!presenterWindow) {
                this.presenterOpening = false;
                window.alert('Naršyklė užblokavo pristatymo langą. Leiskite iššokančius langus ir bandykite dar kartą.');
                return;
            }

            this.initializePresenterWindow();
            this.presenterConnected = true;
            this.renderPresenterWindow();
            this.scheduleSlideValidation();
            window.setTimeout(() => {
                this.presenterOpening = false;
            }, 1000);

            if (presenterPollTimer) window.clearInterval(presenterPollTimer);
            presenterPollTimer = window.setInterval(() => {
                if (!presenterWindow || presenterWindow.closed) {
                    this.presenterConnected = false;
                    presenterWindow = null;
                    window.clearInterval(presenterPollTimer);
                    presenterPollTimer = null;
                }
            }, 500);

            if (typeof window.getScreenDetails === 'function') {
                try {
                    const details = await window.getScreenDetails();
                    const target = details.screens.find(
                        screen => screen !== details.currentScreen,
                    );
                    if (target && presenterWindow && !presenterWindow.closed) {
                        presenterWindow.moveTo(target.availLeft, target.availTop);
                        presenterWindow.resizeTo(target.availWidth, target.availHeight);
                        window.setTimeout(() => {
                            this.renderPresenterWindow();
                            this.scheduleSlideValidation();
                        }, 150);
                    }
                } catch {
                    // The separate window still works when screen permission is denied.
                }
            }
        },
        initializePresenterWindow() {
            if (!presenterWindow || presenterWindow.closed) return;
            presenterWindow.document.open();
            presenterWindow.document.write(`<!doctype html>
<html lang="lt"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edeno Aidai – skaidrės</title><style>
*{box-sizing:border-box}
html,body{width:100%;height:100%;margin:0;overflow:hidden;font-family:Avenir,Helvetica,Arial,sans-serif}
body{color:#fff;background:radial-gradient(circle at 50% 45%,#263447 0,#111923 48%,#080b10 100%)}
body.light{color:#17130d;background:radial-gradient(circle at 50% 45%,#fff 0,#f4efe6 58%,#e8dfd1 100%)}
#stage{display:grid;grid-template-rows:76px minmax(0,1fr) 82px;width:100vw;height:100vh}
#title{display:flex;align-items:center;justify-content:center;padding:12px 5vw;color:rgba(255,255,255,.72);font-size:clamp(16px,2vw,24px)}
body.light #title{color:rgba(23,19,13,.68)}
#area,#measure-area{display:grid;min-width:0;min-height:0;overflow:hidden}
#measure-area{position:fixed;inset:76px 0 82px;z-index:-1;visibility:hidden;pointer-events:none}
#content,#measure-content{align-self:center;justify-self:stretch;width:100%;min-height:0;height:auto;max-height:100%;overflow:hidden;padding:30px clamp(18px,4vw,72px);font-weight:600;line-height:1.32;text-align:center;text-wrap:balance;white-space:pre-line;overflow-wrap:anywhere;text-shadow:0 3px 16px rgba(0,0,0,.55);transform:translate(var(--offset-x),var(--offset-y));pointer-events:none}
body.light #content,body.light #measure-content{text-shadow:0 2px 10px rgba(75,52,20,.18)}
body.no-wrap #content,body.no-wrap #measure-content{white-space:pre;text-wrap:nowrap;overflow-wrap:normal}
#counter{display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.68);font-size:18px}
body.light #counter{color:rgba(23,19,13,.68)}
.zone{position:fixed;top:0;bottom:0;z-index:5;width:clamp(96px,14vw,260px);padding:0;border:0;color:rgba(255,255,255,.72);background:transparent;cursor:pointer;transition:background .18s ease}
.zone::after{position:absolute;top:50%;opacity:0;font-size:54px;font-weight:300;transform:translateY(-50%);transition:opacity .18s ease,transform .18s ease}
.zone:hover::after{opacity:.82}
.zone.left{left:0}.zone.left::after{content:'‹';left:20px}.zone.left:hover{background:linear-gradient(90deg,rgba(255,255,255,.2),transparent)}.zone.left:hover::after{transform:translate(-3px,-50%)}
.zone.right{right:0}.zone.right::after{content:'›';right:20px}.zone.right:hover{background:linear-gradient(270deg,rgba(255,255,255,.2),transparent)}.zone.right:hover::after{transform:translate(3px,-50%)}
body.light .zone{color:rgba(46,32,13,.72)}
</style></head><body><div id="stage"><div id="title"></div><div id="area"><div id="content"></div></div><div id="counter"></div></div><div id="measure-area"><div id="measure-content"></div></div><button class="zone left" aria-label="Ankstesnė skaidrė"></button><button class="zone right" aria-label="Kita skaidrė"></button></body></html>`);
            presenterWindow.document.close();
            presenterWindow.document.getElementById('area').style.overflow = 'visible';
            const presenterContent = presenterWindow.document.getElementById('content');
            presenterContent.style.overflow = 'visible';
            presenterContent.style.justifySelf = 'stretch';
            presenterContent.style.width = '100%';
            presenterContent.style.boxSizing = 'border-box';
            presenterContent.style.padding = '30px clamp(18px, 4vw, 72px)';
            presenterWindow.document.querySelector('.zone.left').onclick = () =>
                this.previousSlide();
            presenterWindow.document.querySelector('.zone.right').onclick = () =>
                this.nextSlide();
            presenterWindow.addEventListener('keydown', this.onSlideshowKeydown);
            presenterWindow.addEventListener('resize', this.onPresenterResize);
        },
        onPresenterResize() {
            if (!presenterWindow || presenterWindow.closed) return;
            this.renderPresenterWindow();
            this.scheduleSlideValidation();
        },
        renderPresenterWindow() {
            if (!presenterWindow || presenterWindow.closed) return;
            const doc = presenterWindow.document;
            const content = doc.getElementById('content');
            const title = doc.getElementById('title');
            const counter = doc.getElementById('counter');
            if (!content || !title || !counter) return;

            doc.body.classList.toggle('light', this.slideshowTheme === 'light');
            doc.body.classList.toggle('no-wrap', !this.slideshowWrapLines);
            doc.body.style.setProperty('--offset-x', `${this.slideshowOffsetX}vw`);
            doc.body.style.setProperty('--offset-y', `${this.slideshowOffsetY}vh`);
            title.textContent = `${this.song.songId} ${this.song.title}`;
            content.textContent = this.currentSlideText || 'Nėra pasirinktų skaidrių';
            counter.textContent = `${this.slideshowSlides.length ? this.slideshowIndex + 1 : 0} / ${this.slideshowSlides.length}`;

            const preferred = clamp(
                this.slideshowFontSize,
                4,
                MAX_SLIDESHOW_FONT_SIZE,
            );
            let displayed = preferred;
            if (!this.slideshowStrictSize && this.currentSlide) {
                let low = 4;
                let high = MAX_SLIDESHOW_FONT_SIZE;
                let best = 4;
                while (low <= high) {
                    const size = Math.floor((low + high) / 2);
                    content.style.fontSize = `${size}px`;
                    const fits =
                        content.scrollHeight <= content.clientHeight + 1 &&
                        content.scrollWidth <= content.clientWidth + 1;
                    if (fits) {
                        best = size;
                        low = size + 1;
                    } else {
                        high = size - 1;
                    }
                }
                displayed = Math.min(preferred, best);
            }
            content.style.fontSize = `${displayed}px`;
        },
        closePresenterWindow() {
            if (presenterPollTimer) {
                window.clearInterval(presenterPollTimer);
                presenterPollTimer = null;
            }
            if (presenterWindow && !presenterWindow.closed) {
                presenterWindow.removeEventListener(
                    'resize',
                    this.onPresenterResize,
                );
                presenterWindow.close();
            }
            presenterWindow = null;
            this.presenterConnected = false;
            this.presenterOpening = false;
            this.songGalleryOpen = false;
            this.scheduleSlideFit();
        },
        updatePhoneViewport() {
            const isPhone = window.matchMedia('(max-width: 720px)').matches;
            if (isPhone && this.presenterConnected) {
                this.closePresenterWindow();
            }
            this.phoneViewport = isPhone;
            if (isPhone) {
                this.stopSlideshowSettingsDrag();
                this.slideshowSettingsX = null;
                this.slideshowSettingsY = null;
            } else {
                this.clampSlideshowSettingsPosition();
            }
        },
        openSongGallery() {
            if (!this.presenterConnected) return;
            this.slideshowSettingsOpen = false;
            this.songGalleryOpen = true;
            this.songSearch = '';
        },
        selectPresentationSong(songId) {
            if (!songId) return;
            this.songGalleryOpen = false;
            this.songSearch = '';
            this.slideshowIndex = 0;
            if (songId === this.song?.songId) {
                this.renderPresenterWindow();
                return;
            }
            this.$router.push(`/song/${encodeURIComponent(songId)}`);
        },
        presentationSlideTitle(slide, index) {
            return this.sequenceSlideTitle(this.slideshowSlides, slide, index);
        },
        slideOptionTitle(slide, index) {
            return this.sequenceSlideTitle(this.slideshowSequence, slide, index);
        },
        sequenceSlideTitle(slides, slide, index) {
            if (!slide.isChorus) {
                const verseNumber = slides
                    .slice(0, index + 1)
                    .filter(item => !item.isChorus).length;
                return `Posmas ${verseNumber}`;
            }

            let groupStart = index;
            while (
                groupStart > 0 &&
                slides[groupStart]?.chorusPart &&
                slides[groupStart - 1]?.isChorus
            ) {
                groupStart -= 1;
            }

            let groupEnd = groupStart;
            while (
                groupEnd + 1 < slides.length &&
                slides[groupEnd + 1]?.isChorus &&
                slides[groupEnd + 1]?.chorusPart
            ) {
                groupEnd += 1;
            }

            const chorusNumber = Math.max(
                1,
                slides
                    .slice(0, groupStart + 1)
                    .filter(item => item.isChorus && !item.chorusPart).length,
            );
            const partCount = groupEnd - groupStart + 1;
            if (partCount > 1) {
                return `Priegiesmis ${chorusNumber} · ${index - groupStart + 1}/${partCount}`;
            }
            return `Priegiesmis ${chorusNumber}`;
        },
        slideOptionPreview(slide) {
            const firstLine = String(slide.text || '').split(/\r?\n/, 1)[0].trim();
            return firstLine.length > 70 ? `${firstLine.slice(0, 70)}…` : firstLine;
        },
        onFullscreenChange() {
            const wasFullscreen = this.fullscreenActive;
            this.fullscreenActive = Boolean(document.fullscreenElement);

            if (wasFullscreen && !this.fullscreenActive && this.slideshowOpen) {
                if (this.preserveSlideshowOnFullscreenExit) {
                    this.preserveSlideshowOnFullscreenExit = false;
                } else if (this.presenterOpening) {
                    this.presenterOpening = false;
                } else if (this.slideshowSettingsOpen) {
                    this.closeSlideshowSettings();
                    this.$nextTick(() => this.enterSlideshowFullscreen());
                } else {
                    this.closeSlideshow();
                    return;
                }
            }
            if (this.slideshowOpen) {
                this.scheduleSlideFit();
            }
        },
        resetImages() {
            this.imageLoaded = this.imageUrls.map(() => false);
            this.imageErrored = this.imageUrls.map(() => false);
        },
        selectNoteFormat(format) {
            if (!this.availableNoteFormats.includes(format)) return;
            this.preferredNoteFormat = format;
            localStorage.setItem('notesFormat', format);
            this.imageType = format;
            this.notesZoom = 1;
            this.$nextTick(() => this.resetNotesViewport());
        },
        noteFormatLabel,
        async openNotesFullscreen() {
            if (
                this.imageUrls.length === 0 ||
                this.notesFullscreenOpen ||
                this.notesOpening
            ) {
                return;
            }
            if (this.$route.query.notes === 'fullscreen') {
                this.showNotesFullscreen();
                return;
            }

            this.notesOpening = true;
            try {
                await this.$router.push({
                    query: {
                        ...this.$route.query,
                        notes: 'fullscreen',
                    },
                });
                this.notesHistoryOwned = true;
            } finally {
                this.notesOpening = false;
            }
        },
        showNotesFullscreen() {
            if (this.imageUrls.length === 0 || this.notesFullscreenOpen) return;
            this.previousNotesBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            this.notesZoom = 1;
            this.notesFullscreenOpen = true;
            this.$nextTick(() => this.resetNotesViewport());
        },
        closeNotesFullscreen() {
            if (!this.notesFullscreenOpen) return;
            if (this.$route.query.notes === 'fullscreen') {
                if (this.notesHistoryOwned) {
                    this.$router.back();
                } else {
                    const query = { ...this.$route.query };
                    delete query.notes;
                    this.$router.replace({ query });
                }
                return;
            }
            this.finishCloseNotesFullscreen();
        },
        finishCloseNotesFullscreen() {
            if (!this.notesFullscreenOpen) return;
            this.notesFullscreenOpen = false;
            document.body.style.overflow = this.previousNotesBodyOverflow;
        },
        adjustNotesZoom(delta) {
            this.notesZoom = clamp(this.notesZoom + delta, 1, 3);
        },
        resetNotesViewport() {
            this.$nextTick(() => {
                const viewport = this.$refs.notesViewport;
                if (!viewport) return;
                viewport.scrollTop = 0;
                viewport.scrollLeft = 0;
            });
        },
        onImageError(index) {
            // A #2 page missing on the server (e.g. saved data listing pages
            // that are not uploaded yet) shows the song's #1 pages instead,
            // once per song and without changing the remembered choice.
            if (
                this.imageType === 'avif' &&
                !this.avifFallback &&
                this.availableNoteFormats.includes('svg')
            ) {
                this.avifFallback = true;
                this.imageType = 'svg';
                return;
            }
            this.imageLoaded[index] = true;
            this.imageErrored[index] = true;
        },
        audioTypeLabel(type) {
            const savedLabel = String(this.trackLabels[type] || '').trim();
            if (savedLabel) return savedLabel;
            const cleaned = String(type || '')
                .replace(/&/g, ' ir ')
                .replace(/[_-]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            return cleaned
                ? cleaned.charAt(0).toLocaleUpperCase('lt') + cleaned.slice(1)
                : 'Įrašas';
        },
        async fetchTrackLabels() {
            try {
                const separator = config.tracksUrl.includes('?') ? '&' : '?';
                const response = await fetch(
                    `${config.tracksUrl}${separator}t=${Date.now()}`,
                    { cache: 'no-store' },
                );
                if (!response.ok) return;
                const tracks = await response.json();
                if (!Array.isArray(tracks)) return;
                this.trackLabels = Object.fromEntries(
                    tracks
                        .filter(track => track?.name)
                        .map(track => [track.name, track.label || track.name]),
                );
            } catch (error) {
                console.warn('Nepavyko atnaujinti įrašų pavadinimų:', error);
            }
        },
        toggleVolumeControl() {
            this.volumeControlOpen = !this.volumeControlOpen;
            if (this.volumeControlOpen) {
                this.$nextTick(() => this.$refs.volumeSlider?.focus());
            }
        },
        toggleAudioMenu() {
            this.audioMenuOpen = !this.audioMenuOpen;
            if (this.audioMenuOpen) {
                this.volumeControlOpen = false;
                this.$nextTick(() => this.$refs.audioMenuFirst?.focus());
            }
        },
        closeAudioMenu() {
            this.audioMenuOpen = false;
            this.$refs.audioMenu?.querySelector('.song-audio__more-toggle')?.focus();
        },
        // Every speed goes through here: a finite number, two decimals,
        // inside the range (browsers throw on extreme playbackRate values)
        setAudioRate(rate) {
            const value = cleanAudioRate(rate);
            if (value === null) return;
            this.audioRate = value;
            const audio = this.$refs.audioElement;
            if (audio) audio.playbackRate = value;
            try {
                localStorage.setItem('audioRate', String(value));
            } catch {
                // private mode or full storage: the speed holds for this visit
            }
        },
        // Typed speed: "0,85", "0.85", "1,1×" or "85%". Anything else keeps
        // the current speed; the field always shows the speed in use.
        commitRateInput(event) {
            const input = event.target;
            const text = String(input.value || '')
                .trim()
                .replace(/\s+/g, '')
                .replace(',', '.')
                .replace(/[×xX]$/, '');
            let rate = NaN;
            if (/^\d{1,3}%$/.test(text)) {
                rate = Number(text.slice(0, -1)) / 100;
            } else if (/^\d{0,2}(\.\d{1,2})?$/.test(text) && /\d/.test(text)) {
                rate = Number(text);
            }
            if (Number.isFinite(rate) && rate > 0) this.setAudioRate(rate);
            input.value = this.formatRate(this.audioRate);
            if (event.type === 'keydown') input.select();
        },
        // 0.05 steps, kept exact (no 0.8500000001)
        stepAudioRate(direction) {
            const next = Math.round((this.audioRate + direction * 0.05) * 100) / 100;
            this.setAudioRate(Math.min(this.audioRateMax, Math.max(this.audioRateMin, next)));
        },
        formatRate(rate) {
            return `${String(Math.round(Number(rate) * 100) / 100).replace('.', ',')}×`;
        },
        onDocumentPointerDown(event) {
            if (
                this.audioMenuOpen &&
                !this.$refs.audioMenu?.contains(event.target)
            ) {
                this.audioMenuOpen = false;
            }
            if (
                this.volumeControlOpen &&
                !this.$refs.volumeControl?.contains(event.target)
            ) {
                this.volumeControlOpen = false;
            }
        },
        async toggleAudio() {
            const audio = this.$refs.audioElement;
            if (!audio || !this.selectedAudioType) return;
            if (audio.paused) {
                try {
                    await audio.play();
                } catch (error) {
                    console.error('Nepavyko paleisti įrašo:', error);
                }
            } else {
                audio.pause();
            }
        },
        syncAudioMetadata(event) {
            const audio = event?.currentTarget || this.$refs.audioElement;
            if (!audio) return;
            this.audioDuration = Number.isFinite(audio.duration)
                ? audio.duration
                : 0;
            audio.volume = this.audioVolume;
            audio.playbackRate = this.audioRate;
            if (this.repeatAfterReload && event?.type === 'loadedmetadata') {
                this.repeatAfterReload.audio = false;
                this.finishRepeatAfterReload();
            }
        },
        syncAudioTime(event) {
            this.audioCurrentTime = event.currentTarget.currentTime || 0;
            // Also while playing: animation frames pause in a hidden tab
            this.syncTime = this.audioCurrentTime;
            if (this.lyricSync && this.audioPlaying) {
                this.checkFollowing(performance.now());
            }
        },
        async loadSyncFiles() {
            const songId = this.song?.songId || '';
            if (songId !== this.syncFilesSongId) {
                this.syncFiles = {};
                this.syncFileVersions = {};
                this.syncFilesSongId = songId;
                this.audioTypePicked = false;
            }
            // A recording and its timings change together, or the timings alone
            const syncVersionOf = type => String(this.syncVersions[type]?.[songId] ?? '');
            const versionOf = type =>
                `${this.audioVersions[type]?.[songId] ?? ''}.${syncVersionOf(type)}`;
            await Promise.all(
                this.audioTypes
                    .filter(
                        type =>
                            !(type in this.syncFiles) ||
                            this.syncFileVersions[type] !== versionOf(type),
                    )
                    .map(async type => {
                        const version = versionOf(type);
                        let data = null;
                        try {
                            const response = await fetch(
                                lyricSyncUrl(config.audioBase, type, songId, syncVersionOf(type)),
                                { cache: 'no-cache' },
                            );
                            // A missing file may come back as the app page: not JSON
                            if (response.ok) data = await response.json();
                        } catch {
                            data = null; // no timings for this recording (or offline)
                        }
                        if (
                            this.syncFilesSongId === songId &&
                            versionOf(type) === version
                        ) {
                            this.syncFiles = { ...this.syncFiles, [type]: data };
                            this.syncFileVersions = {
                                ...this.syncFileVersions,
                                [type]: version,
                            };
                        }
                    }),
            );
        },
        // The sing-along recording is the default for a song that has one,
        // unless the reader chose another or asked for one in the link.
        preferSingAlong() {
            if (
                this.audioTypePicked ||
                !this.singAlong ||
                this.$route.query.audio ||
                this.audioPlaying ||
                this.audioCurrentTime > 0
            ) {
                return;
            }
            const type = this.syncTypes[0];
            if (type && type !== this.selectedAudioType) this.selectedAudioType = type;
        },
        pickAudioType(type) {
            this.audioTypePicked = true;
            this.selectedAudioType = type;
        },
        audioOptionLabel(type) {
            const label = this.audioTypeLabel(type);
            return this.syncTypes.includes(type) ? `${label} · sinchronizuotas` : label;
        },
        toggleSingAlong() {
            if (this.lyricSync) {
                this.singAlong = false;
                return;
            }
            this.singAlong = true;
            if (!this.syncTypes.includes(this.selectedAudioType)) {
                this.pickAudioType(this.syncTypes[0]);
            }
        },
        // timeupdate fires only about 4 times a second, too late for a word,
        // so the time is read every frame while the recording plays.
        followSyncTime() {
            window.cancelAnimationFrame(this.syncFrame);
            this.syncFrame = 0;
            const audio = this.$refs.audioElement;
            if (!audio || !this.lyricSync) return;
            this.syncTime = audio.currentTime || 0;
            const now = performance.now();
            if (now - this.lastFollowCheck > 300) {
                this.lastFollowCheck = now;
                this.checkFollowing(now);
            }
            if (this.audioPlaying) {
                this.syncFrame = window.requestAnimationFrame(this.followSyncTime);
            }
        },
        lineParts(block, line, text) {
            return splitLineParts(this.lyricSync, block, line, text);
        },
        isSungLine(block, line) {
            return (
                this.sungLine !== null &&
                this.sungLine.block === block &&
                this.sungLine.line === line
            );
        },
        wordClass(block, line, word) {
            if (!this.isSungLine(block, line)) return '';
            if (word === this.sungLine.word) return 'is-current';
            return word < this.sungLine.word ? 'is-past' : '';
        },
        seekToLine(block, line, word) {
            const audio = this.$refs.audioElement;
            const start = seekTime(this.lyricSync, block, line, word, this.syncTime);
            if (!audio || start === null) return;
            audio.currentTime = start;
            this.audioCurrentTime = start;
            this.syncTime = start;
            this.followingLyrics = true;
        },
        seekToSheet(event, page) {
            const audio = this.$refs.audioElement;
            const rect = event.currentTarget.getBoundingClientRect();
            if (!audio || !rect.width || !rect.height) return;
            const start = sheetSeekTime(
                this.lyricSync,
                page,
                (event.clientX - rect.left) / rect.width,
                (event.clientY - rect.top) / rect.height,
                this.syncTime,
            );
            if (start === null) return;
            audio.currentTime = start;
            this.audioCurrentTime = start;
            this.syncTime = start;
            this.followingLyrics = true;
        },
        sungLineElement() {
            return (
                this.$refs.lyricsBody?.querySelector(
                    '.song-line.is-sung, .song-sync-sheet__target',
                ) || null
            );
        },
        // The reader scrolls (wheel, touch, scroll keys, scrollbar): stop
        // leading them until they stay on the sung line again. The page's own
        // scrolling never fires these events.
        onUserScroll(event) {
            if (!this.lyricSync || !this.audioPlaying) return;
            if (event.type === 'keydown' && !SCROLL_KEYS.has(event.key)) return;
            if (event.type === 'mousedown' && event.target !== document.documentElement) {
                return; // only a press on the page's own scrollbar
            }
            const now = performance.now();
            this.followingLyrics = false;
            this.userScrolledAt = now;
            this.sungVisibleSince = 0;
        },
        checkFollowing(now) {
            const element = this.sungLineElement();
            let visible = false;
            if (element) {
                const rect = element.getBoundingClientRect();
                visible = rect.bottom > 0 && rect.top < window.innerHeight - 60;
            }
            this.sungLineOffscreen = Boolean(element) && !visible;
            if (this.followingLyrics) return;
            if (!visible) {
                this.sungVisibleSince = 0;
                return;
            }
            if (!this.sungVisibleSince) this.sungVisibleSince = now;
            if (
                now - this.sungVisibleSince >= FOLLOW_RESUME_MS &&
                now - this.userScrolledAt >= FOLLOW_RESUME_MS
            ) {
                this.followingLyrics = true;
            }
        },
        updatePlayerOffscreen() {
            const panel = this.$refs.audioPanel;
            if (!panel) {
                this.playerOffscreen = false;
                return;
            }
            const rect = panel.getBoundingClientRect();
            // the play button row is the panel's lower half
            this.playerOffscreen = rect.bottom < 60 || rect.top > window.innerHeight - 60;
        },
        resumeFollowing() {
            this.followingLyrics = true;
            this.scrollToSungLine();
        },
        scrollToSungLine() {
            if (!this.followingLyrics) return;
            this.$nextTick(() => {
                const element = this.sungLineElement();
                if (!element) return;
                const reduce = window.matchMedia?.(
                    '(prefers-reduced-motion: reduce)',
                ).matches;
                element.scrollIntoView({
                    block: 'center',
                    behavior: reduce ? 'auto' : 'smooth',
                });
            });
        },
        seekAudio(event) {
            const audio = this.$refs.audioElement;
            if (!audio) return;
            const next = Number(event.target.value) || 0;
            audio.currentTime = next;
            this.audioCurrentTime = next;
        },
        setAudioVolume(event) {
            const next = clamp(event.target.value, 0, 1);
            this.audioVolume = next;
            if (next > 0) this.audioVolumeBeforeMute = next;
            if (this.$refs.audioElement) this.$refs.audioElement.volume = next;
        },
        toggleAudioMute() {
            if (this.audioVolume > 0) {
                this.audioVolumeBeforeMute = this.audioVolume;
                this.audioVolume = 0;
            } else {
                this.audioVolume = this.audioVolumeBeforeMute || 0.85;
            }
            if (this.$refs.audioElement) {
                this.$refs.audioElement.volume = this.audioVolume;
            }
        },
        onAudioVersionChange() {
            this.resetAudioState();
            this.$nextTick(() => {
                const audio = this.$refs.audioElement;
                if (!audio || !this.selectedAudioType) return;
                audio.volume = this.audioVolume;
                audio.load();
            });
        },
        resetAudioState() {
            const audio = this.$refs.audioElement;
            if (audio && !audio.paused) audio.pause();
            this.volumeControlOpen = false;
            this.audioMenuOpen = false;
            this.cancelRepeatAfterReload();
            this.audioPlaying = false;
            this.audioCurrentTime = 0;
            this.audioDuration = 0;
            window.cancelAnimationFrame(this.syncFrame);
            this.syncFrame = 0;
            this.syncTime = 0;
        },
        formatMediaTime(seconds) {
            const safeSeconds = Number.isFinite(Number(seconds))
                ? Math.max(0, Number(seconds))
                : 0;
            const minutes = Math.floor(safeSeconds / 60);
            const remainder = Math.floor(safeSeconds % 60);
            return `${minutes}:${String(remainder).padStart(2, '0')}`;
        },
        audioUrl(type) {
            return withVersion(
                `${config.audioBase}/${type}/${this.song.songId}.mp3`,
                this.audioVersions[type]?.[this.song.songId],
            );
        },
        onAudioEnded(event) {
            if (this.audioLoop) {
                // Repeat from the first verse: the intro plays only the first
                // time. An update that arrived meanwhile is applied here, and
                // the repeat waits for the new file and its new timings.
                const audio = event?.currentTarget || this.$refs.audioElement;
                if (!this.pendingAudioVersions) {
                    this.restartForRepeat(audio);
                    return;
                }
                const urlBefore = this.selectedAudioUrl;
                this.applyPendingAudioVersions();
                const type = this.selectedAudioType;
                const songId = this.song?.songId || '';
                // The version the selected recording's timing file must reach
                // (same form as loadSyncFiles); other recordings don't matter
                const expected = `${this.audioVersions[type]?.[songId] ?? ''}.${String(this.syncVersions[type]?.[songId] ?? '')}`;
                // Not reactive, so the watcher and the timer see this object
                const waiting = markRaw({
                    audio: this.selectedAudioUrl !== urlBefore,
                    sync: this.syncFileVersions[type] !== expected,
                    type,
                    expected,
                    fallback: false,
                    timer: 0,
                });
                // A file that never arrives: repeat from the start after 8 s
                waiting.timer = window.setTimeout(() => {
                    if (this.repeatAfterReload !== waiting) return;
                    waiting.audio = false;
                    waiting.sync = false;
                    waiting.fallback = true;
                    this.finishRepeatAfterReload();
                }, 8000);
                this.repeatAfterReload = waiting;
                this.finishRepeatAfterReload();
                return;
            }
            this.audioPlaying = false;
            this.applyPendingAudioVersions();
        },
        finishRepeatAfterReload() {
            const waiting = this.repeatAfterReload;
            if (!waiting || waiting.audio || waiting.sync) return;
            this.cancelRepeatAfterReload();
            if (!this.audioLoop) return;
            const audio = this.$refs.audioElement;
            if (waiting.fallback) {
                if (!audio) return;
                audio.currentTime = 0;
                audio.play().catch(() => {
                    this.audioPlaying = false;
                });
                return;
            }
            // repeatStart is 0 if the new timings do not fit the lyrics
            this.restartForRepeat(audio);
        },
        cancelRepeatAfterReload() {
            const waiting = this.repeatAfterReload;
            if (waiting?.timer) window.clearTimeout(waiting.timer);
            this.repeatAfterReload = null;
        },
        restartForRepeat(audio) {
            if (!audio) return;
            audio.currentTime = this.repeatStart;
            audio.play().catch(() => {
                this.audioPlaying = false;
            });
        },
        // A changed recording URL makes the element load the new file, so
        // it waits while the current one is playing or part-way through.
        applyPendingAudioVersions() {
            if (!this.pendingAudioVersions) return;
            this.audioVersions = this.pendingAudioVersions;
            this.syncVersions = this.pendingSyncVersions || this.syncVersions;
            this.pendingAudioVersions = null;
            this.pendingSyncVersions = null;
        },
        // A background update imported new data while this song is open
        onDataUpdated() {
            const versions = audioVersionsByType(getTrackTypes());
            const syncVersions = syncVersionsByType(getTrackTypes());
            const audio = this.$refs.audioElement;
            if (audio && (!audio.paused || audio.currentTime > 0)) {
                this.pendingAudioVersions = versions;
                this.pendingSyncVersions = syncVersions;
            } else {
                this.audioVersions = versions;
                this.syncVersions = syncVersions;
                this.pendingAudioVersions = null;
                this.pendingSyncVersions = null;
            }
            this.fetchSongIds();
            this.fetchTrackLabels();
            this.refreshSong();
        },
        // Like fetchSong, but keeps the slide position and open views.
        // A song removed on the server shows the usual "not found" state.
        refreshSong() {
            const requestedSongId = this.songId;
            this.$songs
                .where('songId')
                .equals(requestedSongId)
                .first()
                .then(song => {
                    if (requestedSongId !== this.songId) return;
                    // The slideshow and presenter window read the song
                    // directly; close them before it goes away
                    if (!song) this.closeSlideshow();
                    this.song = song || null;
                    this.prepareSlideshowOptions();
                    this.$nextTick(() => {
                        this.scheduleHeadingFit();
                        this.scheduleSlideFit();
                        this.scheduleSlideValidation();
                        this.renderPresenterWindow();
                    });
                })
                .catch(error => console.error(error));
        },
        fetchSongIds() {
            this.$songs
                .orderBy('id')
                .toArray()
                .then(songs => {
                    this.songIds = songs.map(song => song.songId);
                    this.songCatalog = songs.map(song => ({
                        songId: song.songId,
                        title: song.title,
                    }));
                    if (this.songNumberEditing) {
                        this.songNumberInput = sanitizeSongNumberInput(
                            this.songNumberInput,
                            this.maximumSongNumber,
                        );
                        this.openTypedSong();
                    } else {
                        this.songNumberInput = formatSongNumber(this.songId);
                    }
                })
                .catch(error => console.error(error));
        },
        fetchSong() {
            const requestedSongId = this.songId;
            this.$songs
                .where('songId')
                .equals(requestedSongId)
                .first()
                .then(song => {
                    if (requestedSongId !== this.songId) return;
                    this.song = song || null;
                    this.slideshowIndex = 0;
                    this.slideshowOptions = [];
                    this.prepareSlideshowOptions();
                    this.resetImages();
                    this.$nextTick(() => {
                        this.scheduleHeadingFit();
                        this.scheduleSlideFit();
                        this.scheduleSlideValidation();
                        this.renderPresenterWindow();
                    });
                })
                .catch(error => console.error(error));
        },
        goTo(songId) {
            if (songId) this.$router.push(`/song/${songId}`);
        },
        toggleFavorite() {
            const song = this.song;
            const next = song.favorited ? 0 : 1;
            // By songId: a data update re-creates the rows with new ids,
            // and a click during one must still find its song
            this.$songs
                .where('songId')
                .equals(song.songId)
                .modify({ favorited: next })
                .then(updated => {
                    if (updated) song.favorited = next;
                })
                .catch(error => console.error(error));
        },
        adjustFontSize(delta) {
            this.fontSize = Math.min(72, Math.max(12, this.fontSize + delta));
        },
    },
};
</script>

<style lang="scss">
.image-format-container {
    display: flex;
    align-items: center;
    gap: 6px;
    justify-content: center;
    margin: 0;
}

.image-format-button {
    font-size: 16px;
    line-height: 1.5;
    background-color: transparent;
    border: none;
    border-radius: 20px;
    padding: 8px 15px;
    margin: 0;
    color: var(--app-text);
    transition: background-color 0.3s, color 0.3s;
    font-weight: normal;
}

.image-format-button.selected {
    background-color: var(--app-accent);
    color: #2b2114;
    font-weight: bold;
}

.image-format-button:hover:not(.selected) {
    background-color: var(--app-hover);
    color: var(--app-text);
}

.song-action-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 112px;
    align-items: stretch;
    gap: 12px;
    width: 100%;
    margin: 0 0 16px;
    box-sizing: border-box;

    &--audio-only {
        grid-template-columns: minmax(0, 1fr);
    }
}

.song-audio {
    display: grid;
    align-content: center;
    gap: 16px;
    width: 100%;
    min-width: 0;
    height: 100%;
    margin: 0;
    padding: 16px 18px;
    box-sizing: border-box;
    border: 1px solid var(--app-border);
    border-radius: 18px;
    background: var(--app-surface);
    box-shadow: var(--app-shadow);

    &__header,
    &__controls,
    &__times,
    &__types,
    &__type,
    &__volume {
        display: flex;
        align-items: center;
    }

    &__header {
        min-width: 0;
        align-items: flex-end;
        flex-wrap: nowrap;
        justify-content: flex-start;
        gap: 12px 18px;
    }

    &__selector {
        display: grid;
        min-width: 170px;
        flex: 0 1 240px;
        gap: 7px;

        > span {
            color: var(--app-muted);
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        select {
            min-width: 0;
            width: 100%;
            height: 48px;
            padding: 0 34px 0 12px;
            border: 1px solid var(--app-border);
            border-radius: 10px;
            color: var(--app-text);
            background: var(--app-surface-soft);
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;

            &:focus-visible {
                outline: 2px solid var(--app-accent);
                outline-offset: 2px;
            }

            &:disabled {
                color: var(--app-muted);
                cursor: not-allowed;
                opacity: 0.72;
            }
        }
    }

    &__types {
        min-width: 0;
        flex: 1 1 0;
        align-self: flex-end;
        flex-wrap: nowrap;
        gap: 8px;
    }

    &__type {
        width: 48px;
        min-width: 38px;
        height: 48px;
        flex: 0 1 48px;
        justify-content: center;
        gap: 0;
        padding: 5px;
        box-sizing: border-box;
        border: 1px solid var(--app-border-control);
        border-radius: 11px;
        color: var(--app-text);
        background: var(--app-surface-soft);
        cursor: pointer;
        transition: border-color 0.16s ease, background-color 0.16s ease, color 0.16s ease;

        &:hover {
            border-color: color-mix(in srgb, var(--app-accent) 55%, transparent);
            background: var(--app-hover);
        }

        &.is-selected {
            border-color: var(--app-accent);
            color: #2b2114;
            background: var(--app-accent);
        }

        &--single {
            min-width: 48px;
            flex: 0 0 48px;
            align-self: flex-end;
            cursor: default;
        }
    }

    &__type-icon {
        display: grid;
        width: min(30px, 100%);
        height: auto;
        flex: 0 1 30px;
        aspect-ratio: 1;
        place-items: center;

        .icon-audio,
        img,
        svg {
            width: 100%;
            height: 100%;
            margin: 0;
        }
    }

    &__element {
        display: none;
    }

    &__controls {
        min-width: 0;
        align-items: center;
        gap: 11px;
    }

    &__play {
        display: inline-flex;
        width: 52px;
        height: 52px;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        padding: 0;
        border: 0;
        border-radius: 50%;
        color: #2b2114;
        background: var(--app-accent);
        box-shadow: 0 5px 14px rgba(82, 58, 19, 0.24);
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease;

        &:hover {
            transform: translateY(-1px) scale(1.03);
            box-shadow: 0 7px 18px rgba(82, 58, 19, 0.3);
        }

        &:disabled {
            opacity: 0.58;
            cursor: not-allowed;
            box-shadow: none;

            &:hover {
                transform: none;
                box-shadow: none;
            }
        }
    }

    &__progress,
    &__volume input {
        accent-color: var(--app-accent);
        cursor: pointer;

        &:disabled {
            cursor: not-allowed;
        }
    }

    &__progress {
        width: 100%;
        min-width: 60px;
        margin: 0;
    }

    &__timeline {
        display: grid;
        min-width: 0;
        flex: 1;
        align-self: center;
        gap: 2px;
    }

    &__times {
        justify-content: space-between;
    }

    &__time {
        color: var(--app-muted);
        font-size: 12px;
        font-variant-numeric: tabular-nums;
    }

    &__volume {
        position: relative;
        display: block;
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        align-self: center;
        transform: translateY(-3px);

        input {
            width: 18px;
            height: 62px;
            margin: 0;
            direction: rtl;
            writing-mode: vertical-lr;
        }
    }

    &__volume-toggle {
        display: grid;
        width: 42px;
        height: 42px;
        padding: 0;
        place-items: center;
        border: 1px solid var(--app-border-control);
        border-radius: 11px;
        color: var(--app-muted);
        background: var(--app-surface-soft);
        cursor: pointer;

        &:hover:not(:disabled),
        &[aria-expanded='true'] {
            color: var(--app-text);
            background: var(--app-hover);
        }

        &:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .song-ui-icon {
            width: 20px;
            height: 20px;
        }
    }

    &__volume-popover {
        position: absolute;
        bottom: -2px;
        left: 50%;
        z-index: 12;
        display: grid;
        width: 42px;
        height: 82px;
        padding: 8px 0;
        place-items: center;
        box-sizing: border-box;
        border: 1px solid var(--app-border);
        border-radius: 12px;
        background: var(--app-surface);
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.22);
        transform: translateX(-50%);
    }

    &__mute {
        display: none;
        width: 42px;
        min-width: 42px;
        height: 42px;
        padding: 0;
        place-items: center;
        border: 1px solid var(--app-border-control);
        border-radius: 11px;
        color: var(--app-muted);
        background: var(--app-surface-soft);
        cursor: pointer;

        &:hover:not(:disabled) {
            color: var(--app-text);
            background: var(--app-hover);
        }

        &:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }
    }

    &__play-icon {
        width: 24px;
        height: 24px;
        fill: currentColor;
    }

    &__more {
        position: relative;
        flex: 0 0 auto;
        align-self: center;
        transform: translateY(-3px);
    }

    &__more-toggle {
        display: grid;
        width: 42px;
        height: 42px;
        padding: 0;
        place-items: center;
        border: 1px solid var(--app-border-control);
        border-radius: 11px;
        color: var(--app-muted);
        background: var(--app-surface-soft);
        cursor: pointer;

        &:hover:not(:disabled),
        &[aria-expanded='true'] {
            color: var(--app-text);
            background: var(--app-hover);
        }

        &:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .song-ui-icon {
            width: 20px;
            height: 20px;
            fill: currentColor;
            stroke: none;
        }
    }

    &__menu {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        z-index: 30;
        display: grid;
        width: 232px;
        gap: 2px;
        padding: 6px;
        box-sizing: border-box;
        border: 1px solid var(--app-border);
        border-radius: 14px;
        background: var(--app-surface);
        box-shadow: 0 14px 34px rgba(0, 0, 0, 0.22);
    }

    &__menu-item {
        display: flex;
        width: 100%;
        min-height: 42px;
        align-items: center;
        gap: 10px;
        padding: 0 10px;
        box-sizing: border-box;
        border: 0;
        border-radius: 10px;
        color: var(--app-text);
        background: transparent;
        font: inherit;
        font-size: 14px;
        font-weight: 600;
        text-align: left;
        text-decoration: none;
        cursor: pointer;

        &:hover,
        &:focus-visible {
            background: var(--app-hover);
        }

        .song-ui-icon {
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
            color: var(--app-muted);
        }

        > span:not(.song-audio__switch) {
            flex: 1;
        }
    }

    &__speed-row {
        cursor: default;

        &:hover {
            background: transparent;
        }
    }

    &__stepper {
        display: flex;
        align-items: center;
        gap: 2px;
        padding: 2px;
        border: 1px solid var(--app-border-control);
        border-radius: 10px;
        background: var(--app-surface-soft);

        button {
            width: 30px;
            height: 30px;
            padding: 0;
            border: 0;
            border-radius: 8px;
            color: var(--app-text);
            background: transparent;
            font: inherit;
            font-size: 17px;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;

            &:hover:not(:disabled) {
                background: var(--app-hover);
            }

            &:disabled {
                opacity: 0.35;
                cursor: default;
            }
        }

        .song-audio__rate {
            width: 52px;
            height: 30px;
            padding: 0;
            border: 0;
            border-radius: 8px;
            color: var(--app-text);
            background: transparent;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            text-align: center;
            cursor: text;

            &:hover,
            &:focus {
                background: var(--app-surface);
            }
        }
    }

    &__switch {
        position: relative;
        width: 34px;
        height: 20px;
        flex: 0 0 34px;
        border-radius: 999px;
        background: var(--app-border);
        transition: background 0.15s ease;

        &::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            transition: transform 0.15s ease;
        }
    }

    [aria-checked='true'] > &__switch {
        background: var(--app-accent);

        &::after {
            transform: translateX(14px);
        }
    }

    &__verses {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
    }

    &__verses-label {
        margin-right: 3px;
        color: var(--app-muted);
        font-size: 12px;
        font-weight: 700;
    }

    &__verse {
        min-width: 32px;
        height: 30px;
        padding: 0 8px;
        border: 1px solid var(--app-border-control);
        border-radius: 8px;
        color: var(--app-text);
        background: var(--app-surface-soft);
        font: inherit;
        font-size: 13px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        cursor: pointer;

        &:hover {
            background: var(--app-hover);
        }

        &.is-current {
            border-color: var(--app-accent);
            color: #2b2114;
            background: var(--app-accent);
        }
    }

    // Lift the panel so its menu covers the lyrics panel below
    &.is-menu-open {
        z-index: 40;
    }

    &--empty {
        .song-audio__controls {
            opacity: 0.68;
        }
    }
}

.song-image {
    justify-content: center;
    display: grid;
    margin: 20px;
}

.song-image img {
    max-width: 100%;
    width: auto;
    height: auto;
    shape-rendering: crispEdges;
    image-rendering: optimizeQuality;

    object-fit: cover;
}

.song-image--svg img {
    background: transparent;
}

:root[data-theme='dark'] .song-image--svg img {
    filter: invert(1) hue-rotate(180deg) brightness(1.16) contrast(0.94);
}

.notes-viewer {
    --notes-background: var(--app-background);
    --notes-surface: rgba(255, 253, 248, 0.96);
    --notes-control: #fffdf8;
    --notes-text: #17130d;
    --notes-muted: #716757;
    --notes-border: rgba(45, 34, 19, 0.2);

    position: fixed;
    inset: 0;
    z-index: 11000;
    display: grid;
    grid-template-rows: auto minmax(0, 1fr);
    width: 100vw;
    height: 100vh;
    overflow: hidden;
    color: var(--notes-text);
    background: var(--notes-background);

    &--dark {
        --notes-surface: rgba(24, 31, 42, 0.97);
        --notes-control: #252e3b;
        --notes-text: #f6f1e7;
        --notes-muted: #b9b0a3;
        --notes-border: rgba(255, 255, 255, 0.16);
    }

    &__header,
    &__toolbar,
    &__controls,
    &__formats,
    &__zoom-controls {
        display: flex;
        align-items: center;
    }

    &__header {
        z-index: 3;
        justify-content: space-between;
        gap: 16px;
        min-height: 66px;
        padding: 10px 18px;
        border-bottom: 1px solid var(--notes-border);
        background: var(--notes-surface);
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.1);

        > strong {
            overflow: hidden;
            font-size: 17px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    }

    &__controls,
    &__formats,
    &__zoom-controls {
        gap: 6px;
    }

    &__toolbar {
        gap: 16px;
    }

    &__toolbar button {
        min-width: 40px;
        height: 40px;
        padding: 5px 10px;
        border: 1px solid var(--notes-border);
        border-radius: 10px;
        color: var(--notes-text);
        background: var(--notes-control);
        font-size: 18px;
        cursor: pointer;

        &:disabled {
            opacity: 0.35;
            cursor: default;
        }

        &.selected {
            border-color: #d9b26f;
            color: #271d0f;
            background: #d9b26f;
            font-weight: 700;
        }
    }

    &__zoom {
        min-width: 66px !important;
        font-size: 13px !important;
        font-variant-numeric: tabular-nums;
    }

    &__close {
        display: inline-flex;
        min-width: 86px !important;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border-color: rgba(174, 54, 48, 0.32) !important;
        border-radius: 10px !important;
        color: #8d2f2b !important;
        background: rgba(190, 66, 58, 0.12) !important;
        font-size: 14px !important;
        font-weight: 800;
        line-height: 1;

        &:hover {
            border-color: rgba(174, 54, 48, 0.5) !important;
            background: rgba(190, 66, 58, 0.2) !important;
        }
    }

    &--dark &__close {
        color: #ffaaa4 !important;
        background: rgba(211, 74, 66, 0.18) !important;
    }

    &__viewport {
        min-width: 0;
        min-height: 0;
        overflow: auto;
        padding: 24px clamp(28px, 6vw, 88px);
        scroll-behavior: smooth;
        overscroll-behavior: contain;

        .notes-viewer__pages {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
            width: 100%;
        }

        img {
            display: block;
            max-width: none;
            height: auto;
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 12px 36px rgba(0, 0, 0, 0.2);
            transition: width 0.18s ease;
        }
    }
}

.song {
    .icon-audio {
        display: block;
        margin: 0;
    }
    .image-loader {
        display: inline-block;
        position: relative;
        width: 80px;
        height: 80px;
    }

    .image-loader::after {
        content: ' ';
        display: block;
        width: 64px;
        height: 64px;
        margin: 8px;
        border-radius: 50%;
        border: 6px solid #000;
        border-color: #000 transparent #000 transparent;
        animation: image-loader 1.2s linear infinite;
    }

    @keyframes image-loader {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }
}

.song {
    width: min(920px, 100%);
    margin: 0 auto;
}

.song-ui-icon {
    width: 20px;
    height: 20px;
    flex: 0 0 auto;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.song-panel {
    border: 1px solid var(--app-border);
    border-radius: 20px;
    background: var(--app-surface);
    box-shadow: var(--app-shadow);
}

.song-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 52px;
    margin-bottom: 16px;

    &__back {
        display: inline-flex;
        min-height: 44px;
        align-items: center;
        gap: 8px;
        padding: 0 12px 0 8px;
        border-radius: 12px;
        color: var(--app-muted);
        font-weight: 650;
        text-decoration: none;

        &:hover {
            color: var(--app-text);
            background: var(--app-surface-soft);
        }
    }

    &__actions {
        display: flex;
        gap: 6px;
    }

    &__icon-button {
        display: inline-grid;
        width: 44px;
        min-width: 44px !important;
        height: 44px;
        min-height: 44px !important;
        padding: 0 !important;
        place-items: center;
        border: 0;
        border-radius: 50% !important;
        color: var(--app-muted);
        background: transparent;
        cursor: pointer;

        &:hover {
            color: var(--app-text);
            background: var(--app-surface-soft);
        }

        &.is-active {
            color: var(--app-accent-strong);
            background: var(--app-accent-soft);
        }

        .icon {
            width: 20px;
            height: 20px;
        }
    }
}

.song-heading {
    max-width: 720px;
    margin: 0 auto 20px;
    text-align: center;

    &__number-row {
        display: grid;
        grid-template-columns: 96px 160px 96px;
        align-items: center;
        justify-content: center;
        gap: 16px;
        width: min(420px, 100%);
        margin: 0 auto 10px;
    }

    &__number {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: var(--app-accent-strong);
        line-height: 1;
    }

    &__navigation {
        // Holding it on a phone runs through hymns: no text selection,
        // no long-press menu
        -webkit-touch-callout: none;
        user-select: none;
        touch-action: manipulation;
        display: inline-flex;
        width: 100%;
        min-width: 0;
        min-height: 44px;
        align-items: center;
        gap: 5px;
        padding: 0 10px;
        border: 0;
        border-radius: 12px;
        color: var(--app-muted);
        background: transparent;
        cursor: pointer;
        transform: translateY(10px);
        transition: color 0.16s ease, background-color 0.16s ease;

        strong {
            width: 5.25ch;
            flex: 0 0 5.25ch;
            overflow: hidden;
            color: var(--app-accent-strong);
            font-size: 15px;
            font-variant-numeric: tabular-nums;
            text-align: center;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        &:hover:not(:disabled) {
            color: var(--app-text);
            background: var(--app-surface-soft);
        }

        &:disabled {
            visibility: hidden;
        }

        &--previous {
            justify-content: flex-end;
        }

        &--next {
            justify-content: flex-start;
        }
    }

    &__number-label {
        margin-bottom: 4px;
        color: var(--app-muted);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    &__number-value {
        display: block;
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        padding: 0 4px;
        border: 1px solid transparent;
        border-radius: 10px;
        outline: 0;
        font-family: Georgia, 'Times New Roman', serif;
        font-size: clamp(42px, 7vw, 58px);
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.04em;
        line-height: 1;
        color: inherit;
        background: transparent;
        caret-color: var(--app-accent-strong);
        text-align: center;
        white-space: nowrap;
        appearance: none;
        transition: border-color 0.16s ease, background-color 0.16s ease,
            box-shadow 0.16s ease;

        &:hover {
            background: var(--app-surface-soft);
        }

        &:focus {
            border-color: var(--app-accent);
            background: var(--app-surface);
            box-shadow: 0 0 0 3px var(--app-accent-soft);
        }
    }

    h1 {
        display: grid;
        height: clamp(60px, 6vw, 68px);
        place-items: center;
        overflow: hidden;
        margin: 0;
        font-family: Georgia, 'Times New Roman', serif;
        font-size: clamp(30px, 5vw, 45px);
        font-weight: 600;
        line-height: 1.1;
        text-wrap: balance;
    }

    &__verse {
        display: flex;
        height: 32px;
        align-items: center;
        justify-content: center;
        max-width: 610px;
        overflow: hidden;
        margin: 0 auto;
        color: var(--app-muted);
        font-family: Georgia, 'Times New Roman', serif;
        font-size: 16px;
        line-height: 1.5;
    }
}

.song-switcher {
    display: grid;
    min-width: 0;
    height: 100%;
    margin: 0;

    &__slideshow {
        display: flex;
        width: 100%;
        min-height: 100%;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 9px;
        padding: 18px 14px;
        box-sizing: border-box;
        border: 1px solid color-mix(in srgb, var(--app-accent) 34%, transparent);
        border-radius: 18px;
        color: var(--app-accent-strong);
        background: var(--app-accent-soft);
        box-shadow: var(--app-shadow);
        font-size: 15px;
        font-weight: 750;
        cursor: pointer;

        .song-ui-icon {
            width: 24px;
            height: 24px;
        }

        &:hover {
            border-color: color-mix(in srgb, var(--app-accent) 55%, transparent);
            color: var(--app-accent-strong);
            background: var(--app-surface-soft);
        }
    }
}

.song-audio.song-panel {
    position: relative;
    width: 100%;
    margin: 0;
    box-sizing: border-box;
}

.song-lyrics {
    margin-bottom: 16px;
    overflow: hidden;

    &__header {
        display: flex;
        min-height: 64px;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 10px 18px;
        border-bottom: 1px solid var(--app-border);

        h2 {
            margin: 0;
            font-size: 16px;
        }
    }

    &__text-size {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        padding: 3px;
        border-radius: 12px;
        background: var(--app-surface-soft);

        button {
            display: grid;
            min-width: 40px;
            height: 38px;
            padding: 0;
            place-items: center;
            border: 0;
            border-radius: 9px;
            color: var(--app-text);
            background: transparent;
            font-weight: 800;
            cursor: pointer;

            &:hover {
                background: var(--app-surface);
            }
        }

        span {
            min-width: 46px;
            color: var(--app-muted);
            font-size: 11px;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
    }
}

.song .song__body {
    display: block;
    width: fit-content;
    max-width: 100%;
    margin: 0 auto;
    padding: clamp(28px, 6vw, 56px) 24px clamp(38px, 8vw, 72px);
    box-sizing: border-box;
    font-family: Georgia, 'Times New Roman', serif;
    line-height: 1.7;
    text-align: left;
}

.song-stanza {
    display: grid;
    grid-template-columns: clamp(38px, 1.35em, 72px) minmax(0, 1fr);
    column-gap: clamp(10px, 0.4em, 20px);
    margin: 0 0 1.7em;

    &:last-child {
        margin-bottom: 0;
    }

    &__number {
        color: var(--app-accent-strong);
        font-family: Avenir, Helvetica, Arial, sans-serif;
        font-size: 0.82em;
        font-weight: 800;
        line-height: 2.05;
        text-align: right;
    }

    &__text {
        min-width: 0;
        white-space: pre-line;
    }
}

.song-chorus {
    margin: 0.25em 0 1.8em 3.1em;
    padding: 0.8em 0 0.8em 1.1em;
    border-left: 3px solid var(--app-accent);

    &__label {
        display: block;
        margin-bottom: 0.45rem;
        color: var(--app-accent-strong);
        font-family: Avenir, Helvetica, Arial, sans-serif;
        font-size: 0.58em;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    &__text {
        white-space: pre-line;
    }
}

// One lyric line; with a recording's timings the sung line is highlighted
// and a tap jumps the recording to that line.
.song-line {
    display: block;
    margin: 0 -0.35em;
    padding: 0 0.35em;
    border-radius: 0.35em;
    transition:
        background-color 0.25s ease,
        box-shadow 0.25s ease;

    .song__body.is-synced & {
        cursor: pointer;
    }

    &.is-sung {
        background: var(--app-accent-soft);
        box-shadow: inset 3px 0 0 var(--app-accent);
    }
}

// The word being sung now, and the words of this line already sung
.song-word {
    border-radius: 0.2em;
    transition:
        background-color 0.15s ease,
        color 0.15s ease;

    .song__body.is-synced & {
        cursor: pointer;
    }

    &.is-past {
        color: var(--app-accent-strong);
    }

    &.is-current {
        margin: 0 -0.12em;
        padding: 0 0.12em;
        background: var(--app-accent);
        color: #fff;
        box-decoration-break: clone;
        -webkit-box-decoration-break: clone;
    }
}

:root[data-theme='dark'] .song-word.is-current {
    color: #1a2027;
}

.song-lyrics__follow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
    margin-right: 12px;
    padding: 6px 10px;
    border: 1px solid var(--app-border);
    border-radius: 999px;
    background: var(--app-surface);
    color: var(--app-text);
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;

    &-track {
        position: relative;
        width: 30px;
        height: 18px;
        border-radius: 999px;
        background: var(--app-surface-soft);
        transition: background-color 0.2s ease;

        &::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--app-muted);
            transition: transform 0.2s ease;
        }
    }

    &.is-on {
        border-color: var(--app-accent);
    }

    &.is-on &-track {
        background: var(--app-accent);

        &::after {
            background: #fff;
            transform: translateX(12px);
        }
    }

    // No timings for the open view: still switchable (the text tab uses it),
    // but greyed out so it does not promise a band on these notes
    &.is-unmapped {
        border-style: dashed;
        border-color: var(--app-border);
        color: var(--app-muted);
        opacity: 0.6;
    }

    &.is-unmapped &-track {
        background: var(--app-surface-soft);

        &::after {
            background: var(--app-muted);
        }
    }
}

.song-lyrics__tabs {
    display: inline-flex;
    margin-right: 12px;
    padding: 2px;
    border: 1px solid var(--app-border);
    border-radius: 999px;
    background: var(--app-surface-soft);

    button {
        padding: 4px 10px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: var(--app-muted);
        font: inherit;
        font-size: 15px;
        font-weight: 800;
        cursor: pointer;

        &.is-selected {
            background: var(--app-surface);
            color: var(--app-text);
            box-shadow: var(--app-shadow-small);
        }
    }
}

// Sing-along on the sheet music: the pages in place of the text, a band over
// the system being played and a marker on its bar
.song-sync-sheet {
    display: grid;
    gap: 12px;
    padding: 12px;

    &__toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 12px;
    }

    &__status {
        flex: 1 1 auto;
        color: var(--app-muted);
        font-size: 13px;
        font-weight: 700;

        &.is-on {
            color: var(--app-accent-strong);
        }
    }

    &__fullscreen {
        width: 36px;
        height: 36px;
        border: 1px solid var(--app-border);
        border-radius: 10px;
        background: var(--app-surface);
        color: var(--app-text);
        font-size: 18px;
        cursor: pointer;
    }

    &__page {
        position: relative;
        overflow: hidden;
        border-radius: 8px;
        background: #fff;
        cursor: pointer;

        img {
            display: block;
            width: 100%;
            height: auto;
            user-select: none;
        }
    }

    // Dark theme: the SVG is inverted to light notes (see .song-image--svg),
    // so its page must not be white paper, or the notes wash out
    :root[data-theme='dark'] &.song-image--svg &__page {
        background: var(--app-surface);
    }

    &__target {
        position: absolute;
        pointer-events: none;
        visibility: hidden;
    }

    &__system,
    &__bar {
        position: absolute;
        pointer-events: none;
        transition:
            top 0.3s ease,
            height 0.3s ease,
            left 0.25s ease,
            width 0.25s ease;
    }

    &__system {
        border-left: 3px solid var(--app-accent);
        border-radius: 6px;
        background: rgba(193, 139, 58, 0.1);
    }

    &__bar {
        border-radius: 4px;
        background: rgba(193, 139, 58, 0.3);
    }

    &__label {
        position: absolute;
        top: 2px;
        left: 6px;
        padding: 1px 7px;
        border-radius: 999px;
        background: var(--app-accent);
        color: #fff;
        font-family: Avenir, Helvetica, Arial, sans-serif;
        font-size: 11px;
        font-weight: 800;
    }
}

// Compact player above the bottom navigation, while synchronising with the
// real player scrolled away (phones, tablets and desktop alike)
.song-mini-player {
    position: fixed;
    left: 50%;
    bottom: calc(max(10px, env(safe-area-inset-bottom)) + 76px);
    z-index: 30;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    gap: 10px;
    width: min(560px, calc(100% - 24px));
    padding: 8px 12px;
    transform: translateX(-50%);
    border: 1px solid var(--app-border);
    border-radius: 16px;
    background: var(--app-nav);
    box-shadow: var(--app-shadow-small);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);

    &__play {
        display: grid;
        width: 40px;
        height: 40px;
        padding: 0;
        place-items: center;
        border: 0;
        border-radius: 50%;
        background: var(--app-accent);
        color: #2b2114;
        cursor: pointer;

        svg {
            width: 20px;
            height: 20px;
            fill: currentColor;
        }
    }

    &__info {
        display: grid;
        min-width: 0;

        strong {
            overflow: hidden;
            font-size: 13px;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        input {
            width: 100%;
            accent-color: var(--app-accent);
        }
    }

    &__words {
        overflow: hidden;
        color: var(--app-muted);
        font-size: 13px;
        font-style: italic;
        white-space: nowrap;
        text-overflow: ellipsis;
    }
}

.song-audio__sung {
    margin: 6px 0 0;
    min-width: 0;
    overflow: hidden;
    color: var(--app-muted);
    font-size: 14px;
    font-style: italic;
    white-space: nowrap;
    text-overflow: ellipsis;

    strong {
        color: var(--app-accent-strong);
        font-style: normal;
    }
}

.song-mini-player {
    &__time {
        color: var(--app-muted);
        font-size: 12px;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
}

@media (max-width: 420px) {
    .song-mini-player__time {
        display: none;
    }

    .song-lyrics__tabs button {
        padding: 4px 7px;
        font-size: 13px;
    }

    .song-lyrics__follow {
        gap: 6px;
        margin-right: 0;
        padding: 5px 8px;
        font-size: 12px;
    }

    // keep the switch on the tabs' line on phones (text size wraps below)
    .song-lyrics__tabs {
        margin-right: 0;
    }

    header.song-lyrics__header {
        column-gap: 8px;
        padding-right: 8px;
        padding-left: 8px;
    }
}

.song-lyrics__tabs button {
    white-space: nowrap;
}

// The recording choice: the chosen one's full name on top, one row of buttons below
.song-audio .song-audio__header {
    display: grid;
    grid-template-areas: 'selector' 'types';
    grid-template-columns: minmax(0, 1fr);
    align-items: start;
    gap: 8px;
}

.song-audio .song-audio__selector {
    grid-area: selector;
    min-width: 0;
    width: 100%;
    flex: none;
    gap: 2px;
}

.song-audio__current {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 8px;
    color: var(--app-text);
    font-size: 15px;
    font-weight: 800;

    span {
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
    }
}

.song-audio__sync-badge {
    flex: 0 0 auto;
    padding: 1px 8px;
    border-radius: 999px;
    background: var(--app-accent-soft);
    color: var(--app-accent-strong);
    font-size: 11px;
    font-style: normal;
    font-weight: 800;
}

.song-audio .song-audio__types {
    grid-area: types;
    justify-content: flex-start;
    gap: 8px;
    overflow-x: auto;
    padding: 4px 6px 6px 2px;
    scrollbar-width: none;
}

.song-audio .song-audio__type {
    flex: 0 0 auto;
}

.song-audio .song-audio__type--single {
    grid-area: types;
    justify-self: start;
}

// Lyrics header: tabs, switch and text size wrap onto a second row on narrow screens
.song-lyrics__header {
    flex-wrap: wrap;
    row-gap: 8px;
}

.song-lyrics__back.is-raised {
    bottom: calc(max(10px, env(safe-area-inset-bottom)) + 140px);
}

.song-lyrics__back {
    position: fixed;
    left: 50%;
    bottom: 96px;
    z-index: 20;
    transform: translateX(-50%);
    padding: 10px 16px;
    border: 0;
    border-radius: 999px;
    background: var(--app-accent);
    color: #fff;
    box-shadow: var(--app-shadow-small);
    font: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

// A recording with lyric timings: ringed and badged in the selector
.song-audio__type.is-singalong {
    position: relative;
    box-shadow: 0 0 0 2px var(--app-accent);
}

.song-audio__singalong-badge {
    position: absolute;
    right: -6px;
    bottom: -6px;
    padding: 1px 4px;
    border-radius: 6px;
    background: var(--app-accent);
    color: #2b2114;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 10px;
    font-weight: 700;
    line-height: 1.3;
}

// Seek bar in the player and the mini player: played part in the accent,
// the rest a warm grey from the palette (Chrome would otherwise draw the
// rest near-black next to a light accent colour)
.song-seek {
    --seek-track: color-mix(in srgb, var(--app-muted) 32%, var(--app-surface));
    // Thin gold on a light panel needs a darker edge to stand out (Radix:
    // step 9 is for solid areas); the dark theme's gold is bright enough
    --seek-thumb-edge: #8f5f1c;

    height: 18px;
    margin: 0;
    background: transparent;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;

    &::-webkit-slider-runnable-track {
        height: 6px;
        border-radius: 999px;
        background: linear-gradient(
            to right,
            var(--app-accent) var(--progress, 0%),
            var(--seek-track) var(--progress, 0%)
        );
    }

    &::-moz-range-track {
        height: 6px;
        border-radius: 999px;
        background: var(--seek-track);
    }

    &::-moz-range-progress {
        height: 6px;
        border-radius: 999px;
        background: var(--app-accent);
    }

    &::-webkit-slider-thumb {
        width: 16px;
        height: 16px;
        margin-top: -5px;
        border: 2px solid var(--seek-thumb-edge);
        border-radius: 50%;
        background: var(--app-accent);
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
        -webkit-appearance: none;
    }

    &::-moz-range-thumb {
        width: 12px;
        height: 12px;
        border: 2px solid var(--seek-thumb-edge);
        border-radius: 50%;
        background: var(--app-accent);
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
    }

    &:focus-visible {
        outline: 3px solid var(--app-focus);
        outline-offset: 3px;
        border-radius: 999px;
    }

    &:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }
}

:root[data-theme='dark'] .song-seek {
    --seek-thumb-edge: var(--app-surface);
}

@media (prefers-reduced-motion: reduce) {
    .song-line,
    .song-word,
    .song-sync-sheet__system,
    .song-sync-sheet__bar,
    .song-lyrics__follow-track,
    .song-lyrics__follow-track::after {
        transition: none;
    }
}

.song-notes.song-panel {
    width: 100%;
    margin: 0 0 16px;
    overflow: hidden;
}

.song-notes--unsupported p {
    margin: 0;
    padding: 14px 16px;
    color: var(--app-muted);
    font-size: 14px;
}

.song-notes {
    &__summary {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        padding: 10px;
    }

    &__main {
        display: grid;
        grid-template-columns: 46px minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        min-height: 60px;
        padding: 4px 10px;
        border: 0;
        border-radius: 13px;
        color: var(--app-text);
        background: transparent;
        text-align: left;
        cursor: pointer;

        &:hover {
            background: var(--app-surface-soft);
        }
    }

    &__icon {
        display: grid;
        width: 46px;
        height: 46px;
        place-items: center;
        border-radius: 13px;
        color: var(--app-accent-strong);
        background: var(--app-accent-soft);
        font-size: 21px;
    }

    &__copy {
        min-width: 0;

        strong,
        small {
            display: block;
        }

        small {
            margin-top: 3px;
            color: var(--app-muted);
        }
    }

    &__chevron {
        font-size: 21px;
        transition: transform 0.18s ease;
    }

    &__main[aria-expanded='true'] &__chevron {
        transform: rotate(180deg);
    }

    &__fullscreen {
        display: inline-flex;
        min-height: 54px;
        align-items: center;
        align-self: center;
        gap: 9px;
        padding: 7px 14px;
        border: 0;
        border-radius: 11px;
        color: var(--app-text);
        background: var(--app-surface-soft);
        text-align: left;
        cursor: pointer;

        &:hover {
            background: var(--app-hover);
        }
    }

    &__fullscreen-icon {
        font-size: 21px;
        line-height: 1;
    }

    &__fullscreen-copy {
        strong,
        small {
            display: block;
        }

        strong {
            font-size: 13px;
            font-weight: 800;
        }

        small {
            margin-top: 2px;
            color: var(--app-muted);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
    }

    &__content {
        padding: 4px 20px 22px;
        border-top: 1px solid var(--app-border);
    }

    &__format-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        color: var(--app-muted);
        font-size: 13px;
    }

    &__single-format {
        color: var(--app-text);
    }
}

.song-notes .image-format-container {
    gap: 3px;
    padding: 3px;
    border-radius: 10px;
    background: var(--app-surface-soft);
}

.song-notes .image-format-button {
    min-width: 52px;
    min-height: 34px;
    padding: 4px 9px;
    border: 0;
    border-radius: 8px;
    box-shadow: none;
    color: var(--app-muted);
    background: transparent;
    font-size: 13px;

    &.selected {
        color: var(--app-text);
        background: var(--app-surface);
        box-shadow: 0 2px 7px rgba(0, 0, 0, 0.08);
    }
}

.song-notes .song-image {
    margin: 8px 0 0;
}

.song-details {
    display: grid;
    grid-template-columns: 48px minmax(0, 1fr);
    gap: 14px;
    padding: 18px 20px;
    box-shadow: 0 7px 20px rgba(65, 49, 27, 0.08);

    &__icon {
        display: grid;
        width: 46px;
        height: 46px;
        place-items: center;
        border-radius: 13px;
        color: var(--app-muted);
        background: var(--app-surface-soft);
        font-family: Georgia, 'Times New Roman', serif;
        font-size: 20px;
        font-style: italic;
        font-weight: 700;
    }

    h2 {
        margin: 1px 0 8px;
        font-size: 15px;
    }

    &__content {
        color: var(--app-muted);
        font-size: 13px;
        line-height: 1.65;
    }
}

.notes-viewer--dark.notes-viewer--svg .notes-viewer__viewport img {
    background: transparent;
    filter: invert(1) hue-rotate(180deg) brightness(1.16) contrast(0.94);
}

.notes-viewer--svg .notes-viewer__viewport img {
    background: transparent;
    box-shadow: none;
}

@media (max-width: 720px) {
    .song-action-row,
    .song-action-row--audio-only {
        grid-template-columns: minmax(0, 1fr);
        justify-content: stretch;
        gap: 10px;
    }

    .song-switcher {
        width: 100%;

        &__slideshow {
            min-height: 56px;
            flex-direction: row;
            padding: 12px 14px;
        }
    }
}

@media (max-width: 560px) {
    .song-audio {
        grid-template-columns: 1fr;
        gap: 13px;
        padding: 14px;

        &__controls {
            gap: 7px;
        }

        &__play {
            width: 46px;
            height: 46px;
        }
    }

    .song-image {
        margin: 14px 8px;
    }

    .notes-viewer {
        &__header {
            position: relative;
            align-items: stretch;
            flex-direction: column;
            gap: 0;
            min-height: 0;
            padding: 6px 8px 8px;

            > strong {
                display: block;
                height: 34px;
                padding-right: 100px;
                font-size: 15px;
                line-height: 34px;
            }
        }

        &__toolbar {
            display: block;
            margin-top: 3px;
        }

        &__controls {
            display: grid;
            width: 100%;
            min-width: 0;
            gap: 4px;
        }

        &__formats,
        &__zoom-controls {
            justify-content: center;
        }

        &__close {
            position: absolute;
            top: 6px;
            right: 8px;
        }

        &__toolbar button {
            min-width: 34px;
            height: 34px;
            padding: 3px 8px;
        }

        &__viewport {
            padding: 14px 18px;
        }
    }
}

@media (max-width: 680px) {
    .song-topbar {
        margin-bottom: 10px;
    }

    .song-heading {
        margin-bottom: 8px;
        padding: 0 8px;

        &__number-row {
            grid-template-columns: minmax(0, 1fr) 120px minmax(0, 1fr);
            gap: 4px;
            margin-bottom: 6px;
        }

        &__navigation {
            padding: 0 6px;
            transform: translateY(8px);

            strong {
                font-size: 13px;
            }
        }

        h1 {
            height: auto;
            min-height: 30px;
            padding: 2px 0;
            overflow: visible;
            font-size: clamp(16px, 4.5vw, 18px);
            line-height: 1.1;
        }

        &__verse {
            height: auto;
            min-height: 26px;
            margin-top: 2px;
            font-size: 12.5px;
            line-height: 1.35;
        }
    }

    .song-action-row:not(.song-action-row--audio-only) {
        grid-template-columns: minmax(0, 1fr) 48px;
        align-items: stretch;
        gap: 8px;
    }

    .song-action-row--audio-only {
        grid-template-columns: minmax(0, 1fr);
    }

    .song-switcher {
        width: auto;
        height: 100%;

        &__slideshow {
            width: 100%;
            min-height: 100%;
            justify-content: center;
            gap: 0;
            padding: 0;
            border-radius: 16px;
            font-size: 0;

            > span {
                display: none;
            }

            .song-ui-icon {
                width: 22px;
                height: 22px;
            }
        }
    }

    .song-audio.song-panel {
        grid-template-columns: 1fr;
        gap: 8px;
        padding: 10px;
        border-radius: 16px;
    }

    .song-audio {
        &__header {
            display: grid;
            grid-template-areas: 'selector types';
            grid-template-columns: minmax(112px, 1fr) auto;
            align-items: end;
            gap: 8px;
        }

        &__types {
            grid-area: types;
            justify-content: flex-end;
            gap: 4px;
        }

        &__selector {
            grid-area: selector;
            min-width: 0;
            width: 100%;
            gap: 2px;

            > span {
                font-size: 10px;
            }

            select {
                height: 34px;
                padding-right: 25px;
                font-size: 12px;
            }
        }

        &__type {
            width: 34px;
            min-width: 34px;
            height: 34px;
            flex-basis: 34px;
            min-height: 34px;
            justify-content: center;
            gap: 0;
            padding: 4px;
            border-radius: 10px;

            &--single {
                grid-area: types;
                justify-self: end;
            }
        }

        &__type-icon {
            width: 22px;
            height: 22px;
            flex-basis: 22px;

            .icon-audio,
            img,
            svg {
                width: 22px;
                height: 22px;
            }
        }

        &__controls {
            display: grid;
            grid-template-columns: auto minmax(64px, 1fr) 36px 36px;
            align-items: center;
            gap: 6px;
        }

        &__play {
            width: 44px;
            height: 44px;
        }

        &__more {
            transform: none;
        }

        &__more-toggle {
            width: 36px;
            height: 42px;
        }

        &__timeline {
            width: 100%;
        }

        &__volume {
            display: none;
        }

        &__mute {
            display: grid;
            width: 36px;
            min-width: 36px;
            height: 42px;
        }
    }

    .song-lyrics {
        &__header {
            min-height: 58px;
            padding: 8px 12px;
        }
    }

    .song .song__body {
        padding: 32px 16px 48px 10px;
        line-height: 1.65;
    }

    .song-stanza {
        grid-template-columns: 2em minmax(0, 1fr);
        column-gap: 0.55em;
    }

    .song-chorus {
        margin-left: 2.55em;
    }

    .song-notes {
        &__summary {
            grid-template-columns: 1fr;
            gap: 4px;
            padding: 7px;
        }

        &__main {
            grid-template-columns: 42px minmax(0, 1fr) auto;
            min-height: 56px;
            padding: 4px 7px;
        }

        &__icon {
            width: 42px;
            height: 42px;
        }

        &__fullscreen {
            width: 100%;
            justify-content: center;
        }

        &__content {
            padding: 4px 10px 14px;
        }

        &__format-row {
            padding-right: 4px;
            padding-left: 4px;
        }
    }

    .song-details {
        grid-template-columns: 42px minmax(0, 1fr);
        gap: 11px;
        padding: 15px;

        &__icon {
            width: 42px;
            height: 42px;
        }
    }
}

@media (max-width: 390px) {
    .song-topbar__back {
        width: 44px;
        justify-content: center;
        padding: 0;

        span {
            display: none;
        }
    }

    .song-lyrics__text-size > span {
        display: none;
    }
}

.lyrics-show {
    --lyrics-show-background:
        radial-gradient(circle at 50% 45%, #263447 0, #111923 48%, #080b10 100%);
    --lyrics-show-text: #fff;
    --lyrics-show-muted: rgba(255, 255, 255, 0.72);
    --lyrics-show-border: rgba(255, 255, 255, 0.35);
    --lyrics-show-control: rgba(255, 255, 255, 0.1);
    --lyrics-show-panel: rgba(18, 25, 35, 0.98);
    --lyrics-show-panel-soft: rgba(255, 255, 255, 0.08);
    --lyrics-show-shadow: 0 3px 16px rgba(0, 0, 0, 0.55);
    --lyrics-show-hover: rgba(255, 255, 255, 0.025);

    position: fixed;
    inset: 0;
    z-index: 10000;
    display: grid;
    grid-template-rows: 76px minmax(0, 1fr) 82px;
    width: 100vw;
    height: 100vh;
    box-sizing: border-box;
    overflow: hidden;
    color: var(--lyrics-show-text);
    background: var(--lyrics-show-background);

    &--light {
        --lyrics-show-background:
            radial-gradient(circle at 50% 45%, #fff 0, #f4efe6 58%, #e8dfd1 100%);
        --lyrics-show-text: #17130d;
        --lyrics-show-muted: rgba(23, 19, 13, 0.68);
        --lyrics-show-border: rgba(23, 19, 13, 0.28);
        --lyrics-show-control: rgba(255, 255, 255, 0.72);
        --lyrics-show-panel: rgba(255, 253, 248, 0.98);
        --lyrics-show-panel-soft: rgba(67, 48, 20, 0.07);
        --lyrics-show-shadow: 0 2px 10px rgba(75, 52, 20, 0.18);
        --lyrics-show-hover: rgba(67, 48, 20, 0.035);
    }

    &__click-zone {
        position: absolute;
        top: 0;
        bottom: 0;
        z-index: 1;
        width: 50%;
        padding: 0;
        border: 0;
        outline: 0;
        background: transparent;
        cursor: pointer;

        &--left {
            left: 0;
        }

        &--right {
            right: 0;
        }

        &:disabled {
            cursor: default;
        }

        &:not(:disabled):hover {
            background: var(--lyrics-show-hover);
        }
    }

    &__close,
    &__settings-button,
    &__presenter-button {
        position: absolute;
        top: 18px;
        z-index: 4;
        width: 48px;
        height: 48px;
        padding: 0;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 50%;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-control);
        cursor: pointer;
    }

    &__close {
        right: 22px;
        font-size: 34px;
        line-height: 42px;
    }

    &__settings-button {
        right: 82px;
        font-size: 27px;
        line-height: 44px;
    }

    &__presenter-button {
        right: 142px;
        font-size: 28px;
        line-height: 42px;

        &:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }

        &.is-active {
            border-color: #d9b26f;
            color: #17130d;
            background: #d9b26f;
        }
    }

    &__songs-button {
        position: absolute;
        top: 18px;
        left: 22px;
        z-index: 4;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 48px;
        padding: 0 16px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 24px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-control);
        font-weight: 700;
        cursor: pointer;
    }

    &__header {
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 14px;
        min-height: 76px;
        padding: 14px 80px;
        box-sizing: border-box;
        color: var(--lyrics-show-muted);
        font-size: clamp(16px, 2vw, 24px);
        text-align: center;
        pointer-events: none;

        strong {
            padding: 5px 11px;
            border-radius: 999px;
            color: #1b1408;
            background: #d9b26f;
            font-size: 0.7em;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
    }

    &--controller &__header {
        padding-right: 210px;
        padding-left: 160px;
    }

    &__stage {
        z-index: 2;
        display: grid;
        min-width: 0;
        min-height: 0;
        overflow: visible;
        pointer-events: none;
    }

    &__content {
        z-index: 2;
        align-self: center;
        justify-self: stretch;
        width: 100%;
        min-height: 0;
        height: auto;
        max-height: 100%;
        overflow: visible;
        padding: 30px clamp(18px, 4vw, 72px);
        box-sizing: border-box;
        font-size: var(--lyrics-font-size, 36px);
        font-weight: 600;
        line-height: 1.32;
        text-align: center;
        text-wrap: balance;
        white-space: pre-line;
        overflow-wrap: anywhere;
        text-shadow: var(--lyrics-show-shadow);
        transform: translate(
            var(--lyrics-offset-x, 0),
            var(--lyrics-offset-y, 0)
        );
        pointer-events: none;

        > span {
            display: block;
            width: 100%;
            text-align: center;
        }
    }

    &__overview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        align-content: start;
        gap: 14px;
        width: 100%;
        min-height: 0;
        overflow: auto;
        padding: 24px clamp(18px, 4vw, 56px);
        box-sizing: border-box;
        pointer-events: auto;
    }

    &__preview {
        display: grid;
        align-content: start;
        gap: 10px;
        min-height: 180px;
        padding: 18px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 14px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-panel-soft);
        text-align: left;
        cursor: pointer;
        transition: border-color 0.18s ease, background-color 0.18s ease,
            transform 0.18s ease;

        strong {
            color: var(--lyrics-show-muted);
            font-size: 14px;
            letter-spacing: 0.03em;
        }

        span {
            font-size: clamp(16px, 1.65vw, 24px);
            font-weight: 600;
            line-height: 1.3;
            white-space: pre-line;
        }

        &:hover {
            transform: translateY(-2px);
        }

        &.is-chorus {
            box-shadow: inset 4px 0 #d9b26f;
        }

        &.is-active {
            border-color: #d9b26f;
            background: rgba(217, 178, 111, 0.18);
            box-shadow: 0 0 0 2px rgba(217, 178, 111, 0.22);
        }
    }

    &__audio {
        grid-column: 1 / -1;
        display: grid;
        grid-template-columns: minmax(240px, 0.8fr) minmax(360px, 1.2fr);
        align-items: center;
        justify-self: center;
        gap: 12px;
        width: min(100%, 880px);
        min-width: 0;
        padding: 10px 12px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 12px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-panel);
        box-shadow: 0 7px 22px rgba(0, 0, 0, 0.14);
    }

    &__audio-heading,
    &__audio-controls,
    &__audio-volume {
        display: flex;
        align-items: center;
    }

    &__audio-heading {
        justify-content: space-between;
        gap: 10px;
        min-width: 0;

        small,
        strong {
            display: block;
        }

        small {
            margin-bottom: 3px;
            color: var(--lyrics-show-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
        }

        strong {
            overflow: hidden;
            font-size: 15px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        select {
            min-width: min(205px, 32vw);
            max-width: 260px;
            height: 36px;
            padding: 5px 30px 5px 9px;
            border: 1px solid var(--lyrics-show-border);
            border-radius: 8px;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);

            option {
                color: #17130d;
                background: #fff;
            }
        }
    }

    &__audio-controls {
        gap: 7px;
        min-width: 0;
    }

    &__audio-play {
        display: inline-flex;
        min-width: 104px;
        height: 36px;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 11px;
        border: 1px solid #d9b26f;
        border-radius: 18px;
        color: #24190b;
        background: #d9b26f;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
    }

    &__audio-progress {
        min-width: 100px;
        flex: 1;
        accent-color: #d9b26f;
    }

    &__audio-time {
        min-width: 40px;
        color: var(--lyrics-show-muted);
        font-size: 13px;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }

    &__audio-volume {
        gap: 6px;
        color: var(--lyrics-show-muted);

        input {
            width: 68px;
            accent-color: #d9b26f;
        }
    }

    &--no-wrap &__content {
        white-space: pre;
        text-wrap: nowrap;
        overflow-wrap: normal;
    }

    &__empty {
        color: var(--lyrics-show-muted);
        font-size: 0.48em;
        font-weight: 400;
    }

    &__settings {
        position: absolute;
        top: 76px;
        right: 20px;
        bottom: 82px;
        left: auto;
        z-index: 6;
        width: min(520px, calc(100vw - 40px));
        height: calc(100vh - 158px);
        height: calc(100dvh - 158px);
        max-width: none;
        max-height: none;
        box-sizing: border-box;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        scrollbar-gutter: stable;
        margin: 0;
        padding: 20px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 16px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-panel);
        box-shadow: 0 18px 55px rgba(0, 0, 0, 0.32);

        &::backdrop {
            background: transparent;
        }
    }

    &__song-gallery {
        position: absolute;
        inset: 76px 20px 82px;
        z-index: 7;
        display: grid;
        grid-template-rows: auto auto minmax(0, 1fr);
        gap: 16px;
        box-sizing: border-box;
        overflow: hidden;
        padding: 20px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 16px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-panel);
        box-shadow: 0 18px 55px rgba(0, 0, 0, 0.38);

        p {
            margin: 4px 0 0;
            color: var(--lyrics-show-muted);
            font-size: 13px;
        }
    }

    &__song-search {
        display: grid;
        gap: 6px;
        color: var(--lyrics-show-muted);
        font-size: 13px;

        input {
            width: 100%;
            min-height: 44px;
            padding: 9px 12px;
            border: 1px solid var(--lyrics-show-border);
            border-radius: 10px;
            outline: none;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);

            &:focus {
                border-color: #d9b26f;
                box-shadow: 0 0 0 3px rgba(217, 178, 111, 0.18);
            }
        }
    }

    &__song-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        align-content: start;
        gap: 9px;
        min-height: 0;
        overflow: auto;
        padding-right: 4px;

        > button {
            display: grid;
            grid-template-columns: minmax(44px, auto) 1fr;
            align-items: center;
            gap: 11px;
            min-height: 54px;
            padding: 9px 11px;
            border: 1px solid transparent;
            border-radius: 10px;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-panel-soft);
            text-align: left;
            cursor: pointer;

            strong {
                color: #d9b26f;
                font-variant-numeric: tabular-nums;
            }

            &.is-active {
                border-color: #d9b26f;
                background: rgba(217, 178, 111, 0.18);
            }
        }
    }

    &__settings-header,
    &__setting-title,
    &__font-control,
    &__theme-buttons,
    &__selection-actions,
    &__slide-option {
        display: flex;
        align-items: center;
    }

    &__more-button {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 9px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-control);
        font-weight: 700;
        cursor: pointer;
    }

    &__advanced {
        display: grid;
        gap: 16px;
        margin-top: 14px;
    }

    &__advanced-block {
        h3 {
            margin-bottom: 8px;
        }
    }

    &__toggle-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 11px;
        border-radius: 9px;
        background: var(--lyrics-show-panel-soft);
        cursor: pointer;

        input {
            width: 19px;
            height: 19px;
            accent-color: #d9b26f;
        }

        strong,
        small {
            display: block;
        }

        small {
            margin-top: 3px;
            color: var(--lyrics-show-muted);
        }
    }

    &__position-control {
        display: grid;
        grid-template-columns: repeat(3, 42px);
        grid-template-rows: repeat(3, 38px);
        justify-content: center;
        gap: 5px;

        button {
            border: 1px solid var(--lyrics-show-border);
            border-radius: 8px;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);
            font-size: 19px;
            cursor: pointer;

            &:nth-child(1) {
                grid-column: 2;
            }

            &:nth-child(2) {
                grid-row: 2;
                grid-column: 1;
            }

            &:nth-child(3) {
                grid-row: 2;
                grid-column: 2;
            }

            &:nth-child(4) {
                grid-row: 2;
                grid-column: 3;
            }

            &:nth-child(5) {
                grid-row: 3;
                grid-column: 2;
            }
        }
    }

    &__overflow-alert {
        display: grid;
        gap: 4px;
        padding: 11px 12px;
        border: 1px solid #ef9b5d;
        border-radius: 9px;
        color: #fff4e9;
        background: rgba(174, 71, 26, 0.42);
        font-size: 13px;
    }

    &--light &__overflow-alert {
        color: #712600;
        background: #fff0df;
    }

    &__settings-header,
    &__setting-title {
        justify-content: space-between;
        gap: 12px;
    }

    &__settings-header {
        position: sticky;
        top: -20px;
        z-index: 2;
        margin: -20px -20px 0;
        padding: 16px 20px 12px;
        border-bottom: 1px solid var(--lyrics-show-border);
        background: var(--lyrics-show-panel);
        cursor: grab;
        touch-action: none;
        user-select: none;

        &--dragging {
            cursor: grabbing;
        }

        h2 {
            margin: 0;
            font-size: 24px;
        }

        button {
            width: 38px;
            height: 38px;
            border: 1px solid var(--lyrics-show-border);
            border-radius: 50%;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);
            font-size: 25px;
            cursor: pointer;
        }
    }

    &__settings-heading {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 9px;
    }

    &__drag-mark {
        color: var(--lyrics-show-muted);
        font-size: 22px;
        line-height: 1;
    }

    &__defaults-button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        min-height: 42px;
        margin-top: 16px;
        padding: 9px 14px;
        border: 1px solid var(--lyrics-show-border);
        border-radius: 10px;
        color: var(--lyrics-show-text);
        background: var(--lyrics-show-control);
        font-weight: 700;
        cursor: pointer;

        &:hover {
            border-color: #d9b26f;
            background: var(--lyrics-show-panel-soft);
        }
    }

    &__setting-group {
        margin-top: 20px;
        padding-top: 18px;
        border-top: 1px solid var(--lyrics-show-border);

        h3 {
            margin: 0 0 10px;
            font-size: 17px;
        }

        p {
            margin: 3px 0 10px;
            color: var(--lyrics-show-muted);
            font-size: 13px;
            line-height: 1.4;
        }

        output {
            color: var(--lyrics-show-muted);
            font-variant-numeric: tabular-nums;
        }
    }

    &__theme-buttons,
    &__selection-actions {
        gap: 8px;

        button {
            padding: 8px 13px;
            border: 1px solid var(--lyrics-show-border);
            border-radius: 8px;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);
            cursor: pointer;

            &.selected {
                border-color: #d9b26f;
                color: #17130d;
                background: #d9b26f;
                font-weight: 700;
            }
        }
    }

    &__selection-actions {
        flex-shrink: 0;

        button {
            padding: 6px 9px;
            font-size: 12px;
        }
    }

    &__font-control {
        gap: 12px;

        input[type='range'] {
            flex: 1;
            accent-color: #d9b26f;
        }

        button {
            min-width: 45px;
            height: 38px;
            border: 1px solid var(--lyrics-show-border);
            border-radius: 8px;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);
            cursor: pointer;
        }
    }

    &__slide-options {
        display: grid;
        gap: 8px;
    }

    &__slide-option {
        gap: 10px;
        min-height: 50px;
        padding: 9px 10px;
        border-radius: 9px;
        background: var(--lyrics-show-panel-soft);
        cursor: pointer;

        &--chorus {
            box-shadow: inset 4px 0 #d9b26f;
        }

        &--overflow {
            outline: 1px solid #ef9b5d;
            background: rgba(174, 71, 26, 0.2);
        }

        > input[type='checkbox'] {
            flex: 0 0 auto;
            width: 19px;
            height: 19px;
            accent-color: #d9b26f;
        }

        > span:nth-of-type(1) {
            min-width: 0;
            flex: 1;

            strong,
            small {
                display: block;
            }

            small {
                overflow: hidden;
                margin-top: 3px;
                color: var(--lyrics-show-muted);
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
    }

    &__overflow-mark {
        display: grid;
        flex: 0 0 auto;
        width: 25px;
        height: 25px;
        place-items: center;
        border-radius: 50%;
        color: #281003;
        background: #ef9b5d;
        font-size: 17px;
    }

    &__controls {
        z-index: 3;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 20px;
        min-height: 82px;
        color: var(--lyrics-show-muted);

        button {
            width: 52px;
            height: 44px;
            border: 1px solid var(--lyrics-show-border);
            border-radius: 22px;
            color: var(--lyrics-show-text);
            background: var(--lyrics-show-control);
            font-size: 25px;
            cursor: pointer;

            &:disabled {
                opacity: 0.25;
                cursor: default;
            }
        }
    }
}

@media (max-width: 640px) {
    .lyrics-show {
        grid-template-rows: 64px minmax(0, 1fr) 68px;

        &__header {
            min-height: 64px;
            padding: 10px 66px 10px 18px;
        }

        &--controller &__header {
            overflow: hidden;
            padding-right: 160px;
            padding-left: 62px;
            font-size: 14px;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        &__close {
            top: 10px;
            right: 10px;
            width: 42px;
            height: 42px;
            font-size: 29px;
            line-height: 36px;
        }

        &__settings-button {
            top: 10px;
            right: 60px;
            width: 42px;
            height: 42px;
            font-size: 24px;
            line-height: 38px;
        }

        &__presenter-button {
            top: 10px;
            right: 110px;
            width: 42px;
            height: 42px;
            font-size: 24px;
            line-height: 36px;
        }

        &__songs-button {
            top: 10px;
            left: 10px;
            min-height: 42px;
            padding: 0 12px;
            border-radius: 21px;
        }

        &__songs-label {
            display: none;
        }

        &__settings {
            top: 62px;
            right: 8px;
            bottom: 68px;
            width: calc(100vw - 16px);
            height: calc(100vh - 130px);
            height: calc(100dvh - 130px);
            padding: 15px;
        }

        &__settings-header {
            top: -15px;
            margin: -15px -15px 0;
            padding: 13px 15px 10px;
            cursor: default;
            touch-action: auto;
        }

        &__song-gallery {
            inset: 62px 8px 68px;
            gap: 12px;
            padding: 15px;
        }

        &__overview {
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 10px;
            padding: 14px 10px;
        }

        &__audio {
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
            width: 100%;
        }

        &__audio-heading {
            flex-wrap: wrap;

            select {
                min-width: min(205px, 52vw);
            }
        }

        &__audio-progress {
            min-width: 70px;
        }

        &__audio-volume {
            display: none;
        }

        &__preview {
            min-height: 150px;
            padding: 14px;
        }

        &__content {
            width: 100%;
        }

        &__controls {
            min-height: 68px;
        }
    }
}

.lyrics-measure-stage {
    position: fixed;
    inset: 0;
    z-index: -1000;
    display: grid;
    grid-template-rows: 76px minmax(0, 1fr) 82px;
    width: 100vw;
    height: 100vh;
    overflow: hidden;
    visibility: hidden;
    pointer-events: none;

    &__area {
        display: grid;
        min-height: 0;
        overflow: hidden;
    }

    &__content {
        align-self: center;
        justify-self: stretch;
        width: 100%;
        max-height: 100%;
        overflow: hidden;
        padding: 30px clamp(18px, 4vw, 72px);
        box-sizing: border-box;
        font-size: var(--lyrics-font-size, 36px);
        font-weight: 600;
        line-height: 1.32;
        text-align: center;
        text-wrap: balance;
        white-space: pre-line;
        overflow-wrap: anywhere;
        transform: translate(
            var(--lyrics-offset-x, 0),
            var(--lyrics-offset-y, 0)
        );
    }

    &--no-wrap &__content {
        white-space: pre;
        text-wrap: nowrap;
        overflow-wrap: normal;
    }
}
</style>
