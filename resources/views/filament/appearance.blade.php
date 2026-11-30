@props(['simple' => false])
<div class="{{ $simple ? 'admin-simple-appearance' : 'admin-topbar-appearance' }}">
    <x-appearance-controls />
</div>
