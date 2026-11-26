@extends('admin.layouts.app')
@section('page-title', 'Entries')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <h2>Entries</h2>
        <a href="{{ route('admin.entries.create') }}" class="btn">+ New Entry</a>
    </div>

    <form method="GET" action="{{ route('admin.entries.index') }}" style="display:flex; gap:0.5rem; margin-bottom:1rem; flex-wrap:wrap;">
        <input type="text" name="search" placeholder="Search entries…" value="{{ $filters['search'] ?? '' }}" style="flex:1; min-width:200px; padding:0.5em; border:1px solid #d1d5db; border-radius:4px;">
        <select name="collection_id" style="padding:0.5em; border:1px solid #d1d5db; border-radius:4px;">
            <option value="">All collections</option>
            @foreach($collections as $c)
                <option value="{{ $c->id }}" @selected(($filters['collection_id'] ?? '') === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="status" style="padding:0.5em; border:1px solid #d1d5db; border-radius:4px;">
            <option value="">All statuses</option>
            @foreach(['draft','published','scheduled'] as $s)
                <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn">Filter</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Collection</th>
                <th>Status</th>
                <th>Published</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $entry)
                @php
                    $statusClass = match($entry->status) {
                        'published' => 'success',
                        'scheduled' => 'info',
                        default => 'warning',
                    };
                @endphp
                <tr>
                    <td><a href="{{ route('admin.entries.show', $entry->id) }}"><strong>{{ $entry->title }}</strong></a><br><small>/{{ $entry->slug }}</small></td>
                    <td>{{ $entry->collection?->name ?? '—' }}</td>
                    <td><span class="badge badge-{{ $statusClass }}">{{ $entry->status }}</span></td>
                    <td>{{ $entry->published_at?->format('Y-m-d') ?? '—' }}</td>
                    <td>
                        <a href="{{ route('admin.entries.edit', $entry->id) }}" class="btn btn-sm">Edit</a>
                        @if($entry->status !== 'published')
                        <form method="POST" action="{{ route('admin.entries.publish', $entry->id) }}" style="display:inline">
                            @csrf
                            <button class="btn btn-success btn-sm">Publish</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.entries.duplicate', $entry->id) }}" style="display:inline">
                            @csrf
                            <button class="btn btn-sm" style="background:#64748b">Duplicate</button>
                        </form>
                        <form method="POST" action="{{ route('admin.entries.destroy', $entry->id) }}" style="display:inline" onsubmit="return confirm('Delete this entry?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No entries found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:1rem">{{ $entries->links() }}</div>
</div>
@endsection
