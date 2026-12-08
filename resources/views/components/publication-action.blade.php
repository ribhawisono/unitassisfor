@props(['kind', 'record'])
@if ($record->isEffectivelyPublished() || $record->status === 'archived')
    <form method="POST" class="inline-block" action="{{ route('admin.publication.change', [$kind, $record->id, $record->status === 'archived' ? 'republish' : 'archive']) }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="admin-secondary whitespace-nowrap">{{ $record->status === 'archived' ? 'Publish Lagi' : 'Arsipkan' }}</button>
    </form>
@endif
