<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useSettingsStore } from '@/stores/settingsStore'
import type { QuoteItem } from '@/types'

const settingsStore = useSettingsStore()

const DEFAULT_QUOTES: QuoteItem[] = [
  {
    id: 'default-quote-1',
    text: 'Siapa yang memuliakan ulama dan menjaga tradisi pesantren, sejatinya ia sedang merawat cahaya ilmu bagi generasi yang akan datang.',
    author: 'Kalam Hikmah Pesantren Al-Muhibbin',
  },
  {
    id: 'default-quote-2',
    text: 'Khidmah kepada majelis ilmu dan haul para masyayikh adalah jalan ketenangan hati serta keberkahan hidup di dunia dan akhirat.',
    author: 'Panitia Rojabiyyah & Haul Abah Ke-5',
  },
]

const quotesList = computed<QuoteItem[]>(() => {
  const raw = settingsStore.settings.quotes_items_json
  if (Array.isArray(raw)) {
    const cleaned = raw.filter((q) => q && String(q.text || '').trim().length > 0)
    if (cleaned.length > 0) return cleaned
    // Jika admin sengaja mengosongkan daftar kutipan dan sudah tersimpan, jangan tampilkan default
    if (settingsStore.isLoaded && raw.length === 0) return []
  }
  return DEFAULT_QUOTES
})

const isSectionVisible = computed(() => {
  const enabled = settingsStore.settings.quotes_enabled
  return enabled !== false && quotesList.value.length > 0
})

const bgColor = computed(() => settingsStore.settings.quotes_bg_color || '#F59E0B')
const textColor = computed(() => settingsStore.settings.quotes_text_color || '#FFFFFF')

const activeIndex = ref(0)
const isPaused = ref(false)
let slideTimer: ReturnType<typeof setInterval> | null = null
let touchStartX = 0

watch(quotesList, (list) => {
  if (activeIndex.value >= list.length) {
    activeIndex.value = 0
  }
  restartAutoSlide()
})

const currentQuote = computed(() => quotesList.value[activeIndex.value] || quotesList.value[0])

function nextSlide() {
  if (quotesList.value.length <= 1) return
  activeIndex.value = (activeIndex.value + 1) % quotesList.value.length
}

function prevSlide() {
  if (quotesList.value.length <= 1) return
  activeIndex.value = (activeIndex.value - 1 + quotesList.value.length) % quotesList.value.length
}

function goToSlide(index: number) {
  if (index < 0 || index >= quotesList.value.length) return
  activeIndex.value = index
  restartAutoSlide()
}

function stopAutoSlide() {
  if (slideTimer) {
    clearInterval(slideTimer)
    slideTimer = null
  }
}

function restartAutoSlide() {
  stopAutoSlide()
  if (typeof window === 'undefined' || quotesList.value.length <= 1) return
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  if (prefersReducedMotion) return

  slideTimer = setInterval(() => {
    if (!isPaused.value) {
      nextSlide()
    }
  }, 5500)
}

function handleTouchStart(e: TouchEvent) {
  touchStartX = e.changedTouches[0]?.clientX ?? 0
  isPaused.value = true
}

function handleTouchEnd(e: TouchEvent) {
  const touchEndX = e.changedTouches[0]?.clientX ?? 0
  const delta = touchEndX - touchStartX
  if (Math.abs(delta) > 40) {
    if (delta < 0) nextSlide()
    else prevSlide()
  }
  isPaused.value = false
}

onMounted(() => {
  restartAutoSlide()
})

onUnmounted(() => {
  stopAutoSlide()
})
</script>

<template>
  <section
    v-if="isSectionVisible && currentQuote"
    class="w-full relative overflow-hidden py-16 sm:py-24 transition-colors duration-300 select-none"
    :style="{ backgroundColor: bgColor, color: textColor }"
    @mouseenter="isPaused = true"
    @mouseleave="isPaused = false"
    @touchstart.passive="handleTouchStart"
    @touchend.passive="handleTouchEnd"
  >
    <!-- Subtle Decorative Background Quote Marks -->
    <div
      class="absolute -top-6 left-4 sm:left-12 text-[140px] sm:text-[200px] font-serif leading-none opacity-10 pointer-events-none"
      aria-hidden="true"
    >
      &ldquo;
    </div>
    <div
      class="absolute -bottom-16 right-4 sm:right-12 text-[140px] sm:text-[200px] font-serif leading-none opacity-10 pointer-events-none"
      aria-hidden="true"
    >
      &rdquo;
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
      <!-- Judul Kecil di Bagian Atas Tengah -->
      <span class="inline-block text-xs sm:text-sm font-bold uppercase tracking-[0.25em] opacity-85 mb-6 sm:mb-8">
        Quotes
      </span>

      <!-- Carousel Content -->
      <div class="relative min-h-[150px] sm:min-h-[170px] flex items-center justify-center">
        <Transition name="quote-fade" mode="out-in">
          <div :key="currentQuote.id || activeIndex" class="space-y-6 sm:space-y-7 max-w-4xl mx-auto px-2 sm:px-8">
            <blockquote class="text-xl sm:text-3xl lg:text-[34px] font-serif font-semibold leading-relaxed sm:leading-snug tracking-tight">
              &ldquo;{{ currentQuote.text }}&rdquo;
            </blockquote>

            <p v-if="currentQuote.author" class="text-sm sm:text-base font-bold tracking-wide opacity-95">
              &mdash; {{ currentQuote.author }}
            </p>
          </div>
        </Transition>

        <!-- Prev / Next Desktop Controls -->
        <button
          v-if="quotesList.length > 1"
          type="button"
          @click="prevSlide"
          aria-label="Kutipan sebelumnya"
          class="hidden md:flex items-center justify-center w-10 h-10 rounded-full border border-current/25 hover:bg-white/15 transition-colors absolute left-0 top-1/2 -translate-y-1/2 cursor-pointer"
        >
          <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="15 18 9 12 15 6" />
          </svg>
        </button>

        <button
          v-if="quotesList.length > 1"
          type="button"
          @click="nextSlide"
          aria-label="Kutipan berikutnya"
          class="hidden md:flex items-center justify-center w-10 h-10 rounded-full border border-current/25 hover:bg-white/15 transition-colors absolute right-0 top-1/2 -translate-y-1/2 cursor-pointer"
        >
          <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="9 18 15 12 9 6" />
          </svg>
        </button>
      </div>

      <!-- Dot Indicators -->
      <div v-if="quotesList.length > 1" class="mt-8 flex items-center justify-center gap-2">
        <button
          v-for="(item, idx) in quotesList"
          :key="item.id || idx"
          type="button"
          @click="goToSlide(idx)"
          :aria-label="`Tampilkan kutipan ${idx + 1}`"
          class="h-2.5 rounded-full transition-all duration-300 cursor-pointer bg-current"
          :class="activeIndex === idx ? 'w-7 opacity-100' : 'w-2.5 opacity-40 hover:opacity-70'"
        ></button>
      </div>
    </div>
  </section>
</template>

<style scoped>
.quote-fade-enter-active,
.quote-fade-leave-active {
  transition:
    opacity 350ms cubic-bezier(0.16, 1, 0.3, 1),
    transform 350ms cubic-bezier(0.16, 1, 0.3, 1);
}

.quote-fade-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.quote-fade-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>
