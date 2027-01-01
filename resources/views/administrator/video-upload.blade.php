@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head title="Video tutorials" subtitle="Tutorial videos shown to library owners in their panel (Video Recording)."
    :crumbs="['Dashboard' => route('home'), 'Masters' => route('admin.masters'), 'Video tutorials' => route('videos.index')]">
    <x-slot:actions>@can('has-permission', 'add-videos')<x-admin.button icon="plus" data-ax-drawer="#drwVideo">Add video</x-admin.button>@endcan</x-slot:actions>
</x-admin.page-head>

@include('administrator.masters._tabs', ['mtab' => 'videos'])

<x-admin.card-list id="gridVideos" search="Search videos…" :total="$videos->count()"
    :sorts="['added:date:desc' => 'Newest first', 'name:text:asc' => 'Title A–Z']">
    <x-slot:filters>
        <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridVideos" data-col="kind" aria-label="Type">
            <option value="">All videos</option><option value="file">Uploaded file</option><option value="youtube">YouTube link</option>
        </select>
    </x-slot:filters>
    @foreach($videos as $video)
        @php
            preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', (string) $video->youtube_link, $yt);
            $ytId = $yt[1] ?? null;
        @endphp
        <article class="ax-card ax-icard ax-vcard" data-kind="{{ $video->video ? 'file' : 'youtube' }}" data-name="{{ $video->video_titel }}" data-added="{{ optional($video->created_at)->toIso8601String() }}">
            <div class="ax-vcard__media">
                @if($video->video)
                    <video controls preload="metadata" src="{{ asset('public/uploade/' . $video->video) }}"></video>
                @elseif($ytId)
                    <a href="{{ $video->youtube_link }}" target="_blank" rel="noopener" class="ax-vcard__yt" aria-label="Play {{ $video->video_titel }} on YouTube">
                        <img src="https://i.ytimg.com/vi/{{ $ytId }}/hqdefault.jpg" alt="" loading="lazy">
                        <span class="ax-vcard__play"></span>
                    </a>
                @else
                    <div class="ax-vcard__none"><x-admin.icon name="video" size="xl" /></div>
                @endif
            </div>
            <div class="ax-icard__body">
                <p class="ax-name ax-icard__title ax-clamp" title="{{ $video->video_titel }}">{{ $video->video_titel ?: 'Untitled video' }}</p>
            </div>
            <div class="ax-icard__foot" data-nosearch>
                <span class="ax-small">@if($video->youtube_link)<a href="{{ $video->youtube_link }}" target="_blank" rel="noopener">YouTube</a>@endif{{ $video->youtube_link && $video->video ? ' + ' : '' }}{{ $video->video ? 'File' : '' }} · {{ optional($video->created_at)->format('d M Y') ?: '—' }}</span>
                <div class="ax-actions">
                    @can('has-permission', 'delete-videos')<form method="POST" action="{{ route('videos.destroy', $video->id) }}"
                          data-ax-confirm-title="Delete this video?" data-ax-confirm="“{{ $video->video_titel ?: 'Untitled video' }}” is deleted for good{{ $video->video ? ', with its file' : '' }}. Library owners will no longer see it." data-ax-confirm-text="Yes, delete">
                        @csrf @method('DELETE')
                        <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $video->video_titel ?: 'video' }}" />
                    </form>@endcan
                </div>
            </div>
        </article>
    @endforeach
    <x-slot:empty>
        <x-admin.empty icon="video" title="No videos yet" text="Add the first help video.">@can('has-permission', 'add-videos')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwVideo">Add video</x-admin.button>@endcan</x-admin.empty>
    </x-slot:empty>
</x-admin.card-list>

<aside class="ax-drawer" id="drwVideo" role="dialog" aria-labelledby="drwVideoT" @if($errors->any()) data-ax-reopen @endif>
    <form action="{{ route('videos.store') }}" method="POST" enctype="multipart/form-data" class="ax-stack" style="height:100%;gap:0" id="videoForm" data-ax-static>
        @csrf
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="video" /></span>
            <h2 id="drwVideoT">Add video</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <p class="ax-small" style="margin:0">Upload a file or paste a YouTube link.</p>
            <x-admin.field label="Title" name="video_titel" required>
                <input type="text" id="video_titel" name="video_titel" maxlength="255" class="ax-input @error('video_titel') is-invalid @enderror" value="{{ old('video_titel') }}" placeholder="e.g. How to add a learner">
            </x-admin.field>
            <x-admin.field label="YouTube link" name="youtube_link" help="Optional if you upload a file.">
                <label class="ax-input-wrap" style="margin:0">
                    <x-admin.icon name="link" size="sm" />
                    <input type="url" id="youtube_link" name="youtube_link" class="ax-input @error('youtube_link') is-invalid @enderror" value="{{ old('youtube_link') }}" placeholder="https://youtu.be/…">
                </label>
            </x-admin.field>
            <x-admin.field label="Video file" name="video" for="video" help="MP4, MOV, AVI or WMV · up to 50 MB.">
                <label class="ax-file" for="video">
                    <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="cloud-upload" /></span>
                    <span class="ax-file__text" data-empty="Choose a video file">Choose a video file</span>
                    <span class="ax-btn ax-btn--secondary ax-btn--sm">Browse</span>
                    <input type="file" id="video" name="video" accept="video/mp4,video/quicktime,video/x-msvideo,video/x-ms-wmv">
                </label>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="upload" id="videoSubmit">Save video</x-admin.button>
        </div>
    </form>
</aside>

@push('scripts')
<script>
    // journey: show progress on submit (uploads can take a while) and stop double submits
    document.getElementById('videoForm').addEventListener('submit', function () {
        var b = document.getElementById('videoSubmit');
        b.classList.add('is-loading'); b.setAttribute('disabled', 'disabled');
    });
</script>
@endpush
@endsection
