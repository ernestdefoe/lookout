@php
    $key = \ErnestDefoe\Lookout\Notification\AlertBlueprint::eventKey($blueprint->event);
    $name = $blueprint->monitor->name;
    $where = $blueprint->monitor->type === 'tcp' ? $blueprint->monitor->tcp_host.':'.$blueprint->monitor->tcp_port : $blueprint->monitor->url;
    $detail = (string) ($blueprint->payload['detail'] ?? '');
    $link = $url->to('forum')->base().'/lookout/m/'.$blueprint->monitor->id;
@endphp
<x-mail::html.notification :title="$translator->trans('ernestdefoe-lookout.email.subject.'.$key, ['name' => $name])">
    <x-slot:body>
        <p>{{ $translator->trans('ernestdefoe-lookout.email.lead.'.$key, ['name' => $name, 'where' => $where]) }}</p>
        @if ($detail !== '')
            <p><strong>{{ $translator->trans('ernestdefoe-lookout.email.what_we_saw') }}</strong> {{ $detail }}</p>
        @endif
        <p>{{ $translator->trans('ernestdefoe-lookout.email.when', ['time' => gmdate('Y-m-d H:i', (int) $blueprint->at).' UTC']) }}</p>
        <p><a href="{{ $link }}">{{ $translator->trans('ernestdefoe-lookout.email.open') }}</a></p>
        <p style="color:#5c5f64;font-size:13px">{{ $translator->trans('ernestdefoe-lookout.email.alerts_only') }}</p>
    </x-slot:body>
</x-mail::html.notification>
