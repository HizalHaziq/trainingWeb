<x-public-layout title="Training Programmes" description="Explore training programmes and compare dates, venues, fees and availability.">
    <section class="catalogue-introduction">
        <div class="page-container">
            <nav class="breadcrumb-nav" aria-label="Breadcrumb">
                <a class="text-link" href="{{ route('home') }}">Home</a>
                <span aria-hidden="true">/</span>
                <span>Training Programmes</span>
            </nav>
            <h1 class="mt-3">Training Programmes</h1>
            <p class="mt-2 max-w-2xl">Find a programme that fits your needs. Compare dates, locations and fees before you register.</p>
        </div>
    </section>
    <section class="pb-16 pt-8">
        <div class="page-container">
            <livewire:training-catalogue />
        </div>
    </section>
</x-public-layout>
