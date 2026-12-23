{{-- Footer link set in Settings; hidden until a URL is saved. --}}
@if($settings['why_choose_us_url'] ?? false)
<a href="{{ $settings['why_choose_us_url'] }}" class="text-foot" target="_blank" rel="noopener">@if($icon ?? true)<i class="uil uil-angle-right-b me-1"></i> @endif Why Choose Us</a>
@endif
