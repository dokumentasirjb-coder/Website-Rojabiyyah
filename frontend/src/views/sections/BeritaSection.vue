<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { Newspaper, Eye, TrendingUp, Search, Check, X, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { useNewsStore } from '@/stores/newsStore'
import { useSettingsStore } from '@/stores/settingsStore'
import type { Article } from '@/types'

const router = useRouter()
const route = useRoute()
const newsStore = useNewsStore()
const settingsStore = useSettingsStore()

const activeCategory = ref<string>('semua')
const activeTag = ref<string>((route.query.tag as string) || '')
const searchKeyword = ref<string>('')
const currentPage = ref<number>(1)
const ITEMS_PER_PAGE = 6

watch(
  () => route.query.tag,
  (newTag) => {
    activeTag.value = typeof newTag === 'string' ? newTag : ''
  }
)

watch([activeCategory, activeTag, searchKeyword], () => {
  currentPage.value = 1
})

onMounted(() => {
  newsStore.fetchCategories()
})

function parseArticleTags(article: Article): string[] {
  if (!article.tags) return []
  if (Array.isArray(article.tags)) {
    return article.tags.map((t) => String(t).trim().replace(/^#/, '')).filter(Boolean)
  }
  return String(article.tags)
    .split(',')
    .map((t) => t.trim().replace(/^#/, ''))
    .filter(Boolean)
}

function selectTag(tag: string) {
  activeTag.value = activeTag.value.toLowerCase() === tag.toLowerCase() ? '' : tag
}

function selectCategory(cat: string) {
  activeCategory.value = cat
}

function resetAllFilters() {
  activeCategory.value = 'semua'
  activeTag.value = ''
  searchKeyword.value = ''
  currentPage.value = 1
}

function getArticleViews(article: Article): number {
  return Number((article as any).views ?? article.view_count ?? 0)
}

// Hanya tampilkan berita yang berstatus Terbit (published) di halaman publik
const publishedArticles = computed(() => {
  return (newsStore.articles || []).filter((a) => a.status === 'published')
})

// 100% dinamis dari database (/api/v1/categories & artikel aktif) tanpa angka jumlah
const categoryOptions = computed(() => {
  const seen = new Map<string, string>()
  for (const cat of newsStore.categories || []) {
    const name = cat?.name?.trim()
    if (name && !seen.has(name.toLowerCase())) {
      seen.set(name.toLowerCase(), name)
    }
  }
  for (const article of publishedArticles.value) {
    const catName = article.category?.name?.trim()
    if (catName && !seen.has(catName.toLowerCase())) {
      seen.set(catName.toLowerCase(), catName)
    }
  }
  return Array.from(seen.values())
})

const allAvailableTags = computed(() => {
  const seen = new Map<string, string>()
  for (const article of publishedArticles.value) {
    for (const tag of parseArticleTags(article)) {
      const key = tag.toLowerCase()
      if (!seen.has(key)) {
        seen.set(key, tag)
      }
    }
  }
  return Array.from(seen.values()).slice(0, 18)
})

const filteredArticles = computed(() => {
  let list = publishedArticles.value
  if (activeCategory.value !== 'semua') {
    const target = activeCategory.value.toLowerCase()
    list = list.filter(
      (a) => (a.category?.name || '').trim().toLowerCase() === target
    )
  }
  if (activeTag.value) {
    const targetTag = activeTag.value.toLowerCase()
    list = list.filter((a) =>
      parseArticleTags(a).some((t) => t.toLowerCase() === targetTag)
    )
  }
  if (searchKeyword.value.trim()) {
    const q = searchKeyword.value.trim().toLowerCase()
    list = list.filter((a) => {
      const title = (a.title || '').toLowerCase()
      const excerpt = (a.excerpt || '').toLowerCase()
      const cat = (a.category?.name || '').toLowerCase()
      const tags = parseArticleTags(a).join(' ').toLowerCase()
      return title.includes(q) || excerpt.includes(q) || cat.includes(q) || tags.includes(q)
    })
  }
  return list
})

const featuredArticle = computed<Article | null>(() => {
  if (filteredArticles.value.length === 0) return null
  if (currentPage.value > 1) return null
  return filteredArticles.value.find((a) => a.is_featured) || filteredArticles.value[0]
})

const remainingArticles = computed(() => {
  if (!featuredArticle.value) return filteredArticles.value
  return filteredArticles.value.filter((a) => a.id !== featuredArticle.value?.id)
})

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(remainingArticles.value.length / ITEMS_PER_PAGE))
})

const paginatedArticles = computed(() => {
  const start = (currentPage.value - 1) * ITEMS_PER_PAGE
  return remainingArticles.value.slice(start, start + ITEMS_PER_PAGE)
})

const popularArticles = computed(() => {
  const list = [...publishedArticles.value]
  list.sort((a, b) => {
    const viewsA = getArticleViews(a)
    const viewsB = getArticleViews(b)
    if (viewsB !== viewsA) return viewsB - viewsA
    if (Boolean(b.is_featured) !== Boolean(a.is_featured)) {
      return b.is_featured ? 1 : -1
    }
    return 0
  })
  return list.slice(0, 5)
})

function handleArticleClick(article: Article) {
  router.push('/artikel/' + article.slug)
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return
  currentPage.value = page
}
</script>

<template>
  <div class="bg-white">
    <!-- Top Hero Banner -->
    <div class="relative bg-[#fbfbfa] border-b border-slate-100 overflow-hidden min-h-[260px] sm:min-h-[380px] flex items-center">
      <div class="absolute inset-y-0 right-0 w-full sm:w-2/3 lg:w-3/5 z-0 bg-gradient-to-br from-slate-100 to-emerald-50/40">
        <img
          v-if="settingsStore.settings.banner_berita_url"
          :src="settingsStore.settings.banner_berita_url"
          alt="Banner Berita dan Liputan"
          loading="lazy"
          decoding="async"
          class="w-full h-full object-cover object-center opacity-85"
        />
        <div class="absolute inset-0 bg-gradient-to-r from-[#fbfbfa] via-[#fbfbfa]/75 to-transparent"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#fbfbfa] via-transparent to-transparent"></div>
      </div>

      <!-- Banner Header Text -->
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16 relative z-10 w-full">
        <div v-reveal class="max-w-2xl space-y-3 sm:space-y-4">
          <span class="inline-block text-[10px] sm:text-[11px] font-bold tracking-[0.2em] uppercase text-[#008f8a]">
            {{ settingsStore.settings.news_tag || 'KABAR TERBARU' }}
          </span>
          <h1 class="text-2xl sm:text-5xl font-bold tracking-tight text-slate-900 leading-tight">
            {{ settingsStore.settings.news_title || 'Berita & liputan' }}
          </h1>
          <p class="text-xs sm:text-base text-slate-600 font-normal leading-relaxed pt-0.5 sm:pt-1">
            {{ settingsStore.settings.news_subtitle || 'Ikuti perkembangan terkini, pengumuman resmi, dan liputan kegiatan Panitia Rojabiyyah & Haul Abah Ke-5.' }}
          </p>
        </div>
      </div>
    </div>

    <!-- Category Filter Bar (Tanpa angka jumlah) -->
    <div class="border-b border-slate-100 bg-white sticky top-16 sm:top-20 z-30">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-4">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar text-xs">
          <button
            type="button"
            @click="selectCategory('semua')"
            class="px-4 py-2 rounded-full font-semibold transition-colors shrink-0 cursor-pointer border"
            :class="[activeCategory === 'semua' ? 'bg-[#08253C] text-white border-[#08253C]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300']"
          >
            Semua
          </button>

          <button
            v-for="cat in categoryOptions"
            :key="cat"
            type="button"
            @click="selectCategory(cat)"
            class="px-4 py-2 rounded-full font-semibold transition-colors shrink-0 cursor-pointer border"
            :class="[activeCategory.toLowerCase() === cat.toLowerCase() ? 'bg-[#08253C] text-white border-[#08253C]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300']"
          >
            {{ cat }}
          </button>
        </div>
      </div>
    </div>

    <!-- Portal Warta Layout: 8 Cols Main + 4 Cols Sidebar -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
      <div v-if="publishedArticles.length === 0" class="py-16 sm:py-24 text-center max-w-lg mx-auto">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-emerald-50 text-[#008f8a] flex items-center justify-center border border-emerald-100 shadow-xs">
          <Newspaper class="w-8 h-8" />
        </div>
        <h3 class="text-xl font-bold text-slate-800">Belum Ada Warta atau Berita</h3>
        <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed">
          Seluruh warta berita telah dihapus atau belum ada berita baru yang diterbitkan. Anda dapat menambahkan warta baru melalui menu admin.
        </p>
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
        <!-- Kolom Utama Kiri (8 kolom) -->
        <div class="lg:col-span-8 space-y-8">
          <!-- Indikator Filter Aktif -->
          <div
            v-if="activeTag || searchKeyword.trim() || activeCategory !== 'semua'"
            class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-[#008f8a]/10 border border-[#008f8a]/25 text-xs"
          >
            <div class="flex flex-wrap items-center gap-2 text-slate-700">
              <span class="font-bold uppercase tracking-wider text-[#008f8a]">Filter Aktif:</span>
              <span v-if="activeCategory !== 'semua'" class="px-2.5 py-0.5 rounded-full bg-white text-slate-800 font-semibold border border-slate-200">
                {{ activeCategory }}
              </span>
              <span v-if="activeTag" class="px-2.5 py-0.5 rounded-full bg-white text-[#008f8a] font-semibold border border-[#008f8a]/20">
                #{{ activeTag }}
              </span>
              <span v-if="searchKeyword.trim()" class="px-2.5 py-0.5 rounded-full bg-white text-slate-700 font-semibold border border-slate-200">
                "{{ searchKeyword.trim() }}"
              </span>
            </div>
            <button
              type="button"
              @click="resetAllFilters"
              class="inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 font-semibold cursor-pointer"
            >
              <X class="w-3.5 h-3.5" />
              <span>Reset Filter</span>
            </button>
          </div>

          <!-- Empty Filter Result -->
          <div v-if="filteredArticles.length === 0" class="py-14 text-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4">
            <p class="text-sm font-semibold text-slate-700">
              Belum ada berita yang sesuai dengan filter atau pencarian yang dipilih.
            </p>
            <button
              type="button"
              @click="resetAllFilters"
              class="mt-3 px-4 py-2 rounded-xl bg-[#08253C] text-white text-xs font-semibold cursor-pointer hover:opacity-90"
            >
              Tampilkan Semua Berita
            </button>
          </div>

          <template v-else>
            <!-- Kartu Berita Utama (Featured / Berita Terbaru) -->
            <article
              v-if="featuredArticle"
              v-reveal
              @click="handleArticleClick(featuredArticle)"
              class="group relative rounded-3xl overflow-hidden bg-slate-900 border border-slate-200 shadow-sm cursor-pointer min-h-[340px] sm:min-h-[430px] flex flex-col justify-end"
            >
              <img
                v-if="featuredArticle.cover_image || featuredArticle.cover_image_url"
                :src="featuredArticle.cover_image || featuredArticle.cover_image_url || ''"
                :alt="featuredArticle.title"
                class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                loading="eager"
                decoding="async"
              />
              <div
                v-else
                class="absolute inset-0 bg-gradient-to-br from-[#08253C] via-[#0b3a4a] to-[#008f8a] flex items-center justify-center text-white/15"
              >
                <Newspaper class="w-24 h-24" />
              </div>

              <!-- Gradient Overlay untuk Kontras Teks -->
              <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/65 to-slate-950/15"></div>

              <div class="relative z-10 p-6 sm:p-8 lg:p-10 space-y-3 sm:space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#008f8a] text-white text-[10px] sm:text-[11px] font-bold uppercase tracking-wider shadow-xs">
                    BERITA TERBARU
                  </span>
                  <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/15 backdrop-blur-xs text-white text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider border border-white/20">
                    {{ featuredArticle.category?.name || 'LIPUTAN' }}
                  </span>
                  <span
                    v-if="featuredArticle.published_at_formatted || featuredArticle.created_at_formatted"
                    class="text-xs text-slate-200 font-medium"
                  >
                    {{ featuredArticle.published_at_formatted || featuredArticle.created_at_formatted }}
                  </span>
                </div>

                <h2 class="text-xl sm:text-3xl lg:text-[32px] font-bold text-white leading-tight group-hover:text-emerald-200 transition-colors line-clamp-3">
                  {{ featuredArticle.title }}
                </h2>

                <p v-if="featuredArticle.excerpt" class="text-xs sm:text-sm text-slate-200/90 line-clamp-2 max-w-2xl leading-relaxed">
                  {{ featuredArticle.excerpt }}
                </p>

                <div class="pt-2 flex flex-wrap items-center justify-between gap-3 border-t border-white/15 text-xs text-slate-200">
                  <span class="inline-flex items-center gap-1.5 font-medium">
                    <Eye class="w-4 h-4 text-emerald-300" />
                    <span>{{ getArticleViews(featuredArticle) }} Dilihat</span>
                  </span>
                  <span class="inline-flex items-center gap-1.5 font-bold text-white group-hover:text-emerald-300 transition-colors">
                    <span>Baca Selengkapnya</span>
                    <span aria-hidden="true" class="group-hover:translate-x-1 transition-transform">→</span>
                  </span>
                </div>
              </div>
            </article>

            <!-- Sub-judul & Daftar Kartu Artikel Horizontal -->
            <div v-if="remainingArticles.length > 0" class="space-y-5">
              <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">
                  Warta &amp; Liputan Terkini
                </h3>
                <span class="text-xs font-semibold text-slate-500">
                  {{ filteredArticles.length }} Artikel
                </span>
              </div>

              <div class="space-y-4">
                <article
                  v-for="article in paginatedArticles"
                  :key="article.id"
                  v-reveal
                  @click="handleArticleClick(article)"
                  class="group rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 flex flex-col sm:flex-row gap-4 sm:gap-5 hover:border-[#008f8a]/40 hover:shadow-md transition-all cursor-pointer"
                >
                  <!-- Thumbnail Persegi Membulat di Kiri dengan Badge Kategori di Pojok Gambar -->
                  <div class="relative w-full sm:w-48 md:w-52 aspect-[16/10] sm:aspect-square rounded-xl overflow-hidden bg-slate-100 shrink-0 border border-slate-100">
                    <img
                      v-if="article.cover_image || article.cover_image_url"
                      :src="article.cover_image || article.cover_image_url || ''"
                      :alt="article.title"
                      class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                      loading="lazy"
                      decoding="async"
                    />
                    <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-br from-[#08253C]/10 to-emerald-50 text-[#08253C]/40">
                      <Newspaper class="w-8 h-8" />
                    </div>

                    <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-[#08253C]/85 backdrop-blur-xs text-white text-[10px] font-bold uppercase tracking-wider shadow-xs">
                      {{ article.category?.name || 'LIPUTAN' }}
                    </span>
                  </div>

                  <!-- Konten Artikel di Kanan -->
                  <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                      <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                        <span class="font-medium">
                          {{ article.published_at_formatted || article.created_at_formatted || '' }}
                        </span>
                        <span v-if="article.author_name || article.author?.name" class="text-slate-300">•</span>
                        <span v-if="article.author_name || article.author?.name" class="font-semibold text-slate-600 truncate">
                          {{ article.author_name || article.author?.name }}
                        </span>
                      </div>

                      <h4 class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-[#008f8a] line-clamp-2 leading-snug transition-colors">
                        {{ article.title }}
                      </h4>

                      <p class="text-xs sm:text-[13px] text-slate-500 line-clamp-2 leading-relaxed">
                        {{ article.excerpt }}
                      </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3 text-xs">
                      <span class="inline-flex items-center gap-1.5 text-slate-500 font-medium">
                        <Eye class="w-3.5 h-3.5 text-slate-400" />
                        <span>{{ getArticleViews(article) }} Dilihat</span>
                      </span>

                      <span class="inline-flex items-center gap-1 font-bold text-[#008f8a] group-hover:translate-x-0.5 transition-transform">
                        <span>Baca Berita</span>
                        <span aria-hidden="true">→</span>
                      </span>
                    </div>
                  </div>
                </article>
              </div>

              <!-- Pagination -->
              <div v-if="totalPages > 1" class="pt-4 flex items-center justify-center gap-1.5">
                <button
                  type="button"
                  :disabled="currentPage === 1"
                  @click="goToPage(currentPage - 1)"
                  class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                >
                  <ChevronLeft class="w-4 h-4" />
                  <span class="hidden sm:inline">Sebelumnya</span>
                </button>

                <button
                  v-for="page in totalPages"
                  :key="page"
                  type="button"
                  @click="goToPage(page)"
                  class="w-9 h-9 rounded-xl text-xs font-bold transition-colors cursor-pointer border"
                  :class="[
                    currentPage === page
                      ? 'bg-[#08253C] text-white border-[#08253C]'
                      : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                  ]"
                >
                  {{ page }}
                </button>

                <button
                  type="button"
                  :disabled="currentPage === totalPages"
                  @click="goToPage(currentPage + 1)"
                  class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                >
                  <span class="hidden sm:inline">Berikutnya</span>
                  <ChevronRight class="w-4 h-4" />
                </button>
              </div>
            </div>
          </template>
        </div>

        <!-- Kolom Sidebar Kanan (4 kolom) -->
        <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24 self-start">
          <!-- Widget 1: CARI WARTA & BERITA -->
          <div class="rounded-2xl border border-slate-200/90 bg-[#fbfbfa] p-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-3">
              CARI WARTA &amp; BERITA
            </h3>
            <div class="relative">
              <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                v-model="searchKeyword"
                type="text"
                placeholder="Ketik kata kunci berita..."
                class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#008f8a] transition-colors"
              />
              <button
                v-if="searchKeyword"
                type="button"
                @click="searchKeyword = ''"
                aria-label="Hapus pencarian"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer p-1"
              >
                <X class="w-3.5 h-3.5" />
              </button>
            </div>
          </div>

          <!-- Widget 2: WARTA TERPOPULER -->
          <div class="rounded-2xl border border-slate-200/90 bg-[#fbfbfa] p-5">
            <div class="flex items-center justify-between gap-2 pb-3.5 mb-4 border-b border-slate-200/80">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-[#08253C] text-[#d4af37] flex items-center justify-center shrink-0">
                  <TrendingUp class="w-3.5 h-3.5" />
                </div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                  WARTA TERPOPULER
                </h3>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase tracking-wider">
                Trending
              </span>
            </div>

            <div class="divide-y divide-slate-200/70">
              <button
                v-for="(pop, idx) in popularArticles"
                :key="pop.id"
                type="button"
                @click="handleArticleClick(pop)"
                class="w-full text-left py-3.5 first:pt-0 last:pb-0 flex items-start gap-3 group cursor-pointer"
              >
                <span class="text-xl font-extrabold text-slate-300 group-hover:text-[#008f8a] transition-colors leading-none pt-0.5 w-7 shrink-0 tabular-nums">
                  {{ String(idx + 1).padStart(2, '0') }}
                </span>

                <div class="w-16 h-14 rounded-lg overflow-hidden bg-slate-200 shrink-0 border border-slate-200/70">
                  <img
                    v-if="pop.cover_image || pop.cover_image_url"
                    :src="pop.cover_image || pop.cover_image_url || ''"
                    :alt="pop.title"
                    loading="lazy"
                    decoding="async"
                    class="w-full h-full object-cover"
                  />
                  <div v-else class="w-full h-full flex items-center justify-center bg-[#08253C]/10 text-[#08253C]/40">
                    <Newspaper class="w-4 h-4" />
                  </div>
                </div>

                <div class="min-w-0 flex-1 space-y-1">
                  <h4 class="text-xs sm:text-[13px] font-bold text-slate-800 group-hover:text-[#008f8a] line-clamp-2 leading-snug transition-colors">
                    {{ pop.title }}
                  </h4>
                  <div class="inline-flex items-center gap-1 text-[11px] text-slate-500">
                    <Eye class="w-3 h-3 text-slate-400" />
                    <span>{{ getArticleViews(pop) }} Dilihat</span>
                  </div>
                </div>
              </button>
            </div>
          </div>

          <!-- Widget 3: KATEGORI WARTA -->
          <div class="rounded-2xl border border-slate-200/90 bg-[#fbfbfa] p-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 pb-3 mb-3 border-b border-slate-200/80">
              KATEGORI WARTA
            </h3>
            <div class="space-y-1.5">
              <button
                type="button"
                @click="selectCategory('semua')"
                class="w-full px-3.5 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer"
                :class="[
                  activeCategory === 'semua'
                    ? 'bg-[#08253C] text-white'
                    : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/70'
                ]"
              >
                <span>Semua Kategori</span>
                <Check v-if="activeCategory === 'semua'" class="w-3.5 h-3.5 shrink-0" />
              </button>

              <button
                v-for="cat in categoryOptions"
                :key="'sidebar-' + cat"
                type="button"
                @click="selectCategory(cat)"
                class="w-full px-3.5 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer"
                :class="[
                  activeCategory.toLowerCase() === cat.toLowerCase()
                    ? 'bg-[#08253C] text-white'
                    : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/70'
                ]"
              >
                <span class="truncate">{{ cat }}</span>
                <Check v-if="activeCategory.toLowerCase() === cat.toLowerCase()" class="w-3.5 h-3.5 shrink-0" />
              </button>
            </div>
          </div>

          <!-- Widget 4: TOPIK POPULER / TAGS -->
          <div v-if="allAvailableTags.length > 0" class="rounded-2xl border border-slate-200/90 bg-[#fbfbfa] p-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 pb-3 mb-3 border-b border-slate-200/80">
              TOPIK POPULER / TAGS
            </h3>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="tag in allAvailableTags"
                :key="'tag-widget-' + tag"
                type="button"
                @click="selectTag(tag)"
                class="px-3 py-1.5 rounded-full text-[11px] font-semibold transition-colors cursor-pointer border"
                :class="[
                  activeTag.toLowerCase() === tag.toLowerCase()
                    ? 'bg-[#008f8a] text-white border-[#008f8a]'
                    : 'bg-white text-slate-700 border-slate-200 hover:border-[#008f8a]/40 hover:text-[#008f8a]'
                ]"
              >
                #{{ tag }}
              </button>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </div>
</template>
