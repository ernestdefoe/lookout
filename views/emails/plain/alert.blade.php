@php
    $key = \ErnestDefoe\Lookout\Notification\AlertBlueprint::eventKey($blueprint->event);
    $name = $blueprint->monitor->name;
    $where = $blueprint->monitor->type === 'tcp' ? $blueprint->monitor->tcp_host.':'.$blueprint->monitor->tcp_port : $blueprint->monitor->url;
    $detail = (string) ($blueprint->payload['detail'] ?? '');
@endphp
<x-mail::plain.notification :title="$translator->trans('ernestdefoe-lookout.email.subject.'.$key, ['name' => $name])">
<x-slot:body>
{{ $translator->trans('ernestdefoe-lookout.email.lead.'.$key, ['name' => $name, 'where' => $where]) }}
@if ($detail !== '')

{{ $translator->trans('ernestdefoe-lookout.email.what_we_saw') }} {{ $detail }}
@endif

{{ $translator->trans('ernestdefoe-lookout.email.when', ['time' => gmdate('Y-m-d H:i', (int) $blueprint->at).' UTC']) }}

{{ $translator->trans('ernestdefoe-lookout.email.open') }}: {{ $url->to('forum')->base() }}/lookout/m/{{ $blueprint->monitor->id }}

{{ $translator->trans('ernestdefoe-lookout.email.alerts_only') }}
</x-slot:body>
</x-mail::plain.notification>
