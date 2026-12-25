@extends('layouts.app')

@section('title', 'Khám Phá & Đặt Vé Sự Kiện')

@push('styles')
<style>
    #latestEvents { background: linear-gradient(110deg, #101530, #473880); }
    #latestEvents .event-cover { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    #latestEvents .event-copy {
        position: relative; min-height: clamp(320px, 34vw, 430px); padding: 3rem 9% 4rem;
        background: linear-gradient(90deg, #090d22fa, #090d22cf 38%, transparent 95%);
    }
    #latestEvents h2 { max-width: 19em; font-size: clamp(1.6rem, 3vw, 2.8rem); text-wrap: balance; }
    #latestEvents .carousel-control-prev, #latestEvents .carousel-control-next { width: 8%; }
    #latestEvents .carousel-indicators { bottom: 0.65rem; margin-bottom: 0; }
    #latestEvents .toggle-play { position: absolute; bottom: 0.75rem; right: 9%; z-index: 3; }
    @media (max-width: 767px) {
        #latestEvents .event-copy { padding: 7rem 11% 4rem; background: linear-gradient(transparent, #090d22dc 42%, #090d22); }
        #latestEvents .carousel-indicators { justify-content: start; margin-left: 11%; }
        #latestEvents .carousel-indicators button { width: 16px; }
    }
</style>
@endpush

@section('content')
@if ($bannerEvents->isNotEmpty())
    <section id="latestEvents" class="carousel slide rounded-4 overflow-hidden text-white mb-4 shadow-sm" aria-label="Sự kiện mới nhất">
        <div class="carousel-inner">
            @foreach ($bannerEvents as $banner)
                <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                    @if ($banner->banner_path)
                        <img class="event-cover" src="{{ asset('storage/' . $banner->banner_path) }}" alt="" onerror="this.hidden=true">
                    @endif
                    <div class="event-copy d-flex flex-column align-items-start justify-content-center">
                        <span class="small fw-semibold text-uppercase mb-2">Sự kiện mới</span>
                        <h2 class="fw-bold text-break">{{ $banner->title }}</h2>
                        <p class="mb-4">{{ $banner->start_time->format('H:i · d/m/Y') }} · {{ $banner->venue->city }}</p>
                        <a class="btn btn-light rounded-pill fw-semibold px-4" href="{{ route('events.show', $banner->slug) }}">Xem sự kiện</a>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($bannerEvents->count() > 1)
            <div class="carousel-indicators">
                @foreach ($bannerEvents as $banner)
                    <button type="button" data-bs-target="#latestEvents" data-bs-slide-to="{{ $loop->index }}"
                        class="{{ $loop->first ? 'active' : '' }}" aria-label="{{ $banner->title }}"></button>
                @endforeach
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#latestEvents" data-bs-slide="prev" aria-label="Sự kiện trước">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#latestEvents" data-bs-slide="next" aria-label="Sự kiện tiếp theo">
                <span class="carousel-control-next-icon"></span>
            </button>
            <button type="button" class="toggle-play btn btn-sm btn-dark rounded-pill px-3">Tạm dừng</button>
        @endif
    </section>
    @if ($bannerEvents->count() > 1)
        @push('scripts')
        <script>
            (() => {
                const banner = document.getElementById('latestEvents');
                const toggle = banner.querySelector('.toggle-play');
                const carousel = new bootstrap.Carousel(banner, { interval: 5000, pause: false });
                let playing = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                function updatePlayback() {
                    if (playing) carousel.cycle();
                    else carousel.pause();
                    toggle.textContent = playing ? 'Tạm dừng' : 'Phát tiếp';
                }
                toggle.addEventListener('click', () => {
                    playing = !playing;
                    updatePlayback();
                });
                updatePlayback();
            })();
        </script>
        @endpush
    @endif
@endif

<!-- Search & Filter Card -->
<div class="card card-custom border-0 shadow-sm mb-4" id="events-list">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('home') }}">
            <div class="row g-2 align-items-center">
                <!-- Search by keyword -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Từ khóa tìm kiếm</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0" name="q" value="{{ request('q') }}" placeholder="Tên sự kiện...">
                    </div>
                </div>

                <!-- Filter by Category -->
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Danh mục</label>
                    <select class="form-select" name="category">
                        <option value="">Tất cả danh mục</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter by City -->
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Thành phố</label>
                    <select class="form-select" name="city">
                        <option value="">Tất cả thành phố</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}" {{ request('city') == $city ? 'selected' : '' }}>
                                {{ $city }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter by Date From -->
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Từ ngày</label>
                    <input type="date" class="form-control" name="from" value="{{ request('from') }}">
                </div>

                <!-- Filter by Date To -->
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Đến ngày</label>
                    <input type="date" class="form-control" name="to" value="{{ request('to') }}">
                </div>

                <!-- Submit & Reset Buttons -->
                <div class="col-lg-1 col-md-12 d-flex flex-column justify-content-end">
                    <label class="form-label small fw-semibold text-muted mb-1 d-none d-lg-block">&nbsp;</label>
                    <button type="submit" class="btn btn-primary-custom w-100" title="Tìm kiếm">
                        <i class="bi bi-filter"></i> Lọc
                    </button>
                </div>
            </div>

            <!-- Sorting Bar -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top flex-wrap gap-2">
                <div class="small text-muted">
                    Hiển thị <strong>{{ $events->total() }}</strong> sự kiện phù hợp
                    @if (request()->hasAny(['q', 'category', 'city', 'from', 'to', 'sort']))
                        <a href="{{ route('home') }}" class="ms-2 text-danger text-decoration-none">
                            <i class="bi bi-x-circle me-1"></i> Xóa bộ lọc
                        </a>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label class="small text-muted fw-semibold text-nowrap mb-0">Sắp xếp theo:</label>
                    <select class="form-select form-select-sm" name="sort" onchange="this.form.submit()" style="width: auto;">
                        <option value="date_asc" {{ request('sort') == 'date_asc' ? 'selected' : '' }}>Thời gian: Sớm nhất</option>
                        <option value="date_desc" {{ request('sort') == 'date_desc' ? 'selected' : '' }}>Thời gian: Muộn nhất</option>
                        <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Giá vé: Thấp đến cao</option>
                        <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Giá vé: Cao đến thấp</option>
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Event Listing Grid -->
@if ($events->count() > 0)
    <div class="row g-4 mb-4">
        @foreach ($events as $event)
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 d-flex flex-column border-0">
                    <!-- Event Banner Image or Gradient Visual -->
                    <div class="position-relative overflow-hidden" style="height: 180px; background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%);">
                        @if ($event->banner_path)
                            <img src="{{ asset('storage/' . $event->banner_path) }}" class="w-100 h-100 object-fit-cover" alt="{{ $event->title }}">
                        @else
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-white text-opacity-75">
                                <i class="bi bi-calendar-event fs-1"></i>
                            </div>
                        @endif
                        <span class="position-absolute top-0 end-0 m-3 badge bg-dark bg-opacity-75 backdrop-blur px-2 py-1 rounded-3">
                            {{ $event->category->name }}
                        </span>
                        @if (($event->ticket_types_count ?? 0) > 0 && ($event->available_ticket_types_count ?? 1) === 0)
                            <span class="position-absolute top-0 start-0 m-3 badge bg-danger px-2 py-1 rounded-3 shadow-sm">
                                Hết vé / Đóng bán
                            </span>
                        @elseif ($event->start_time <= now() && $event->end_time > now())
                            <span class="position-absolute top-0 start-0 m-3 badge bg-success px-2 py-1 rounded-3 shadow-sm">
                                Đang diễn ra
                            </span>
                        @endif
                    </div>

                    <div class="card-body p-3 p-md-4 d-flex flex-column flex-grow-1">
                        <h5 class="fw-bold mb-2">
                            <a href="{{ route('events.show', $event->slug) }}" class="text-dark text-decoration-none hover-primary text-truncate-2">
                                {{ $event->title }}
                            </a>
                        </h5>

                        <div class="small text-muted mb-2">
                            <i class="bi bi-clock me-1 text-primary"></i>
                            {{ $event->start_time->format('H:i - d/m/Y') }}
                        </div>

                        <div class="small text-muted mb-3 text-truncate">
                            <i class="bi bi-geo-alt me-1 text-danger"></i>
                            {{ $event->venue->name }} ({{ $event->venue->city }})
                        </div>

                        <p class="small text-secondary mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            {{ $event->description }}
                        </p>

                        @php
                            $displayPrice = $event->active_min_price ?? $event->min_price;
                            $isSoldOutOrClosed = ($event->ticket_types_count ?? 0) > 0 && ($event->available_ticket_types_count ?? 1) === 0;
                        @endphp
                        <div class="pt-3 border-top d-flex align-items-center justify-content-between mt-auto">
                            <div>
                                <small class="text-muted d-block" style="font-size: 0.75rem;">Giá từ</small>
                                <span class="fs-5 fw-bold text-primary">
                                    @if ($displayPrice === null)
                                        Liên hệ
                                    @elseif ((int) $displayPrice === 0)
                                        Miễn phí
                                    @else
                                        {{ number_format($displayPrice, 0, ',', '.') }} đ
                                    @endif
                                </span>
                            </div>
                            <a href="{{ route('events.show', $event->slug) }}" class="btn {{ $isSoldOutOrClosed ? 'btn-outline-secondary' : 'btn-outline-primary' }} btn-sm rounded-pill px-3 fw-semibold">
                                {{ $isSoldOutOrClosed ? 'Xem chi tiết' : 'Đặt vé' }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center mt-4">
        {{ $events->links() }}
    </div>
@else
    <div class="card card-custom border-0 shadow-sm p-5 text-center my-4">
        <div class="text-muted mb-3">
            <i class="bi bi-search" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold mb-2">Không tìm thấy sự kiện nào</h4>
        <p class="text-secondary mb-3">Rất tiếc, hiện tại không có sự kiện nào khớp với tiêu chí tìm kiếm của bạn.</p>
        <div>
            <a href="{{ route('home') }}" class="btn btn-primary-custom px-4">
                <i class="bi bi-arrow-clockwise me-1"></i> Đặt lại bộ lọc
            </a>
        </div>
    </div>
@endif
@endsection
