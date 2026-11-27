<table>
    <thead>
        <tr>
            <th colspan="4" style="text-align: center; font-size: 16px; font-weight: bold;">
                {{ auth()->user()->business->name }} - Product Categories
            </th>
        </tr>
        <tr>
            <th colspan="4" style="text-align: center; font-size: 11px; color: #888;">
                Exported on: {{ date('Y-m-d H:i:s') }}
            </th>
        </tr>
        <tr>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        <tr style="background-color: #f8f9fa; font-weight: bold; border-bottom: 2px solid #000;">
            <th>Category Name</th>
            <th>Description</th>
            <th style="text-align: center;">Status</th>
            <th style="text-align: center;">Product Count</th>
        </tr>
    </thead>
    <tbody>
        @foreach($categories as $category)
        <tr>
            <td>{{ $category->name }}</td>
            <td>{{ $category->description ?? 'N/A' }}</td>
            <td style="text-align: center;">{{ strtoupper($category->status) }}</td>
            <td style="text-align: center;">{{ $category->products_count ?? $category->products()->count() }}</td>
        </tr>
        @endforeach
    </tbody>
</table>