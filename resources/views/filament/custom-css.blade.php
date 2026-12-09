{{-- Admin custom CSS (Design > Custom CSS). Checked by App\Services\Design\CustomCss; skipped with ?safe-css. --}}
@if ($css !== '')
    <style id="admin-custom-css">{!! $css !!}</style>
@endif
