@extends('owner.layout')
@section('title','Global settings')@section('page_title','Settings')@section('content')
<section class="owner-heading"><div><p class="owner-eyebrow">Platform configuration</p><h1>Global settings</h1><p class="owner-muted">Configuration status only. Secret values are never displayed here.</p></div></section>
<section class="owner-card owner-card-body"><dl style="display:grid;grid-template-columns:1fr 1fr;margin:0">@foreach($settings as $label => $value)<div style="padding:16px 0;border-bottom:1px solid var(--owner-line)"><dt class="owner-muted">{{ $label }}</dt><dd style="margin:4px 0 0;font-weight:750">{{ is_bool($value) ? ($value ? 'Configured' : 'Not configured') : $value }}</dd></div>@endforeach</dl></section>
@endsection
