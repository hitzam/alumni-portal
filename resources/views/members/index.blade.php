<x-layouts.app title="Member directory">
    <x-page-header title="Member directory" subtitle="Find classmates and alumni. Each member chooses which details are visible.">
        <x-slot:actions>
            <a href="{{ route('profile.edit') }}" class="btn btn-secondary">Edit my profile &amp; privacy</a>
        </x-slot:actions>
    </x-page-header>

    <livewire:directory />
</x-layouts.app>
