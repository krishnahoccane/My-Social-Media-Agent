<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: system-ui, sans-serif; color: #111827; margin: 2rem; }
        h1 { font-size: 1.5rem; margin-bottom: 0.25rem; }
        .meta { color: #4b5563; font-size: 0.875rem; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.85rem; }
        th, td { border: 1px solid #d1d5db; padding: 0.5rem; text-align: left; }
        th { background: #f3f4f6; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
        .box { border: 1px solid #d1d5db; padding: 0.75rem; border-radius: 6px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()" style="margin-bottom:1rem;padding:0.5rem 1rem;">Print / Save as PDF</button>
    <h1>{{ $report->title }}</h1>
    <div class="meta">Period: {{ $report->period_start->toDateString() }} to {{ $report->period_end->toDateString() }} · Type: {{ ucfirst($report->report_type) }}</div>

    @php($ov = $report->payload_json['overview'] ?? [])
    <div class="grid">
        <div class="box"><strong>Published Posts</strong><div>{{ $ov['published_posts'] ?? 0 }}</div></div>
        <div class="box"><strong>Engagements</strong><div>{{ $ov['total_engagements'] ?? 'Unavailable' }}</div></div>
        <div class="box"><strong>Reach</strong><div>{{ $ov['total_reach'] ?? 'Unavailable' }}</div></div>
        <div class="box"><strong>Impressions</strong><div>{{ $ov['total_impressions'] ?? 'Unavailable' }}</div></div>
    </div>

    <h2>Post Performance</h2>
    <table>
        <thead>
            <tr>
                <th>Platform</th><th>Post ID</th><th>Campaign</th><th>Reach</th><th>Impressions</th><th>Views</th><th>Engagements</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report->payload_json['top_posts'] ?? [] as $row)
                <tr>
                    <td>{{ $row['platform'] }}</td>
                    <td>{{ $row['platform_post_id'] }}</td>
                    <td>{{ $row['campaign'] ?? '—' }}</td>
                    <td>{{ $row['reach'] ?? 'N/A' }}</td>
                    <td>{{ $row['impressions'] ?? 'N/A' }}</td>
                    <td>{{ $row['views'] ?? 'N/A' }}</td>
                    <td>{{ $row['engagements'] ?? 'N/A' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No post analytics recorded for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
