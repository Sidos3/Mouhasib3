@props(['centimes', 'zero' => false])
<bdi dir="ltr">{{ $centimes || $zero ? number_format($centimes / 100, 2, ',', ' ') : '' }}</bdi>
