@extends('layouts.app')

@section('title', $event->nama_event . ' - Masjid Nurul Huda')

@section('content')
@php
    $sessionUser = session('user');
    $isAdmin = strtolower(trim((string) ($sessionUser['role'] ?? ''))) === 'admin';
@endphp

<div class="container py-5" style="max-width: 900px;">

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('event.index') }}">Acara</a></li>
            <li class="breadcrumb-item active">
                {{ \Illuminate\Support\Str::limit($event->nama_event, 40) }}
            </li>
        </ol>
    </nav>

    <h1 class="fw-bold mb-3">{{ $event->nama_event }}</h1>

    <div class="d-flex flex-wrap gap-3 text-muted small mb-4">
        @if($event->tanggal_event)
        <span><i class="bi bi-calendar3 me-1"></i>
            {{ $event->tanggal_event->format('d F Y, H:i') }} WIB
        </span>
        @endif
        @if($event->lokasi_event)
        <span><i class="bi bi-geo-alt me-1"></i>{{ $event->lokasi_event }}</span>
        @endif
    </div>

    @if($event->gambar_event)
    <img src="{{ $event->gambar_url }}" alt="{{ $event->nama_event }}"
         class="img-fluid rounded-3 mb-4 w-100"
         style="max-height: 450px; object-fit: cover;"
         onerror="this.onerror=null;this.src='{{ $noImageUrl }}'">
    @endif

    @if($event->deskripsi_event)
    <div class="mb-4" style="line-height: 1.9; font-size: 1.05rem; color: #374151;">
        {!! nl2br(e($event->deskripsi_event)) !!}
    </div>
    @endif

    @if(count($event->dokumentasi_list) > 0)
    <div class="mb-4">
        <h5 class="fw-bold mb-3">Dokumentasi</h5>
        <div class="row g-3">
            @foreach($event->dokumentasi_list as $dok)
            <div class="col-md-4 col-6">
                <a href="{{ $dok }}" target="_blank">
                    <img src="{{ $dok }}" alt="Dokumentasi"
                         class="img-fluid rounded-2 w-100"
                         style="height: 180px; object-fit: cover;"
                         onerror="this.style.display='none'">
                </a>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    @if(!empty($event->video_urls))
    <div class="mb-4">
        <h5 class="fw-bold mb-3">Video</h5>
        @foreach($event->video_urls as $url)
        @if($url)
        <div class="mb-2">
            <a href="{{ $url }}" target="_blank" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-play-circle me-2"></i>{{ $url }}
            </a>
        </div>
        @endif
        @endforeach
    </div>
    @endif

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center">
        <a href="{{ route('event.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Kembali ke Acara
        </a>
        @if($isAdmin)
        <div class="d-flex gap-2">
            <a href="{{ route('admin.acara.edit', $event->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil me-2"></i>Edit
            </a>
            <form action="{{ route('admin.acara.destroy', $event->id) }}" method="POST"
                  onsubmit="return confirm('Hapus acara ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-trash me-2"></i>Hapus
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
