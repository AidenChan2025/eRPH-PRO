@extends('layouts.workspace')

@section('title', trim($__env->yieldContent('title', 'School administration')).' · '.$school->name)

@push('styles')
<style>
    .sa-content{width:100%;max-width:100%;min-width:0}
    .sa-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
    .sa-heading h1{margin:4px 0 6px;font-size:clamp(22px,2.8vw,32px);letter-spacing:-.035em}
    .sa-eyebrow{margin:0;color:var(--brand);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .sa-muted{color:var(--muted);margin:0;font-size:13.5px}
    .sa-card,.card{border:1px solid var(--line);border-radius:14px;background:#fff;box-shadow:0 6px 20px rgba(15,23,42,.035);padding:20px;margin-bottom:18px;min-width:0;overflow:hidden}
    .sa-card h2,.card h2{margin:0 0 14px;font-size:17px}
    .sa-card form,.fields{display:grid;gap:12px}
    .fields{grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
    .ws-main label{display:grid;gap:5px;font-size:12.5px;font-weight:700;color:#334155}
    .ws-main input:not([type=checkbox]):not([type=radio]),.ws-main select,.ws-main textarea{width:100%;min-height:38px;padding:8px 11px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:var(--ink);font:13.5px/1.4 inherit}
    .ws-main textarea{min-height:90px;resize:vertical}
    .ws-main button:not(.ws-toggle):not(.ws-logout):not(.sa-tab):not(.ws-btn),.ws-main .button{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 14px;border:1px solid transparent;border-radius:8px;background:var(--brand) !important;color:#fff !important;text-decoration:none;font:700 13px/1 inherit;cursor:pointer}
    .ws-main button.sa-tab{background:transparent !important;color:var(--muted) !important;border:0;border-bottom:3px solid transparent;border-radius:0;padding:10px 14px}
    .ws-main button.sa-tab.is-active{color:var(--brand-dark) !important;border-bottom-color:var(--brand);font-weight:800}
    .sa-alert,.success,.notice{padding:11px 15px;border-radius:10px;background:var(--soft);border:1px solid #99f6e4;color:var(--brand-dark);margin-bottom:16px;font-size:13.5px;font-weight:600}
    .error{color:#b91c1c;margin-bottom:12px;font-weight:600}
    .table-wrap,.sa-table-wrap{width:100%;overflow-x:auto}
    .pill,.sa-badge{display:inline-flex;padding:3px 9px;border-radius:999px;background:var(--soft);color:var(--brand-dark);font-size:11.5px;font-weight:700}
</style>
@endpush
