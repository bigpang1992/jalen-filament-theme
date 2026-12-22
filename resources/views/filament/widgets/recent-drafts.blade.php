<x-filament::section :heading="__('admin.desk.drafts')">
    @if ($this->drafts() === [])
        <p class="jalen-data-table__empty">{{ __('admin.desk.drafts_empty') }}</p>
    @else
        <div class="jalen-data-table">
            <table>
                <tbody>
                    @foreach ($this->drafts() as $draft)
                        <tr>
                            <th>{{ $draft['kind'] }}</th>
                            <td><a href="{{ $draft['url'] }}">{{ $draft['title'] }}</a></td>
                            <td>{{ $draft['updated'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
