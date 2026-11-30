<div class="space-y-5">
    @foreach($roles as $role)
        <section class="space-y-2">
            <h3 class="font-semibold">{{ $role->label() }}</h3>
            @if($permissions[$role->value] ?? [])
                <ul class="grid gap-2 text-sm sm:grid-cols-2">
                    @foreach($permissions[$role->value] as $permission)
                        <li>{{ str($permission)->replace(['.', '_'], ' ')->ucfirst() }}</li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm">No staff workspace permissions.</p>
            @endif
        </section>
    @endforeach
</div>
