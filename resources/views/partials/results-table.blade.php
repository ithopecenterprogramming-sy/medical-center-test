<div class="table-wrap">
    <table>
        <thead><tr><th>المعيار</th><th>القيمة</th><th>الوحدة</th><th>الطبيعي</th></tr></thead>
        <tbody>
        @foreach ($results as $r)
            <tr>
                <td>{{ $r->name }}</td>
                <td><b>{{ (float) $r->value }}</b> @if ($r->flag())<span class="badge cancelled">{{ $r->flag() === 'high' ? 'مرتفع' : 'منخفض' }}</span>@endif</td>
                <td>{{ $r->unit }}</td>
                <td dir="ltr">{{ $r->min_value !== null ? (float) $r->min_value : '' }} - {{ $r->max_value !== null ? (float) $r->max_value : '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
