<?php

declare(strict_types=1);

// Arabic messages for the rules the panel's forms use; any other rule falls back to English.
return [
    'between' => [
        'numeric' => 'يجب أن تكون قيمة :attribute بين :min و :max.',
    ],
    'date' => 'قيمة :attribute ليست تاريخاً صحيحاً.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صحيحاً.',
    'in' => 'القيمة المختارة في :attribute غير صالحة.',
    'integer' => 'يجب أن يكون :attribute عدداً صحيحاً.',
    'max' => [
        'numeric' => 'يجب ألا تزيد قيمة :attribute عن :max.',
        'string' => 'يجب ألا يزيد طول :attribute عن :max حرفاً.',
    ],
    'min' => [
        'numeric' => 'يجب ألا تقل قيمة :attribute عن :min.',
        'string' => 'يجب ألا يقل طول :attribute عن :min حرفاً.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_with' => 'حقل :attribute مطلوب عند تعبئة :values.',
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',

    'attributes' => [
        'latitude' => 'خط العرض',
        'longitude' => 'خط الطول',
        'data.latitude' => 'خط العرض',
        'data.longitude' => 'خط الطول',
    ],
];
