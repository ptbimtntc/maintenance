{{--
    Organization Chart "Wall" view, made for a TV: every team of the visible
    tree (OrganizationChartController::wallTeams) as one slide - the leader
    on top, members as a photo mosaic sized to fit the screen. "TV mode"
    goes fullscreen and advances slides on a timer. Engine:
    resources/js/org-wall.js; styles: resources/css/org-wall.css.
--}}
@php
    $initialsOf = fn ($employee) => Str::of((string) $employee->full_name)->explode(' ')->filter()->map(fn ($p) => Str::upper(Str::substr($p, 0, 1)))->take(2)->implode('');
    $roleOf = fn ($employee) => $employee->skillPosition?->name ?? $employee->position?->title;
    $categoryOf = fn ($employee) => in_array($employee->workforce_category, ['BC', 'WCM', 'INTERN'], true) ? strtolower($employee->workforce_category) : null;
    $photoOf = fn ($employee) => \App\Support\LototoEmployeePhoto::url($employee, 'employees.photo');
    $total = $wallTeams->count();
@endphp

@if ($wallTeams->isEmpty())
    <div class="rounded-2xl border border-neutral-200 bg-white px-4 py-16 text-center text-sm text-neutral-500 shadow-sm">
        {{ $filtered ? 'No teams match your search or filters.' : 'No teams to show yet.' }}
    </div>
@else
    <section class="org-wall" data-org-wall aria-label="Organization wall" aria-roledescription="carousel">
        <div class="org-wall__bar">
            <div class="flex items-center gap-1">
                <button type="button" class="org-wall__btn" data-wall-prev aria-label="Previous team">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                </button>
                <button type="button" class="org-wall__btn" data-wall-play aria-pressed="false">
                    <svg class="h-4 w-4 org-wall__icon-play" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.04-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14Z" /></svg>
                    <svg class="h-4 w-4 org-wall__icon-pause" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z" /></svg>
                    <span data-wall-play-label>Play</span>
                </button>
                <button type="button" class="org-wall__btn" data-wall-next aria-label="Next team">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </button>
                <label class="ml-2 flex items-center gap-1.5 text-xs">
                    <span class="org-wall__muted">Every</span>
                    <select data-wall-interval class="org-wall__select">
                        @foreach ([10, 20, 30, 60] as $seconds)
                            <option value="{{ $seconds }}" @selected($seconds === 20)>{{ $seconds }} s</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <p class="org-wall__muted text-xs tabular-nums"><span data-wall-current>1</span> / {{ $total }}</p>
            <button type="button" class="org-wall__btn org-wall__btn--primary" data-wall-tv>
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" /></svg>
                <span data-wall-tv-label>TV mode</span>
            </button>
        </div>

        <div class="org-wall__progress" aria-hidden="true"><span data-wall-progress></span></div>

        <div class="org-wall__slides">
            @foreach ($wallTeams as $team)
                @php
                    $leader = $team['leader'];
                    $members = $team['members'];
                    $leaderPhoto = $photoOf($leader);
                    // Columns so the mosaic fills a 16:9 screen without scrolling.
                    $cols = max(3, min(12, (int) ceil(sqrt($members->count() * 2.2))));
                @endphp
                <article class="org-wall__slide" data-wall-slide @if (! $loop->first) hidden @endif
                         aria-roledescription="slide" aria-label="Team {{ $loop->iteration }} of {{ $total }}: {{ $leader->full_name }}">
                    <header class="org-wall__leader">
                        <span class="org-wall__leader-photo">
                            <span>{{ $initialsOf($leader) }}</span>
                            @if ($leaderPhoto)
                                <img data-src="{{ $leaderPhoto }}" alt="" onerror="this.remove()">
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span class="org-wall__eyebrow">Team of</span>
                            <span class="org-wall__leader-name">{{ $leader->full_name }}</span>
                            <span class="org-wall__muted block truncate">{{ $leader->employee_number }}@if ($roleOf($leader)) · {{ $roleOf($leader) }}@endif</span>
                        </span>
                        <span class="org-wall__count">{{ $members->count() }} <small>{{ Str::plural('member', $members->count()) }}</small></span>
                    </header>

                    <ul class="org-wall__grid" style="--cols: {{ $cols }}">
                        @foreach ($members as $member)
                            @php
                                $photo = $photoOf($member);
                                $category = $categoryOf($member);
                            @endphp
                            <li class="org-wall__tile">
                                <span class="org-wall__photo">
                                    <span>{{ $initialsOf($member) }}</span>
                                    @if ($photo)
                                        <img data-src="{{ $photo }}" alt="" onerror="this.remove()">
                                    @endif
                                    @if ($category)
                                        <span class="org-wall__stripe org-wall__stripe--{{ $category }}"></span>
                                    @endif
                                </span>
                                <span class="org-wall__name">{{ $member->full_name }}</span>
                                <span class="org-wall__role">{{ $roleOf($member) ?: $member->employee_number }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </section>
@endif
