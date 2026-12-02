<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/lib/axios'
import { RefreshCw, Users, Eye, Calendar, Globe, Smartphone, Monitor, Tablet } from 'lucide-vue-next'

interface DailyPoint {
  date: string
  label: string
  views: number
  unique_visitors: number
}

interface TopPageItem {
  path: string
  views: number
  percentage: number
}

interface DeviceItem {
  device: string
  label: string
  count: number
  percentage: number
}

interface VisitorStatsData {
  summary: {
    today_views: number
    today_unique: number
    online_now: number
    month_views: number
    total_views: number
  }
  daily_chart: DailyPoint[]
  top_pages: TopPageItem[]
  device_breakdown: DeviceItem[]
}

const stats = ref<VisitorStatsData>({
  summary: {
    today_views: 0,
    today_unique: 0,
    online_now: 0,
    month_views: 0,
    total_views: 0,
  },
  daily_chart: [],
  top_pages: [],
  device_breakdown: [
    { device: 'mobile', label: 'Mobile', count: 0, percentage: 0 },
    { device: 'desktop', label: 'Desktop', count: 0, percentage: 0 },
    { device: 'tablet', label: 'Tablet', count: 0, percentage: 0 },
  ],
})

const isLoading = ref(false)
const hoveredIndex = ref<number | null>(null)

async function fetchStats() {
  isLoading.value = true
  try {
    const response = await api.get<{ success: boolean; data: VisitorStatsData }>('/admin/visitor-stats')
    if (response.data?.data) {
      stats.value = response.data.data
    }
  } catch {
    // Graceful empty state jika tabel belum dimigrasi
  } finally {
    isLoading.value = false
  }
}

const maxChartViews = computed(() => {
  const maxVal = Math.max(...(stats.value.daily_chart || []).map((d) => d.views), 1)
  return maxVal
})

const svgLinePoints = computed(() => {
  const list = stats.value.daily_chart || []
  if (list.length === 0) return ''
  const width = 560
  const height = 140
  const padX = 20
  const padY = 14
  const usableW = width - padX * 2
  const usableH = height - padY * 2
  const stepX = list.length > 1 ? usableW / (list.length - 1) : 0

  return list
    .map((point, i) => {
      const x = padX + i * stepX
      const ratio = point.views / maxChartViews.value
      const y = height - padY - ratio * usableH
      return `${x.toFixed(1)},${y.toFixed(1)}`
    })
    .join(' ')
})

function getDeviceColor(device: string): string {
  if (device === 'mobile') return 'bg-emerald-500'
  if (device === 'desktop') return 'bg-sky-500'
  return 'bg-amber-500'
}

function formatNumber(val: number): string {
  return new Intl.NumberFormat('id-ID').format(val || 0)
}

onMounted(() => {
  fetchStats()
})
</script>

<template>
  <section class="space-y-5">
    <!-- Section Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h3 class="text-base sm:text-lg font-bold text-white tracking-tight">
          Statistik &amp; Analitik Pengunjung Web
        </h3>
        <p class="text-xs text-slate-400">
          Pantau trafik kunjungan publik, tren 14 hari terakhir, perangkat pengunjung, dan halaman terpopuler.
        </p>
      </div>

      <button
        type="button"
        @click="fetchStats"
        :disabled="isLoading"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0b211a] border border-[#143d30] hover:border-emerald-500/40 text-xs font-semibold text-emerald-400 transition-colors cursor-pointer self-start sm:self-auto disabled:opacity-50"
      >
        <RefreshCw class="w-3.5 h-3.5" :class="isLoading ? 'animate-spin' : ''" />
        <span>Perbarui Data</span>
      </button>
    </div>

    <!-- 4 Kartu Metrik Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <!-- Sedang Online -->
      <div class="bg-[#0b211a] border border-[#143d30] rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400">Sedang Online</span>
          <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 text-[10px] font-bold">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            LIVE
          </span>
        </div>
        <div class="flex items-end justify-between">
          <span class="text-2xl sm:text-3xl font-bold text-white font-mono">
            {{ formatNumber(stats.summary.online_now) }}
          </span>
          <Users class="w-5 h-5 text-emerald-400/70" />
        </div>
        <p class="text-[11px] text-slate-400">Aktif dalam 5 menit terakhir</p>
      </div>

      <!-- Pengunjung Hari Ini -->
      <div class="bg-[#0b211a] border border-[#143d30] rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400">Pengunjung Hari Ini</span>
          <span class="px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-400 text-[10px] font-bold">
            {{ formatNumber(stats.summary.today_unique) }} Unik
          </span>
        </div>
        <div class="flex items-end justify-between">
          <span class="text-2xl sm:text-3xl font-bold text-white font-mono">
            {{ formatNumber(stats.summary.today_views) }}
          </span>
          <Eye class="w-5 h-5 text-sky-400/70" />
        </div>
        <p class="text-[11px] text-slate-400">Total tampilan halaman hari ini</p>
      </div>

      <!-- Pengunjung Bulan Ini -->
      <div class="bg-[#0b211a] border border-[#143d30] rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400">Pengunjung Bulan Ini</span>
          <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-400 text-[10px] font-bold">
            BULANAN
          </span>
        </div>
        <div class="flex items-end justify-between">
          <span class="text-2xl sm:text-3xl font-bold text-white font-mono">
            {{ formatNumber(stats.summary.month_views) }}
          </span>
          <Calendar class="w-5 h-5 text-amber-400/70" />
        </div>
        <p class="text-[11px] text-slate-400">Akumulasi kunjungan bulan berjalan</p>
      </div>

      <!-- Total Kunjungan -->
      <div class="bg-[#0b211a] border border-[#143d30] rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-semibold text-slate-400">Total Kunjungan</span>
          <span class="px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-300 text-[10px] font-bold">
            SEMUA
          </span>
        </div>
        <div class="flex items-end justify-between">
          <span class="text-2xl sm:text-3xl font-bold text-white font-mono">
            {{ formatNumber(stats.summary.total_views) }}
          </span>
          <Globe class="w-5 h-5 text-purple-400/70" />
        </div>
        <p class="text-[11px] text-slate-400">Seluruh kunjungan tercatat</p>
      </div>
    </div>

    <!-- Grafik Tren 14 Hari + Perangkat & Halaman Populer -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
      <!-- Grafik Tren Kunjungan 14 Hari Terakhir (SVG + CSS Murni) -->
      <div class="lg:col-span-7 bg-[#0b211a] border border-[#143d30] rounded-2xl p-5 flex flex-col justify-between space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h4 class="text-sm font-bold text-white">Tren Kunjungan 14 Hari Terakhir</h4>
            <p class="text-[11px] text-slate-400">Arahkan kursor atau sentuh batang untuk detail harian</p>
          </div>
          <div v-if="hoveredIndex !== null && stats.daily_chart[hoveredIndex]" class="px-3 py-1 rounded-xl bg-[#071913] border border-[#143d30] text-[11px]">
            <span class="font-bold text-emerald-400">{{ stats.daily_chart[hoveredIndex].label }}:</span>
            <span class="text-white font-semibold ml-1">{{ formatNumber(stats.daily_chart[hoveredIndex].views) }} views</span>
            <span class="text-slate-400 ml-1">({{ formatNumber(stats.daily_chart[hoveredIndex].unique_visitors) }} unik)</span>
          </div>
        </div>

        <!-- SVG Trend Polyline + CSS Bar Chart -->
        <div class="relative pt-2">
          <svg
            v-if="stats.daily_chart.length > 0"
            viewBox="0 0 560 140"
            class="w-full h-36 overflow-visible"
            preserveAspectRatio="none"
            aria-label="Grafik tren kunjungan 14 hari terakhir"
          >
            <!-- Horizontal guide lines -->
            <line x1="0" y1="35" x2="560" y2="35" stroke="currentColor" class="text-slate-500/15" stroke-dasharray="4 4" />
            <line x1="0" y1="75" x2="560" y2="75" stroke="currentColor" class="text-slate-500/15" stroke-dasharray="4 4" />
            <line x1="0" y1="115" x2="560" y2="115" stroke="currentColor" class="text-slate-500/15" stroke-dasharray="4 4" />

            <!-- Trend Polyline -->
            <polyline
              fill="none"
              stroke="#10b981"
              stroke-width="2.5"
              stroke-linecap="round"
              stroke-linejoin="round"
              :points="svgLinePoints"
            />
          </svg>

          <!-- Interactive 14-Day CSS Bars -->
          <div class="grid grid-cols-14 gap-1.5 items-end h-28 pt-2 border-b border-[#143d30] pb-1">
            <div
              v-for="(day, idx) in stats.daily_chart"
              :key="day.date"
              @mouseenter="hoveredIndex = idx"
              @mouseleave="hoveredIndex = null"
              @click="hoveredIndex = idx"
              class="flex flex-col items-center justify-end h-full group cursor-pointer"
              :title="`${day.label}: ${day.views} views (${day.unique_visitors} unik)`"
            >
              <div
                class="w-full rounded-t-md transition-all duration-300"
                :class="hoveredIndex === idx ? 'bg-emerald-400' : 'bg-[#008f8a]/75 group-hover:bg-emerald-400'"
                :style="{
                  height: `${Math.max(day.views > 0 ? 10 : 4, Math.round((day.views / maxChartViews) * 100))}%`
                }"
              ></div>
            </div>
          </div>

          <!-- X-Axis Labels -->
          <div v-if="stats.daily_chart.length > 0" class="flex items-center justify-between text-[10px] text-slate-400 pt-2 font-mono">
            <span>{{ stats.daily_chart[0]?.label }}</span>
            <span>{{ stats.daily_chart[Math.floor(stats.daily_chart.length / 2)]?.label }}</span>
            <span>{{ stats.daily_chart[stats.daily_chart.length - 1]?.label }}</span>
          </div>
        </div>
      </div>

      <!-- Kanan: Persentase Perangkat & Top 5 Halaman -->
      <div class="lg:col-span-5 space-y-5">
        <!-- Panel Persentase Perangkat -->
        <div class="bg-[#0b211a] border border-[#143d30] rounded-2xl p-5 space-y-3.5">
          <h4 class="text-sm font-bold text-white">Persentase Perangkat Pengunjung</h4>

          <div class="space-y-3">
            <div v-for="dev in stats.device_breakdown" :key="dev.device" class="space-y-1.5">
              <div class="flex items-center justify-between text-xs">
                <span class="inline-flex items-center gap-2 font-semibold text-slate-200">
                  <Smartphone v-if="dev.device === 'mobile'" class="w-3.5 h-3.5 text-emerald-400" />
                  <Monitor v-else-if="dev.device === 'desktop'" class="w-3.5 h-3.5 text-sky-400" />
                  <Tablet v-else class="w-3.5 h-3.5 text-amber-400" />
                  <span>{{ dev.label }}</span>
                </span>
                <span class="text-[11px] font-mono text-slate-300">
                  {{ formatNumber(dev.count) }} ({{ dev.percentage }}%)
                </span>
              </div>
              <div class="w-full h-2 rounded-full bg-[#071913] overflow-hidden">
                <div
                  class="h-full rounded-full transition-all duration-500"
                  :class="getDeviceColor(dev.device)"
                  :style="{ width: `${Math.min(100, Math.max(0, dev.percentage))}%` }"
                ></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabel Peringkat 5 Halaman Terpopuler -->
        <div class="bg-[#0b211a] border border-[#143d30] rounded-2xl p-5 space-y-3.5">
          <h4 class="text-sm font-bold text-white">5 Halaman Terpopuler</h4>

          <div v-if="stats.top_pages.length === 0" class="text-xs text-slate-400 py-4 text-center">
            Belum ada data kunjungan halaman publik tercatat.
          </div>

          <div v-else class="space-y-3">
            <div v-for="(page, idx) in stats.top_pages" :key="page.path" class="space-y-1">
              <div class="flex items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="text-[10px] font-mono font-bold text-emerald-400 w-4 shrink-0">
                    {{ idx + 1 }}.
                  </span>
                  <span class="font-medium text-slate-200 truncate" :title="page.path">
                    {{ page.path }}
                  </span>
                </div>
                <span class="text-[11px] font-mono text-slate-300 shrink-0">
                  {{ formatNumber(page.views) }} ({{ page.percentage }}%)
                </span>
              </div>
              <div class="w-full h-1.5 rounded-full bg-[#071913] overflow-hidden">
                <div
                  class="h-full rounded-full bg-[#008f8a] transition-all duration-500"
                  :style="{ width: `${Math.min(100, Math.max(0, page.percentage))}%` }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
