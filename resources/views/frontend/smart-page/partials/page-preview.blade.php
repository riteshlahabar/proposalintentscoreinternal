{{-- Uploaded HTML page and link: open in the browser, or show here inside the page. --}}
@php
    $previews = [];
    if ($page->html_path) {
        $previews[] = ['title' => 'Your page', 'url' => route('smart.html', $page->smart_link_id), 'embed' => true, 'sandbox' => 'allow-scripts allow-forms allow-modals allow-popups allow-popups-to-escape-sandbox'];
    }
    if ($page->link_url) {
        $previews[] = ['title' => parse_url($page->link_url, PHP_URL_HOST), 'url' => $page->link_url, 'embed' => $page->link_embeddable, 'sandbox' => 'allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox'];
    }
@endphp
@if($previews)
<style>
.page-preview{max-width:1120px;margin:0 auto;padding:48px 18px}
.page-preview h2{font-size:24px;margin:0 0 18px;text-align:center}
.page-preview-item{border:1px solid #dfe3ea;border-radius:10px;padding:16px;margin-bottom:16px;background:#fff}
.page-preview-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.page-preview-bar strong{flex:1 1 180px;overflow-wrap:anywhere;color:#1f2937}
.page-preview iframe{display:block;width:100%;height:75vh;margin-top:14px;border:1px solid #dfe3ea;border-radius:8px;background:#fff}
</style>
<section class="page-preview" id="sec-preview">
    <h2>Take a look</h2>
    @foreach($previews as $preview)
    <div class="page-preview-item">
        <div class="page-preview-bar">
            <strong>{{ $preview['title'] }}</strong>
            <a class="{{ $btnClass }}" href="{{ $preview['url'] }}" target="_blank" rel="noopener">Open in browser</a>
            @if($preview['embed'])<button type="button" class="{{ $btnClass }}" data-preview-toggle aria-expanded="false">View here</button>@endif
        </div>
        @if($preview['embed'])<iframe data-src="{{ $preview['url'] }}" title="{{ $preview['title'] }}" sandbox="{{ $preview['sandbox'] }}" hidden></iframe>@endif
    </div>
    @endforeach
</section>
<script>
document.querySelectorAll('[data-preview-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
        var frame = button.closest('.page-preview-item').querySelector('iframe');
        if (!frame.src) { frame.src = frame.dataset.src; }
        frame.hidden = !frame.hidden;
        button.textContent = frame.hidden ? 'View here' : 'Close';
        button.setAttribute('aria-expanded', String(!frame.hidden));
    });
});
</script>
@endif
