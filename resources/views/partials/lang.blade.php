<div class="dropdown">
    <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-translate"></i> {{ strtoupper(app()->getLocale()) }}</button>
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
            <li><a class="dropdown-item @if(app()->getLocale() === $code) active @endif" href="{{ route('locale', $code) }}">{{ $label }}</a></li>
        @endforeach
    </ul>
</div>
