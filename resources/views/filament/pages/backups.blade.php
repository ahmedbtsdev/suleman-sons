<x-filament-panels::page>
    @php($rows = $this->backups())

    <x-filament::section heading="Stored backups" description="Database dump plus storage/app/public and storage/app/private. Restoring is a manual procedure (docs/RUNBOOK.md).">
        @if ($rows === [])
            <p>No backups yet. Use “Run backup now”, or wait for the nightly run at 02:00.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                    <thead>
                        <tr style="text-align:left;border-bottom:1px solid rgba(127,127,127,.3)">
                            <th style="padding:.5rem">Date</th>
                            <th style="padding:.5rem">File</th>
                            <th style="padding:.5rem">Disk</th>
                            <th style="padding:.5rem">Size</th>
                            <th style="padding:.5rem"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr style="border-bottom:1px solid rgba(127,127,127,.15)">
                                <td style="padding:.5rem">{{ $row['date'] }} <span style="opacity:.6">({{ $row['age'] }})</span></td>
                                <td style="padding:.5rem;font-family:monospace">{{ $row['file'] }}</td>
                                <td style="padding:.5rem">{{ $row['disk'] }}</td>
                                <td style="padding:.5rem">{{ $row['size'] }}</td>
                                <td style="padding:.5rem;text-align:right">
                                    @if ($row['url'])
                                        <x-filament::button tag="a" :href="$row['url']" size="sm" color="gray" icon="heroicon-o-arrow-down-tray">Download</x-filament::button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
