<nav class="bottom-nav" aria-label="Navigasi cepat">
    <a class="{{ request()->routeIs('investor-portal.dashboard') ? 'active' : '' }}" href="{{ route('investor-portal.dashboard') }}"><i class="fas fa-chart-pie"></i>Ringkasan</a>
    <a class="{{ request()->routeIs('investor-portal.history') ? 'active' : '' }}" href="{{ route('investor-portal.history') }}"><i class="fas fa-history"></i>Histori</a>
    <a class="{{ request()->routeIs('investor-portal.installments') ? 'active' : '' }}" href="{{ route('investor-portal.installments') }}"><i class="fas fa-calendar-alt"></i>Termin</a>
    <a class="{{ request()->routeIs('investor-portal.detail') ? 'active' : '' }}" href="{{ route('investor-portal.detail') }}"><i class="fas fa-list-alt"></i>Detail</a>
</nav>