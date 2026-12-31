{{-- Its key has who gets the course in it, so a new choice there is asked about anew. --}}
@if (app(\Forumwright\Courses\Courses::class)->canManage(auth()->user(), $course))
    @livewire('forumwright-ai-connect-course', ['course' => $course->id], key('ai-connect-course-'.$course->id.'-'.$course->access.'-'.$course->access_group_id))
@endif
