<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masjid Nurul Huda')</title>

    <link rel="icon" type="image/png" href="{{ asset('img/logomasnur.png') }}?v=1">
    <link rel="apple-touch-icon" href="{{ asset('img/logomasnur.png') }}?v=1">

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
      /* Flatpickr custom style */
      .flatpickr-input { cursor: pointer !important; background: white !important; }
      .flatpickr-calendar { font-family: 'Poppins', sans-serif; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); }
      .flatpickr-day.selected, .flatpickr-day.selected:hover { background: #2563eb; border-color: #2563eb; }
      .flatpickr-day:hover { background: #dbeafe; }
      .flatpickr-months .flatpickr-month { background: #2563eb; color: white; border-radius: 12px 12px 0 0; }
      .flatpickr-current-month .flatpickr-monthDropdown-months { background: #2563eb; color: white; }
      .flatpickr-current-month input.cur-year { color: white; }
      .flatpickr-weekday { color: #2563eb; font-weight: 600; }
      .numInputWrapper span { border-color: rgba(255,255,255,0.3); }
      .numInputWrapper span:hover { background: rgba(255,255,255,0.2); }
      .flatpickr-prev-month svg, .flatpickr-next-month svg { fill: white; }
      .date-helper { font-size: 0.78rem; color: #6b7280; margin-top: 4px; }
      .date-helper i { color: #2563eb; }
    </style>

    <style>
        :root {
            --brand-color: #2563eb;
            --brand-hover: #1d4ed8;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --bg-light: #f8f9fa;
        }
        body {
            font-family: 'Poppins', sans-serif;
            padding-top: 76px;
            background-color: #fff;
            overflow-x: hidden;
        }
        .navbar-brand img { height: 40px; }
        .nav-link { font-weight: 500; color: var(--text-dark) !important; transition: color 0.2s; }
        .nav-link:hover, .nav-link.active { color: var(--brand-color) !important; }
        .btn-brand { background-color: var(--brand-color); color: #fff; border: none; border-radius: 8px; padding: 8px 20px; font-weight: 600; transition: all 0.2s; }
        .btn-brand:hover { background-color: var(--brand-hover); color: #fff; transform: translateY(-1px); }
        .notif-badge { position: absolute; top: -4px; right: -4px; background: #ef4444; color: #fff; border-radius: 50%; width: 18px; height: 18px; font-size: 0.65rem; display: flex; align-items: center; justify-content: center; }
        .alert-flash { position: fixed; top: 90px; right: 20px; z-index: 9999; min-width: 300px; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    </style>

    @stack('styles')
</head>
<body>

    @include('layouts.navbar')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show alert-flash shadow" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show alert-flash shadow" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show alert-flash shadow" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    @include('layouts.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>
    
    <script>
        AOS.init({ duration: 700, once: true, disable: 'mobile' });

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('input[type="date"]:not(.no-flatpickr)').forEach(function(el) {
                const minDate = el.getAttribute('min') || null;
                const maxDate = el.getAttribute('max') || null;
                flatpickr(el, {
                    locale: 'id',
                    dateFormat: 'Y-m-d',
                    allowInput: false,
                    minDate: minDate,
                    maxDate: maxDate,
                    disableMobile: false,
                });
            });
        });

        setTimeout(() => {
            document.querySelectorAll('.alert-flash').forEach(el => {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
                bsAlert.close();
            });
        }, 4000);
    </script>

    <script>
        window.addEventListener('pageshow', function (event) {
            // Jika halaman dimuat dari cache memori (saat dosen klik tombol Back)
            if (event.persisted) {
                // Paksa browser meminta data segar ke server Hostinger
                window.location.reload();
            }
        });
    </script>

    @stack('scripts')
</body>
</html>