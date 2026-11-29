<?php

namespace App\Livewire;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Alumni directory with search and filters. Hidden fields are never searchable or filterable. */
class Directory extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $year = '';

    #[Url(except: '')]
    public string $major = '';

    #[Url(except: '')]
    public string $company = '';

    #[Url(except: '')]
    public string $city = '';

    #[Url(except: false)]
    public bool $mentors = false;

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'year', 'major', 'company', 'city', 'mentors');
        $this->resetPage();
    }

    protected function alumni(): Builder
    {
        return User::query()->where('role', Role::Alumni)->where('status', ApprovalStatus::Approved);
    }

    /** @return Collection<int, mixed> */
    protected function options(string $field, bool $public = true): Collection
    {
        return $this->alumni()
            ->whereNotNull($field)
            ->when($public, fn ($q) => $q->where("privacy->{$field}", true))
            ->distinct()
            ->orderBy($field, $field === 'graduation_year' ? 'desc' : 'asc')
            ->pluck($field);
    }

    #[Computed]
    public function filterOptions(): array
    {
        return [
            'years' => $this->options('graduation_year', public: false),
            'majors' => $this->options('major', public: false),
            'companies' => $this->options('company'),
            'cities' => $this->options('city'),
        ];
    }

    public function render(): View
    {
        $members = $this->alumni()
            ->search($this->search)
            ->when($this->year !== '', fn ($q) => $q->where('graduation_year', (int) $this->year))
            ->when($this->major !== '', fn ($q) => $q->where('major', $this->major))
            ->when($this->company !== '', fn ($q) => $q->wherePublic('company', $this->company))
            ->when($this->city !== '', fn ($q) => $q->wherePublic('city', $this->city))
            ->when($this->mentors, fn ($q) => $q->where('open_to_mentoring', true))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.directory', [
            'members' => $members,
            'viewer' => auth()->user(),
        ]);
    }
}
