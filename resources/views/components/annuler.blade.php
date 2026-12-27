@props(['operation'])
<form method="POST" action="{{ route('operations.annuler', $operation->id) }}" onsubmit="return confirm(@js(__('Annuler cette opération ? Le stock et la comptabilité seront corrigés.')))">
    @csrf
    <button class="btn danger petit">{{ __("Annuler l'opération") }}</button>
</form>
