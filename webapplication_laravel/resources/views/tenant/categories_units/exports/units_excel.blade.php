<table>
    <thead>
        <tr>
            <th colspan="3" style="text-align: center; font-size: 16px; font-weight: bold;">
                {{ auth()->user()->business->name }} - Measurement Units
            </th>
        </tr>
        <tr>
            <th colspan="3" style="text-align: center; font-size: 11px; color: #888;">
                Exported on: {{ date('Y-m-d H:i:s') }}
            </th>
        </tr>
        <tr>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        <tr style="background-color: #f8f9fa; font-weight: bold; border-bottom: 2px solid #000;">
            <th>Unit Name</th>
            <th style="text-align: center;">Short Name</th>
            <th style="text-align: center;">Product Count</th>
        </tr>
    </thead>
    <tbody>
        @foreach($units as $unit)
        <tr>
            <td>{{ $unit->name }}</td>
            <td style="text-align: center;">{{ $unit->short_name }}</td>
            <td style="text-align: center;">{{ $unit->products_count ?? $unit->products()->count() }}</td>
        </tr>
        @endforeach
    </tbody>
</table>