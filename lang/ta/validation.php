<?php

// Library panel validation messages (ta). Rules missing here fall back to English.
return [
    'accepted' => ':attribute ஏற்கப்பட வேண்டும்.',
    'after' => ':attribute, :date க்குப் பிந்தைய தேதியாக இருக்க வேண்டும்.',
    'after_or_equal' => ':attribute, :date அல்லது அதற்குப் பிந்தைய தேதியாக இருக்க வேண்டும்.',
    'before' => ':attribute, :date க்கு முந்தைய தேதியாக இருக்க வேண்டும்.',
    'before_or_equal' => ':attribute, :date அல்லது அதற்கு முந்தைய தேதியாக இருக்க வேண்டும்.',
    'confirmed' => ':attribute உறுதிப்படுத்தல் பொருந்தவில்லை.',
    'date' => ':attribute சரியான தேதி அல்ல.',
    'date_format' => ':attribute, :format வடிவத்தில் இருக்க வேண்டும்.',
    'digits' => ':attribute, :digits இலக்கங்களாக இருக்க வேண்டும்.',
    'digits_between' => ':attribute, :min முதல் :max இலக்கங்களாக இருக்க வேண்டும்.',
    'email' => ':attribute சரியான மின்னஞ்சல் முகவரியாக இருக்க வேண்டும்.',
    'exists' => 'தேர்ந்தெடுத்த :attribute சரியானதல்ல.',
    'file' => ':attribute ஒரு கோப்பாக இருக்க வேண்டும்.',
    'image' => ':attribute ஒரு படமாக இருக்க வேண்டும்.',
    'in' => 'தேர்ந்தெடுத்த :attribute சரியானதல்ல.',
    'integer' => ':attribute முழு எண்ணாக இருக்க வேண்டும்.',
    'mimes' => ':attribute இந்த வகைக் கோப்பாக இருக்க வேண்டும்: :values.',
    'numeric' => ':attribute ஒரு எண்ணாக இருக்க வேண்டும்.',
    'regex' => ':attribute வடிவம் சரியானதல்ல.',
    'required' => ':attribute தேவை.',
    'required_if' => ':other :value ஆக இருக்கும்போது :attribute தேவை.',
    'required_with' => ':values இருக்கும்போது :attribute தேவை.',
    'same' => ':attribute மற்றும் :other ஒன்றாக இருக்க வேண்டும்.',
    'string' => ':attribute உரையாக இருக்க வேண்டும்.',
    'unique' => ':attribute ஏற்கனவே பயன்படுத்தப்பட்டுள்ளது.',
    'uploaded' => ':attribute பதிவேற்ற முடியவில்லை.',
    'max' => [
        'numeric' => ':attribute, :max ஐ விட அதிகமாக இருக்கக்கூடாது.',
        'string' => ':attribute இல் :max எழுத்துகளுக்கு மேல் இருக்கக்கூடாது.',
        'file' => ':attribute, :max KB ஐ விடப் பெரியதாக இருக்கக்கூடாது.',
    ],
    'min' => [
        'numeric' => ':attribute குறைந்தது :min ஆக இருக்க வேண்டும்.',
        'string' => ':attribute இல் குறைந்தது :min எழுத்துகள் இருக்க வேண்டும்.',
        'file' => ':attribute குறைந்தது :min KB ஆக இருக்க வேண்டும்.',
    ],
    'between' => [
        'numeric' => ':attribute, :min மற்றும் :max க்கு இடையில் இருக்க வேண்டும்.',
        'string' => ':attribute இல் :min முதல் :max எழுத்துகள் இருக்க வேண்டும்.',
    ],
    'size' => [
        'numeric' => ':attribute, :size ஆக இருக்க வேண்டும்.',
        'string' => ':attribute இல் :size எழுத்துகள் இருக்க வேண்டும்.',
    ],
    'gt' => [
        'numeric' => ':attribute, :value ஐ விட அதிகமாக இருக்க வேண்டும்.',
    ],
    'gte' => [
        'numeric' => ':attribute, :value அல்லது அதிகமாக இருக்க வேண்டும்.',
    ],
];
