<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { Newspaper, Eye, ArrowRight } from 'lucide-vue-next'
import { useNewsStore } from '@/stores/newsStore'
import { useSettingsStore } from '@/stores/settingsStore'
import type { Article } from '@/types'

const router = useRouter()
const newsStore = useNewsStore()
const settingsStore = useSettingsStore()

const latestArticles = computed(() => {
  return (newsStore.articles || [])
    .filter((a) => a.status === 'published')
    .slice(0, 6)
})

function getArticleViews(article: Article): number {
  return Number((article as any).views ?? article.view_count ?? 0)
}

function handleArticleClick(article: Article) {
  router.push('/artikel/' + article.slug)
}
</script>

<template>
  <div class="bg-white py-14 sm:py-20 border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <!-- Section Header (Clean & Simple for Beranda) -->
      <div v-reveal class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-12">
        <div class="max-w-2xl space-y-2">
          <span class="inline-block text-[10px] sm:text-[11px] font-bold tracking-[0.2em] uppercase text-[#008f8a]">
            {{ settingsStore.settings.news_tag || 'KABAR TERBARU' }}
          </span>
          <h2 class="text-2xl sm:text-4xl font-bold tracking-tight text-slate-900 leading-tight">
            {{ settingsStore.settings.news_title || 'Berita & liputan' }}
          </h2>
          <p class="text-xs sm:text-sm text-slate-500 font-normal leading-relaxed">
            {{ settingsStore.settings.news_subtitle || 'Ikuti perkembangan terkini, pengumuman resmi, dan liputan kegiatan Panitia Rojabiyyah & Haul Abah Ke-5.' }}
          </p>
        </div>

        <button
          type="button"
          @click="router.push('/berita')"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#08253C] hover:bg-[#0c3556] text-white text-xs font-bold transition-colors shrink-0 cursor-pointer self-start sm:self-auto"
        >
          <span>Lihat Semua Berita</span>
          <ArrowRight class="w-4 h-4" />
        </button>
      </div>

      <!-- Empty State -->
      <div v-if="latestArticles.length === 0" class="py-14 text-center max-w-md mx-auto rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-4">
        <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-emerald-50 text-[#008f8a] flex items-center justify-center">
          <Newspaper class="w-6 h-6" />
        </div>
        <h3 class="text-base font-bold text-slate-800">Belum Ada Berita Terbaru</h3>
        <p class="text-xs text-slate-500 mt-1">
          Berita dan liputan kegiatan terbaru akan segera hadir di sini.
        </p>
      </div>

      <!-- Clean 3-Column Latest News Grid -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
        <article
          v-for="article in latestArticles"
          :key="article.id"
          v-reveal
          @click="handleArticleClick(article)"
          class="group rounded-2xl border border-slate-200/80 bg-white overflow-hidden flex flex-col justify-between hover:border-[#008f8a]/40 hover:shadow-md transition-all cursor-pointer"
        >
          <div>
            <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
              <img
                v-if="article.cover_image || article.cover_image_url"
                :src="article.cover_image || article.cover_image_url || ''"
                :alt="article.title"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
              />
              <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-br from-[#08253C]/10 to-emerald-50 text-[#08253C]/40">
                <Newspaper class="w-10 h-10" />
              </div>

              <span
                v-if="article.category?.name"
                class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-[#08253C]/85 backdrop-blur-xs text-white text-[10px] font-bold uppercase tracking-wider"
              >
                {{ article.category.name }}
              </span>
            </div>

            <div class="p-5 space-y-2.5">
              <div class="text-[11px] text-slate-400 font-medium">
                {{ article.published_at_formatted || article.created_at_formatted || '' }}
              </div>

              <h3 class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-[#008f8a] line-clamp-2 leading-snug transition-colors">
                {{ article.title }}
              </h3>

              <p class="text-xs sm:text-[13px] text-slate-500 line-clamp-2 leading-relaxed">
                {{ article.excerpt }}
              </p>
            </div>
          </div>

          <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="inline-flex items-center gap-1 text-slate-400">
              <Eye class="w-3.5 h-3.5" />
              <span>{{ getArticleViews(article) }} Dilihat</span>
            </span>

            <span class="inline-flex items-center gap-1 font-bold text-[#008f8a] group-hover:translate-x-0.5 transition-transform">
              <span>Baca</span>
              <span aria-hidden="true">→</span>
            </span>
          </div>
        </article>
      </div>
    </div>
  </div>
</template>
