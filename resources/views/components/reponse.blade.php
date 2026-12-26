@props(['action'])
<form class="actions" method="POST" action="{{ $action }}">
    @csrf
    <button class="btn" name="reponse" value="accepter">{{ __("Accepter") }}</button>
    <button class="btn danger" name="reponse" value="refuser">{{ __("Refuser") }}</button>
</form>
