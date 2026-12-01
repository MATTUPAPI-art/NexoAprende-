@if (count($snapshot['questions']) > 0)
    <aside class="reading-progress" data-answer-progress hidden>
        <p id="answer-progress-label" role="status">0 de {{ count($snapshot['questions']) }} preguntas respondidas</p>
        <progress aria-labelledby="answer-progress-label" value="0" max="{{ count($snapshot['questions']) }}"></progress>
    </aside>
@endif
