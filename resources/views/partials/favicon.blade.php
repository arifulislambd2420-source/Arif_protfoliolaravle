@if(setting('favicon'))
<link rel="icon" href="{{ setting('favicon') }}"><link rel="apple-touch-icon" href="{{ setting('favicon') }}">
@else
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png"><link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
@endif
