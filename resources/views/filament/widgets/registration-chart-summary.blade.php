<table>
    <caption>Current registration counts by status</caption>
    <thead><tr><th scope="col">Status</th><th scope="col">Registrations</th></tr></thead>
    <tbody>
        @foreach($data['labels'] as $index => $label)
            <tr><th scope="row">{{ $label }}</th><td>{{ $data['datasets'][0]['data'][$index] }}</td></tr>
        @endforeach
    </tbody>
</table>
