<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laravel Polyglot &mdash; Dashboard</title>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; margin: 0; padding: 0; background: #f4f4f5; color: #111827; }
        .page { max-width: 960px; margin: 0 auto; padding: 2rem 1.5rem 3rem; }
        h1 { margin: 0 0 1.5rem; font-size: 1.75rem; }
        .card { background: #ffffff; border-radius: 1rem; padding: 1.5rem 1.25rem; box-shadow: 0 10px 25px rgba(15,23,42,.06); margin-bottom: 1.5rem; }
        .locale-header { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: .75rem; }
        .locale-header h2 { margin: 0; font-size: 1.25rem; }
        .muted { color: #6b7280; font-size: .85rem; }
        table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        th, td { padding: .4rem .35rem; text-align: left; }
        th { font-weight: 600; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
        tbody tr:nth-child(even) { background: #f9fafb; }
        .percent { text-align: right; white-space: nowrap; }
        .pill { display: inline-flex; align-items: center; padding: .1rem .5rem; border-radius: 999px; font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; }
        .pill-ok { background: #dcfce7; color: #166534; }
        .pill-warn { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
<div class="page">
    <h1>Laravel Polyglot &mdash; Translation Coverage</h1>
    <p class="muted">Fallback locale: <strong>{{ $fallback }}</strong></p>

    @forelse ($locales as $locale)
        <section class="card">
            <div class="locale-header">
                <h2>{{ $locale['locale'] }}</h2>
                <div>
                    <span class="muted">{{ $locale['total_translated'] }} / {{ $locale['total_keys'] }} keys</span>
                    @if (!empty($locale['total_pending']))
                        <span class="muted">&middot; {{ $locale['total_pending'] }} pending</span>
                    @endif
                    @php($p = $locale['percent'])
                    <span class="pill {{ $p >= 99 ? 'pill-ok' : 'pill-warn' }}">{{ number_format($p, 1) }}%</span>
                </div>
            </div>

            <table>
                <thead>
                <tr>
                    <th>Group</th>
                    <th>Translated</th>
                    <th>Pending</th>
                    <th>Total</th>
                    <th class="percent">Coverage</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($locale['groups'] as $group)
                    <tr>
                        <td>{{ $group['group'] }}</td>
                        <td>{{ $group['translated'] }}</td>
                        <td>{{ $group['pending'] ?? 0 }}</td>
                        <td>{{ $group['total'] }}</td>
                        <td class="percent">{{ number_format($group['percent'], 1) }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            @if (!empty($locale['pending_items']))
                <h3 style="margin-top:1.25rem; font-size:1rem;">Pending review</h3>
                <p class="muted" style="margin-bottom:.5rem;">Click Approve to mark a translation as approved without changing its text.</p>
                <div style="margin-bottom:.5rem; display:flex; gap:.5rem; flex-wrap:wrap;">
                    <button type="button" class="btn-approve-all" data-locale="{{ $locale['locale'] }}">Approve all pending in {{ $locale['locale'] }}</button>
                    <button type="button" class="btn-export-pending" data-locale="{{ $locale['locale'] }}">Export pending (JSON)</button>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>Key</th>
                        <th>Preview</th>
                        <th class="percent">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($locale['pending_items'] as $item)
                        <tr data-polyglot-pending-row="{{ $item['locale'] }}::{{ $item['full_key'] }}">
                            <td><code>{{ $item['full_key'] }}</code></td>
                            <td>{{ $item['value'] }}</td>
                            <td class="percent">
                                <button
                                    type="button"
                                    class="btn-approve"
                                    data-group="{{ $item['group'] }}"
                                    data-key="{{ $item['key'] }}"
                                    data-locale="{{ $item['locale'] }}"
                                    data-value="{{ $item['value'] }}"
                                >Approve</button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @empty
        <p class="muted">No locales found.</p>
    @endforelse
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var buttons = document.querySelectorAll('.btn-approve');
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.getAttribute('data-group');
            var key = btn.getAttribute('data-key');
            var locale = btn.getAttribute('data-locale');
            var value = btn.getAttribute('data-value') || '';

            if (!group || !key || !locale) {
                return;
            }

            fetch('{{ url(config('polyglot.ui.route_prefix', 'polyglot') . '/inline-update') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    group: group,
                    key: key,
                    locale: locale,
                    value: value
                })
            }).then(function (response) {
                if (!response.ok) {
                    alert('Failed to approve translation');
                    return;
                }

                var rowKey = locale + '::' + group + '.' + key;
                var row = document.querySelector('[data-polyglot-pending-row="' + rowKey + '"]');
                if (row && row.parentNode) {
                    row.parentNode.removeChild(row);
                }
            }).catch(function () {
                alert('Failed to approve translation');
            });
        });
    });

    var bulkButtons = document.querySelectorAll('.btn-approve-all');
    bulkButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var locale = btn.getAttribute('data-locale');
            if (!locale) return;

            var rows = document.querySelectorAll('[data-polyglot-pending-row^="' + locale + '::"]');
            var items = [];

            rows.forEach(function (row) {
                var keyParts = row.getAttribute('data-polyglot-pending-row').split('::')[1].split('.');
                var group = keyParts.shift();
                var key = keyParts.join('.');
                var valueCell = row.querySelector('td:nth-child(2)');
                var value = valueCell ? valueCell.textContent : '';

                items.push({ group: group, key: key, locale: locale, value: value });
            });

            if (!items.length) return;

            fetch('{{ route('polyglot.api.bulk-approve') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ items: items })
            }).then(function (response) {
                if (!response.ok) {
                    alert('Failed to bulk approve');
                    return;
                }

                rows.forEach(function (row) {
                    if (row && row.parentNode) {
                        row.parentNode.removeChild(row);
                    }
                });
            }).catch(function () {
                alert('Failed to bulk approve');
            });
        });
    });

    var exportButtons = document.querySelectorAll('.btn-export-pending');
    exportButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var locale = btn.getAttribute('data-locale');
            if (!locale) return;

            var url = '{{ route('polyglot.api.pending') }}' + '?locale=' + encodeURIComponent(locale);

            fetch(url, {
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                if (!response.ok) {
                    alert('Failed to export pending');
                    return;
                }

                return response.json();
            }).then(function (json) {
                if (!json || !Array.isArray(json.data)) return;

                var blob = new Blob([JSON.stringify(json.data, null, 2)], { type: 'application/json' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'polyglot-pending-' + locale + '.json';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }).catch(function () {
                alert('Failed to export pending');
            });
        });
    });
});
</script>
</body>
</html>
