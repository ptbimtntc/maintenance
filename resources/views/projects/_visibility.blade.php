{{-- Visibility picker shared by "New project" and "Project settings".
     Expects $hasTeam (owner has direct reports) and optional $project. --}}
@php
$vis = old('visibility', $project->visibility ?? 'private');
$sup = (bool) old('share_superiors', $project->share_superiors ?? true);
$team = (bool) old('share_team', $project->share_team ?? false);
@endphp
<fieldset x-data="{ vis: @js($vis) }" class="space-y-2">
    <legend class="text-sm font-medium text-neutral-700">Who can see this project?</legend>
    <label class="flex items-start gap-2 text-sm">
        <input type="radio" name="visibility" value="private" x-model="vis" class="mt-0.5 text-brand-600">
        <span><span class="font-medium">Only me</span> <span class="block text-xs text-neutral-500">Private - plus any editors you add.</span></span>
    </label>
    <label class="flex items-start gap-2 text-sm">
        <input type="radio" name="visibility" value="limited" x-model="vis" class="mt-0.5 text-brand-600">
        <span><span class="font-medium">Selected people</span> <span class="block text-xs text-neutral-500">Your superiors and/or your team.</span></span>
    </label>
    <div x-show="vis === 'limited'" x-cloak class="ml-6 space-y-1 rounded-md border border-neutral-200 bg-neutral-50 p-3">
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="share_superiors" value="0">
            <input type="checkbox" name="share_superiors" value="1" @checked($sup) class="rounded text-brand-600">
            My superiors <span class="text-xs text-neutral-500">(supervisor and everyone above them)</span>
        </label>
        @if ($hasTeam)
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="share_team" value="0">
                <input type="checkbox" name="share_team" value="1" @checked($team) class="rounded text-brand-600">
                My team <span class="text-xs text-neutral-500">(my direct reports)</span>
            </label>
        @else
            <p class="text-xs text-neutral-500">"My team" is available only when you have direct reports.</p>
        @endif
    </div>
    <label class="flex items-start gap-2 text-sm">
        <input type="radio" name="visibility" value="everyone" x-model="vis" class="mt-0.5 text-brand-600">
        <span><span class="font-medium">Everyone</span> <span class="block text-xs text-neutral-500">All signed-in employees (not guests).</span></span>
    </label>
</fieldset>
