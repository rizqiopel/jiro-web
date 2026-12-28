@if (! empty($entry->tldr))
    <aside class="pub-tldr" aria-label="{{ __('Quick summary') }}">
        <h2 class="pub-tldr-title">{{ __('Quick summary') }}</h2>
        <p class="pub-tldr-text">{{ $entry->tldr }}</p>
    </aside>
@endif

@php
    $renderedBody = $entry->renderedBodyHtml();
@endphp
@if ($renderedBody !== '')
    <div class="pub-prose">
        {!! $renderedBody !!}
    </div>
@endif

@if (! empty($entry->comparison_table['headers']) && ! empty($entry->comparison_table['rows']))
    <section class="pub-table-block" aria-label="{{ $entry->comparison_table['caption'] ?? __('Comparison table') }}">
        <div class="pub-table-scroll">
            <table class="pub-table">
                @if (! empty($entry->comparison_table['caption']))
                    <caption>{{ $entry->comparison_table['caption'] }}</caption>
                @endif
                <thead>
                    <tr>
                        @foreach ($entry->comparison_table['headers'] as $header)
                            <th scope="col">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entry->comparison_table['rows'] as $row)
                        <tr>
                            @foreach ($entry->comparison_table['headers'] as $colIndex => $_)
                                <td>{{ $row[$colIndex] ?? '' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

@if (! empty($entry->faqs))
    <section class="pub-faq-block" aria-labelledby="entry-faq-heading">
        <h2 id="entry-faq-heading" class="pub-section-title" style="margin-bottom: 1rem;">
            {{ __('Frequently asked questions') }}
        </h2>
        <div class="pub-faq-list">
            @foreach ($entry->faqs as $faq)
                @if (! empty($faq['question']) && ! empty($faq['answer']))
                    <details class="pub-faq-item">
                        <summary class="pub-faq-question">
                            <span>{{ $faq['question'] }}</span>
                        </summary>
                        <div class="pub-faq-answer">
                            <p style="margin: 0;">{{ $faq['answer'] }}</p>
                        </div>
                    </details>
                @endif
            @endforeach
        </div>
    </section>
@endif

@if (! empty($entry->sources))
    <section class="pub-sources-block" aria-labelledby="entry-sources-heading">
        <h2 id="entry-sources-heading" class="pub-section-title" style="margin-bottom: 0.75rem;">
            {{ __('References and sources') }}
        </h2>
        <ul class="pub-sources-list">
            @foreach ($entry->sources as $source)
                @if (! empty($source['title']) && ! empty($source['url']))
                    <li>
                        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">
                            {{ $source['title'] }}
                        </a>
                        @if (! empty($source['publisher']))
                            <span> ({{ $source['publisher'] }})</span>
                        @endif
                    </li>
                @endif
            @endforeach
        </ul>
    </section>
@endif
