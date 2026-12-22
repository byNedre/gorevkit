<ul class="nav nav-pills mb-3 small">
    @foreach ($tabs as $k => $l)
        <li class="nav-item"><a class="nav-link {{ $current === $k ? 'active bg-brand' : '' }}" href="?status={{ $k }}">{{ $l }}</a></li>
    @endforeach
</ul>
