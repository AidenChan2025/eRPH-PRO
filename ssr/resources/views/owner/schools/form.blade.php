@extends('owner.layout')
@section('title', $mode === 'create' ? 'New school' : 'Edit school')
@section('page_title', $mode === 'create' ? 'New school' : 'Edit school')
@section('content')
<section class="owner-heading"><div><p class="owner-eyebrow">Tenant lifecycle</p><h1>{{ $mode === 'create' ? 'New school' : 'Edit school' }}</h1><p class="owner-muted">Capture the school record and its first operational administrator.</p></div></section>
@if($errors->any())<div class="owner-alert"><ul style="margin:0;padding-left:20px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ $mode === 'create' ? route('owner.schools.store') : route('owner.schools.update', $school) }}" style="display:grid;gap:20px;max-width:1080px">@csrf @if($mode === 'edit') @method('put') @endif
<section class="owner-card"><div class="owner-card-head"><div><h2>School identity</h2><span class="owner-muted">The official tenant details used throughout the platform.</span></div><span class="owner-badge">Section 01</span></div><div class="owner-card-body" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px">
<label>School name<input name="name" value="{{ old('name', $school->name) }}" required></label>
<label>Kod sekolah <span class="owner-muted">optional</span><input name="school_code" value="{{ old('school_code', $school->school_code) }}" maxlength="32" placeholder="WBA0001"></label>
<label>School type <span class="owner-muted">optional</span><select name="school_type"><option value="">Select type</option>@foreach(['SK','SJKC','SJKT','SMK','Prasekolah','Kolej Tingkatan 6'] as $type)<option value="{{ $type }}" @selected(old('school_type', $school->school_type) === $type)>{{ $type }}</option>@endforeach</select></label>
@php($location = config('malaysia_ppd'))
<label>Negeri <span class="owner-muted">optional</span><select name="state" id="state"><option value="">Select state</option>@foreach(array_keys($location) as $state)<option value="{{ $state }}" @selected(old('state', $school->state) === $state)>{{ $state }}</option>@endforeach</select></label>
<label id="district-field" hidden>Daerah <span class="owner-muted">optional</span><select id="district"><option value="">Select district</option></select></label>
<label id="ppd-field" hidden>PPD / PPW / JPN <span class="owner-muted">optional</span><select name="ppd" id="ppd"><option value="">Select education office</option></select></label>
<label>Subdomain<input name="subdomain" value="{{ old('subdomain', $school->subdomain) }}" pattern="[a-z0-9](?:[a-z0-9-]*[a-z0-9])?" required><span class="owner-muted">Address: <strong><span id="subdomain-preview">{{ old('subdomain', $school->subdomain) ?: 'school' }}</span>.{{ config('app.school_base_domain', 'erphpro.com') }}</strong></span></label>
<label>Google Workspace domain <span class="owner-muted">optional</span><input name="workspace_domain" value="{{ old('workspace_domain', $school->workspace_domain) }}" placeholder="school.edu.my"></label>
</div></section>
<section class="owner-card"><div class="owner-card-head"><div><h2>Person-in-charge / primary admin</h2><span class="owner-muted">The PIC will be provisioned as the school’s first admin automatically.</span></div><span class="owner-badge">Section 02</span></div><div class="owner-card-body" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px">
<label>PIC name <span class="owner-muted">optional</span><input name="pic_name" value="{{ old('pic_name', $school->pic_name) }}" placeholder="Principal or primary admin"></label>
<label>PIC role <span class="owner-muted">optional</span><select name="pic_role"><option value="">Select role</option>@foreach(['Pengetua','Guru Besar','PK Pentadbiran','Admin Sekolah'] as $role)<option value="{{ $role }}" @selected(old('pic_role', $school->pic_role) === $role)>{{ $role }}</option>@endforeach</select></label>
<label>Google email <span class="owner-muted">optional</span><input type="email" name="pic_email" value="{{ old('pic_email', $school->pic_email) }}" placeholder="pic@school.edu.my"><span class="owner-muted">This account receives active school-admin access on onboarding.</span></label>
<label>Phone number <span class="owner-muted">optional</span><input name="pic_phone" value="{{ old('pic_phone', $school->pic_phone) }}" placeholder="+60 12 345 6789"></label>
</div></section><div style="display:flex;gap:12px;align-items:center"><button class="owner-button" type="submit">{{ $mode === 'create' ? 'Create school' : 'Save changes' }}</button><a href="{{ route('owner.schools.index') }}">Cancel</a></div></form>
<style>@media(max-width:700px){form section .owner-card-body{grid-template-columns:1fr!important}}</style><script>
const malaysiaPpd=@json($location), savedState=@json(old('state',$school->state)), savedPpd=@json(old('ppd',$school->ppd));
const stateEl=document.getElementById('state'), districtEl=document.getElementById('district'), ppdEl=document.getElementById('ppd'), districtField=document.getElementById('district-field'), ppdField=document.getElementById('ppd-field');
function fillDistricts(state,selectedPpd=''){districtEl.innerHTML='<option value="">Select district</option>'; ppdEl.innerHTML='<option value="">Select education office</option>'; districtField.hidden= !state; ppdField.hidden=true; if(!state)return; Object.entries(malaysiaPpd[state]).forEach(([district,offices])=>{const o=new Option(district,district); districtEl.add(o)}); const match=Object.entries(malaysiaPpd[state]).find(([,offices])=>offices.includes(selectedPpd)); if(match){districtEl.value=match[0]; fillPpds(state,match[0],selectedPpd)}}
function fillPpds(state,district,selected=''){ppdEl.innerHTML='<option value="">Select education office</option>'; ppdField.hidden=!district; if(!district)return; malaysiaPpd[state][district].forEach(office=>ppdEl.add(new Option(office,office))); ppdEl.value=selected|| (ppdEl.options.length===2?ppdEl.options[1].value:'')}
stateEl.addEventListener('change',()=>fillDistricts(stateEl.value)); districtEl.addEventListener('change',()=>fillPpds(stateEl.value,districtEl.value)); document.querySelector('input[name="subdomain"]')?.addEventListener('input',function(){document.getElementById('subdomain-preview').textContent=this.value||'school'}); fillDistricts(savedState,savedPpd);
</script>
@endsection
