<div class="space-y-3">
    <p class="text-sm text-gray-600">
        Review previous saves, publishing changes, and restored versions below. The newest version is listed first.
    </p>

    @forelse ($revisions as $revision)
        <details class="rounded-xl border border-gray-200 bg-white p-4">
            <summary class="cursor-pointer font-medium text-gray-900">
                <span>{{ ucfirst($revision->reason) }}</span>
                <span class="ml-2 text-sm font-normal text-gray-500">
                    {{ $revision->created_at?->format('M j, Y g:i A') ?? 'Unknown date' }}
                    · {{ $revision->createdBy?->name ?? 'System' }}
                </span>
            </summary>
            <pre class="mt-3 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-sm text-gray-700">{{ $summary($revision) }}</pre>
        </details>
    @empty
        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">No saved revisions are available yet.</p>
    @endforelse
</div>
