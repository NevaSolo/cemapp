<div class="container">
        <h1>Error</h1>
        @if ($message)
            <p>{{ $message }}</p>
        @else
            <p>An error occurred.</p>
        @endif
    </div>