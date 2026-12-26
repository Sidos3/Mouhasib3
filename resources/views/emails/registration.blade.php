<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Mouhasib</title></head>
<body style="font-family: Arial, sans-serif; color: #1f2d2d">
    <div dir="rtl" lang="ar">
        <p>مرحبًا {{ $details['username'] }}،</p>
        <p>تم تسجيلك في تطبيق المحاسب. أكّد بريدك الإلكتروني عبر الرابط التالي. إذا لم تطلب ذلك، فتجاهل هذه الرسالة.</p>
        <p><a href="{{ $details['confirmation_url'] }}">تأكيد البريد الإلكتروني</a></p>
    </div>
    <hr>
    <div dir="ltr" lang="fr">
        <p>Bonjour {{ $details['username'] }},</p>
        <p>Votre inscription à Mouhasib est enregistrée. Confirmez votre adresse avec le lien ci-dessous. Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.</p>
        <p><a href="{{ $details['confirmation_url'] }}">Confirmer mon adresse</a></p>
    </div>
</body>
</html>
