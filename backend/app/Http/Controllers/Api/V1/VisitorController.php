<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PageVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class VisitorController extends Controller
{
    /**
     * Mencatat kunjungan halaman publik secara ringan dan non-blocking.
     */
    public function track(Request $request): Response
    {
        if ($request->bearerToken()) {
            return response()->noContent();
        }

        $ua = (string) $request->userAgent();
        if ($ua === '' || $this->isBot($ua)) {
            return response()->noContent();
        }

        $rawPath = $request->input('path');
        $rawReferrer = $request->input('referrer');

        if ($rawPath === null && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $rawPath = $decoded['path'] ?? null;
                $rawReferrer = $decoded['referrer'] ?? $rawReferrer;
            }
        }

        $parsedPath = parse_url((string) ($rawPath ?: '/'), PHP_URL_PATH) ?: '/';
        $path = '/' . ltrim($parsedPath, '/');
        if (strlen($path) > 1) {
            $path = rtrim($path, '/');
        }
        $path = mb_substr($path, 0, 255);

        if ($this->shouldIgnorePath($path)) {
            return response()->noContent();
        }

        $referrer = null;
        if (is_string($rawReferrer) && trim($rawReferrer) !== '') {
            $referrer = mb_substr(trim($rawReferrer), 0, 500);
        }

        $ip = (string) ($request->ip() ?? '0.0.0.0');
        $visitorHash = hash('sha256', $ip . '|' . substr($ua, 0, 200) . '|' . now()->toDateString());

        try {
            $existing = PageVisit::where('visitor_hash', $visitorHash)
                ->whereDate('visited_at', today())
                ->first();

            if ($existing) {
                $existing->update(['visited_at' => now()]);
            } else {
                PageVisit::create([
                    'path'         => $path,
                    'visitor_hash' => $visitorHash,
                    'device_type'  => $this->detectDeviceType($ua),
                    'referrer'     => $referrer,
                    'visited_at'   => now(),
                ]);
            }
        } catch (\Throwable) {
            // Abaikan error DB agar tidak pernah mengganggu pengunjung publik
        }

        return response()->noContent();
    }

    /**
     * Mengembalikan statistik & persentase pengunjung untuk Dashboard Admin.
     */
    public function stats(): JsonResponse
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $onlineCutoff = $now->copy()->subMinutes(5);
        $chartStart = $now->copy()->subDays(13)->startOfDay();

        $totalViews = (int) PageVisit::count();
        $todayViews = (int) PageVisit::where('visited_at', '>=', $todayStart)->count();
        $todayUnique = (int) PageVisit::where('visited_at', '>=', $todayStart)
            ->distinct('visitor_hash')
            ->count('visitor_hash');
        $onlineNow = (int) PageVisit::where('visited_at', '>=', $onlineCutoff)
            ->distinct('visitor_hash')
            ->count('visitor_hash');
        $monthViews = (int) PageVisit::where('visited_at', '>=', $monthStart)->count();

        // Grafik harian 14 hari terakhir
        $dailyRows = PageVisit::query()
            ->select([
                DB::raw('DATE(visited_at) as visit_date'),
                DB::raw('COUNT(*) as views'),
                DB::raw('COUNT(DISTINCT visitor_hash) as unique_visitors'),
            ])
            ->where('visited_at', '>=', $chartStart)
            ->groupBy('visit_date')
            ->orderBy('visit_date')
            ->get()
            ->keyBy('visit_date');

        $dailyChart = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dateKey = $day->toDateString();
            $row = $dailyRows->get($dateKey);
            $dailyChart[] = [
                'date'            => $dateKey,
                'label'           => $day->format('d M'),
                'views'           => $row ? (int) $row->views : 0,
                'unique_visitors' => $row ? (int) $row->unique_visitors : 0,
            ];
        }

        // Top 5 halaman paling banyak dikunjungi
        $topPages = PageVisit::query()
            ->select([
                'path',
                DB::raw('COUNT(*) as views'),
            ])
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(5)
            ->get()
            ->map(function ($row) use ($totalViews) {
                $views = (int) $row->views;
                return [
                    'path'       => $row->path,
                    'views'      => $views,
                    'percentage' => $totalViews > 0 ? round(($views / $totalViews) * 100, 1) : 0,
                ];
            })
            ->values();

        // Breakdown perangkat (Mobile, Desktop, Tablet)
        $deviceCounts = PageVisit::query()
            ->select([
                'device_type',
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('device_type')
            ->pluck('total', 'device_type');

        $deviceLabels = [
            'mobile'  => 'Mobile',
            'desktop' => 'Desktop',
            'tablet'  => 'Tablet',
        ];

        $deviceBreakdown = [];
        foreach ($deviceLabels as $key => $label) {
            $count = (int) ($deviceCounts[$key] ?? 0);
            $deviceBreakdown[] = [
                'device'     => $key,
                'label'      => $label,
                'count'      => $count,
                'percentage' => $totalViews > 0 ? round(($count / $totalViews) * 100, 1) : 0,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'summary' => [
                    'today_views'  => $todayViews,
                    'today_unique' => $todayUnique,
                    'online_now'   => $onlineNow,
                    'month_views'  => $monthViews,
                    'total_views'  => $totalViews,
                ],
                'daily_chart'      => $dailyChart,
                'top_pages'        => $topPages,
                'device_breakdown' => $deviceBreakdown,
            ],
        ]);
    }

    protected function shouldIgnorePath(string $path): bool
    {
        $lower = strtolower($path);
        foreach (['/admin', '/panel-panitia', '/login', '/api', '/sanctum'] as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return true;
            }
        }

        return (bool) preg_match('/\.(css|js|map|png|jpg|jpeg|gif|svg|ico|webp|woff2?|ttf|eot|json|xml|txt)$/i', $lower);
    }

    protected function isBot(string $ua): bool
    {
        return (bool) preg_match(
            '/bot|crawl|spider|slurp|whatsapp|facebookexternalhit|facebot|twitterbot|telegrambot|linkedinbot|discordbot|slackbot|pinterest|headless|lighthouse|pagespeed|gtmetrix|curl|wget/i',
            $ua
        );
    }

    protected function detectDeviceType(string $ua): string
    {
        if (preg_match('/ipad|tablet|playbook|silk|android(?!.*mobile)/i', $ua)) {
            return 'tablet';
        }
        if (preg_match('/mobi|iphone|ipod|android.*mobile|windows phone|blackberry/i', $ua)) {
            return 'mobile';
        }
        return 'desktop';
    }
}
