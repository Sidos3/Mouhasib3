<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Mouhasib</title></head>
<body style="font-family: Arial, sans-serif; color: #1f2d2d">
    <div dir="rtl" lang="ar">
        <p>مرحبًا {{ $fullname }}،</p>
        <p>تمت إضافتك كمحاسب لشركة {{ $companyName }}. اختر كلمة المرور عبر الرابط التالي، ثم سجّل الدخول باسم المستخدم: <strong>{{ $fullname }}</strong>. إذا انتهت صلاحية الرابط، فاستخدم «نسيت كلمة المرور» في صفحة الدخول.</p>
        <p><a href="{{ $confirmationUrl }}">اختيار كلمة المرور</a></p>
    </div>
    <hr>
    <div dir="ltr" lang="fr">
        <p>Bonjour {{ $fullname }},</p>
        <p>Vous êtes désormais le comptable de {{ $companyName }}. Choisissez votre mot de passe avec le lien ci-dessous, puis connectez-vous avec le nom d'utilisateur <strong>{{ $fullname }}</strong>. Si le lien a expiré, utilisez « Mot de passe oublié » sur la page de connexion.</p>
        <p><a href="{{ $confirmationUrl }}">Choisir mon mot de passe</a></p>
    </div>
</body>
</html>
