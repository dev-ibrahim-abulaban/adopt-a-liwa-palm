<?php

// Only the rules the public forms use. Anything missing falls back to English.
return [
    'required' => 'حقل :attribute مطلوب.',
    'required_without' => 'اكتب :attribute إذا لم تكتب :values.',
    'email' => 'اكتب بريدًا إلكترونيًا صحيحًا.',
    'max' => [
        'string' => 'يجب ألا يزيد :attribute عن :max حرفًا.',
        'numeric' => 'يجب ألا يزيد :attribute عن :max.',
    ],
    'min' => [
        'numeric' => 'يجب ألا يقل :attribute عن :min.',
    ],
    'integer' => 'يجب أن يكون :attribute رقمًا صحيحًا.',
    'in' => 'اختيار :attribute غير صحيح.',
    'enum' => 'اختيار :attribute غير صحيح.',
    'exists' => 'اختيار :attribute غير صحيح.',
    'attributes' => [
        'plan_id' => 'الخطة',
        'visitor_name' => 'الاسم',
        'visitor_email' => 'البريد الإلكتروني',
        'visitor_phone' => 'الهاتف',
        'gift_for' => 'اسم المُهدى إليه',
        'payment_method' => 'طريقة الدفع',
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'phone' => 'الهاتف',
        'guests' => 'عدد الأشخاص',
        'number' => 'الرقم',
        'variety_en' => 'الصنف (بالإنجليزية)',
        'variety_ar' => 'الصنف (بالعربية)',
        'story_en' => 'القصة (بالإنجليزية)',
        'story_ar' => 'القصة (بالعربية)',
        'age_years' => 'العمر',
        'keeper_name' => 'راعي النخلة',
        'slug' => 'اسم الرابط',
        'photo' => 'الصورة',
        'amount_aed' => 'المبلغ',
        'body' => 'الرسالة',
        'status' => 'الحالة',
    ],
];
