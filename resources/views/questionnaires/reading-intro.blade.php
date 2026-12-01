<h1>{{ $snapshot['title'] }}</h1>
@if (filled($snapshot['description']))
    <p class="reading-description">{{ $snapshot['description'] }}</p>
@endif
@if (filled($snapshot['instructions']))
    <div class="reading-instructions">
        <h2>Instrucciones</h2>
        <p>{{ $snapshot['instructions'] }}</p>
    </div>
@endif
