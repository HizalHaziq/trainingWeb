<x-emails.layout :subject="$heading">
    <h2>{{ $heading }}</h2>
    <p>{{ $messageBody }}</p>
    <a href="{{ $actionUrl }}" class="btn">Open the training portal</a>
</x-emails.layout>
