<?php

// Library panel validation messages (pa). Rules missing here fall back to English.
return [
    'accepted' => ':attribute ਸਵੀਕਾਰ ਕਰਨਾ ਲਾਜ਼ਮੀ ਹੈ।',
    'after' => ':attribute, :date ਤੋਂ ਬਾਅਦ ਦੀ ਤਾਰੀਖ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'after_or_equal' => ':attribute, :date ਜਾਂ ਉਸ ਤੋਂ ਬਾਅਦ ਦੀ ਤਾਰੀਖ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'before' => ':attribute, :date ਤੋਂ ਪਹਿਲਾਂ ਦੀ ਤਾਰੀਖ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'before_or_equal' => ':attribute, :date ਜਾਂ ਉਸ ਤੋਂ ਪਹਿਲਾਂ ਦੀ ਤਾਰੀਖ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'confirmed' => ':attribute ਦੀ ਪੁਸ਼ਟੀ ਮੇਲ ਨਹੀਂ ਖਾਂਦੀ।',
    'date' => ':attribute ਸਹੀ ਤਾਰੀਖ ਨਹੀਂ ਹੈ।',
    'date_format' => ':attribute, :format ਫਾਰਮੈਟ ਵਿੱਚ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    'digits' => ':attribute, :digits ਅੰਕਾਂ ਦਾ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    'digits_between' => ':attribute, :min ਤੋਂ :max ਅੰਕਾਂ ਦਾ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    'email' => ':attribute ਸਹੀ ਈਮੇਲ ਪਤਾ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    'exists' => 'ਚੁਣਿਆ :attribute ਸਹੀ ਨਹੀਂ ਹੈ।',
    'file' => ':attribute ਇੱਕ ਫਾਈਲ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'image' => ':attribute ਇੱਕ ਤਸਵੀਰ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'in' => 'ਚੁਣਿਆ :attribute ਸਹੀ ਨਹੀਂ ਹੈ।',
    'integer' => ':attribute ਪੂਰਨ ਅੰਕ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    'mimes' => ':attribute ਇਸ ਕਿਸਮ ਦੀ ਫਾਈਲ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ: :values।',
    'numeric' => ':attribute ਇੱਕ ਸੰਖਿਆ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    'regex' => ':attribute ਦਾ ਫਾਰਮੈਟ ਸਹੀ ਨਹੀਂ ਹੈ।',
    'required' => ':attribute ਲਾਜ਼ਮੀ ਹੈ।',
    'required_if' => 'ਜਦੋਂ :other :value ਹੋਵੇ ਤਾਂ :attribute ਲਾਜ਼ਮੀ ਹੈ।',
    'required_with' => 'ਜਦੋਂ :values ਹੋਵੇ ਤਾਂ :attribute ਲਾਜ਼ਮੀ ਹੈ।',
    'same' => ':attribute ਅਤੇ :other ਇੱਕੋ ਜਿਹੇ ਹੋਣੇ ਚਾਹੀਦੇ ਹਨ।',
    'string' => ':attribute ਟੈਕਸਟ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    'unique' => ':attribute ਪਹਿਲਾਂ ਹੀ ਵਰਤਿਆ ਜਾ ਚੁੱਕਾ ਹੈ।',
    'uploaded' => ':attribute ਅੱਪਲੋਡ ਨਹੀਂ ਹੋ ਸਕਿਆ।',
    'max' => [
        'numeric' => ':attribute, :max ਤੋਂ ਵੱਧ ਨਹੀਂ ਹੋ ਸਕਦਾ।',
        'string' => ':attribute ਵਿੱਚ :max ਤੋਂ ਵੱਧ ਅੱਖਰ ਨਹੀਂ ਹੋ ਸਕਦੇ।',
        'file' => ':attribute, :max KB ਤੋਂ ਵੱਡੀ ਨਹੀਂ ਹੋ ਸਕਦੀ।',
    ],
    'min' => [
        'numeric' => ':attribute ਘੱਟੋ-ਘੱਟ :min ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
        'string' => ':attribute ਵਿੱਚ ਘੱਟੋ-ਘੱਟ :min ਅੱਖਰ ਹੋਣੇ ਚਾਹੀਦੇ ਹਨ।',
        'file' => ':attribute ਘੱਟੋ-ਘੱਟ :min KB ਦੀ ਹੋਣੀ ਚਾਹੀਦੀ ਹੈ।',
    ],
    'between' => [
        'numeric' => ':attribute, :min ਅਤੇ :max ਦੇ ਵਿਚਕਾਰ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
        'string' => ':attribute ਵਿੱਚ :min ਤੋਂ :max ਅੱਖਰ ਹੋਣੇ ਚਾਹੀਦੇ ਹਨ।',
    ],
    'size' => [
        'numeric' => ':attribute, :size ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
        'string' => ':attribute ਵਿੱਚ :size ਅੱਖਰ ਹੋਣੇ ਚਾਹੀਦੇ ਹਨ।',
    ],
    'gt' => [
        'numeric' => ':attribute, :value ਤੋਂ ਵੱਧ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    ],
    'gte' => [
        'numeric' => ':attribute, :value ਜਾਂ ਵੱਧ ਹੋਣਾ ਚਾਹੀਦਾ ਹੈ।',
    ],
];
