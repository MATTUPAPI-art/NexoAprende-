<p>{{ $content['description'] }}</p>
<p>{{ $content['instructions'] }}</p>
<ol>
    @foreach ($content['questions'] as $question)
        <li>
            <p>{{ $question['text'] }}</p>
            @if ($question['image'] && isset($record))
                <img src="{{ route('professional.templates.media', [$record, $question['image']]) }}" alt="Material educativo de la pregunta" loading="lazy" width="240">
            @elseif ($question['image'])
                <p>La pregunta tiene un adjunto.</p>
            @endif
            @if ($question['options'])
                <ul>
                    @foreach ($question['options'] as $option)
                        <li>{{ $option['text'] }}
                            @if ($option['image'] && isset($record))
                                <img src="{{ route('professional.templates.media', [$record, $option['image']]) }}" alt="Material educativo de la opción" loading="lazy" width="160">
                            @elseif ($option['image'])
                                (con adjunto)
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ol>
