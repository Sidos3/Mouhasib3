@props(['company'])
@php($a = \App\Support\Activites::LISTE[$company->activity] ?? \App\Support\Activites::LISTE['autre'])
<div class="fiche-tete">
    <span class="rond c-{{ $a[3] }}"><x-icone :nom="$a[2]" /></span>
    <div><strong>{{ $company->company_name }}</strong><small>{{ __($a[0]) }}</small></div>
</div>
