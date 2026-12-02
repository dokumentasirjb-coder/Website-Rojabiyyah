<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useSettingsStore } from '@/stores/settingsStore'

const settingsStore = useSettingsStore()
const isPlayerActive = ref(false)

function extractYouTubeId(rawUrl?: string): string {
  const url = (rawUrl || '').trim()
  if (!url) return ''

  // Support youtube.com/watch?v=ID, youtu.be/ID, youtube.com/live/ID, youtube.com/embed/ID, youtube.com/shorts/ID
  const patterns = [
    /(?:youtube\.com\/watch\?(?:.*&)?v=|youtu\.be\/|youtube\.com\/live\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})/i,
  ]
  for (const re of patterns) {
    const match = url.match(re)
    if (match && match[1]) return match[1]
  }
  return ''
}

const videoId = computed(() => extractYouTubeId(settingsStore.settings.live_stream_url))

const isVisible = computed(() => {
  return Boolean(settingsStore.settings.live_stream_enabled) && Boolean(videoId.value)
})

const streamTitle = computed(() => {
  return settingsStore.settings.live_stream_title?.trim() || 'Siaran Langsung Peringatan Rojabiyyah & Haul Abah Ke-5'
})

const thumbnailUrl = computed(() => {
  return videoId.value ? `https://i.ytimg.com/vi/${videoId.value}/hqdefault.jpg` : ''
})

const embedUrl = computed(() => {
  return videoId.value ? `https://www.youtube-nocookie.com/embed/${videoId.value}?autoplay=1&rel=0` : ''
})

const youtubeWatchUrl = computed(() => {
  return videoId.value ? `https://www.youtube.com/watch?v=${videoId.value}` : (settingsStore.settings.live_stream_url || '#')
})

watch(videoId, () => {
  isPlayerActive.value = false
})
</script>

<template>
  <section
    v-if="isVisible"
    class="bg-slate-950 text-white py-14 sm:py-20 border-y border-white/10 relative overflow-hidden"
  >
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 space-y-6 sm:space-y-8">
      <!-- Header -->
      <div class="text-center space-y-3">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-rose-500/15 border border-rose-500/35 text-rose-300 text-[11px] font-bold uppercase tracking-widest">
          <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
          <span>SEDANG LIVE</span>
        </div>

        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-amber-400">
          LIVE STREAMING ACARA
        </p>

        <h2 class="text-xl sm:text-3xl font-serif font-bold text-white leading-snug max-w-3xl mx-auto">
          {{ streamTitle }}
        </h2>
      </div>

      <!-- Lite-Embed Facade Container (16:9) -->
      <div class="relative aspect-video w-full rounded-3xl overflow-hidden bg-slate-900 border border-white/15 shadow-2xl">
        <template v-if="!isPlayerActive">
          <img
            :src="thumbnailUrl"
            :alt="streamTitle"
            loading="lazy"
            decoding="async"
            class="w-full h-full object-cover"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/25 to-slate-950/35"></div>

          <!-- Top-Left Live Badge -->
          <div class="absolute top-4 left-4 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-600 text-white text-[11px] font-bold tracking-wider shadow-lg">
            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
            <span>● SEDANG LIVE</span>
          </div>

          <!-- Center Play Button -->
          <button
            type="button"
            @click="isPlayerActive = true"
            aria-label="Putar siaran langsung YouTube"
            class="absolute inset-0 w-full h-full flex flex-col items-center justify-center gap-3 group cursor-pointer"
          >
            <span class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-gradient-to-br from-rose-600 to-amber-500 text-white flex items-center justify-center shadow-2xl ring-4 ring-white/25 group-hover:scale-110 transition-transform duration-300">
              <svg viewBox="0 0 24 24" class="w-7 h-7 sm:w-9 sm:h-9 translate-x-0.5" fill="currentColor" aria-hidden="true">
                <polygon points="6 4 20 12 6 20 6 4" />
              </svg>
            </span>
            <span class="px-4 py-1.5 rounded-full bg-black/65 backdrop-blur-xs text-white text-xs font-bold border border-white/15">
              Klik untuk Menonton Siaran Langsung
            </span>
          </button>
        </template>

        <iframe
          v-else
          :src="embedUrl"
          :title="streamTitle"
          class="w-full h-full border-0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
          allowfullscreen
        ></iframe>
      </div>

      <!-- Direct YouTube App Link -->
      <div class="flex justify-center">
        <a
          :href="youtubeWatchUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-bold text-white transition-colors"
        >
          <span>Buka di Aplikasi YouTube</span>
          <span aria-hidden="true">→</span>
        </a>
      </div>
    </div>
  </section>
</template>
