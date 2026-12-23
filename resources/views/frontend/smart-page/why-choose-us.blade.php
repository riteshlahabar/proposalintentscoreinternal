<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="@assetv('images/Groomer-Favicon.png')" type="image/png">
<title>Why Choose Us | {{ $company }}</title>
<link rel="stylesheet" href="@assetv('smart-templates/proposal/proposal.css')">
</head>
<body>
<header class="topbar"><div class="wrap nav"><span class="brand"><img src="@assetv('smart-templates/proposal/logo.webp')" alt="{{ $company }}"></span></div></header>
<main class="section"><div class="wrap">
<div class="section-head">
<div class="kicker">Why Choose Us</div>
<h2>{{ $page['heading'] }}</h2>
<p class="sub">{!! nl2br(e($page['intro'])) !!}</p>
</div>
@if($page['points'])
<div class="benefit-grid">
@foreach($page['points'] as $point)
<div class="benefit"><div class="num">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</div><h3>{{ $point['title'] }}</h3><p>{!! nl2br(e($point['text'])) !!}</p></div>
@endforeach
</div>
@endif
</div></main>
</body>
</html>
