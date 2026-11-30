<x-public-layout :title="'Register — ' . $training->title" :description="'Register for ' . $training->title . ' scheduled on ' . $session->starts_at->format('d M Y')">
    <livewire:public-training-registration :training="$training" :session="$session" />
</x-public-layout>

