<?php

namespace Forumwright\AiConnect\Courses;

use Forumwright\Courses\Courses;
use Forumwright\Models\Course;
use Forumwright\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** In the course's settings, below who gets it: may students' AI apps read its lessons? For whoever owns the course, as its price is. */
final class CourseSwitch extends Component
{
    #[Locked]
    public int $course;

    /** Never "on": that's a function of its own in Livewire's browser code, and the switch would always look turned on. */
    public bool $reads = false;

    public function mount(int $course): void
    {
        $this->course = $course;
        $this->reads = app(Choice::class)->reads($this->mine());
    }

    public function updatedReads(): void
    {
        app(Choice::class)->say($this->mine(), $this->reads);
    }

    public function render(): View
    {
        return view('ai-connect::course', ['costs' => Choice::costs($this->mine())]);
    }

    private function mine(): Course
    {
        $me = auth()->user();
        $course = Course::query()->with('group')->findOrFail($this->course);
        abort_unless($me instanceof User && app(Courses::class)->canManage($me, $course), 403);

        return $course;
    }
}
