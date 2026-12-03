<?php

// Library panel validation messages (hi). Rules missing here fall back to English.
return [
    'accepted' => ':attribute स्वीकार करना ज़रूरी है।',
    'after' => ':attribute, :date के बाद की तारीख होनी चाहिए।',
    'after_or_equal' => ':attribute, :date या उसके बाद की तारीख होनी चाहिए।',
    'before' => ':attribute, :date से पहले की तारीख होनी चाहिए।',
    'before_or_equal' => ':attribute, :date या उससे पहले की तारीख होनी चाहिए।',
    'confirmed' => ':attribute की पुष्टि मेल नहीं खाती।',
    'date' => ':attribute सही तारीख नहीं है।',
    'date_format' => ':attribute, :format फ़ॉर्मेट में होना चाहिए।',
    'digits' => ':attribute, :digits अंकों का होना चाहिए।',
    'digits_between' => ':attribute, :min से :max अंकों का होना चाहिए।',
    'email' => ':attribute सही ईमेल पता होना चाहिए।',
    'exists' => 'चुना गया :attribute सही नहीं है।',
    'file' => ':attribute एक फ़ाइल होनी चाहिए।',
    'image' => ':attribute एक इमेज होनी चाहिए।',
    'in' => 'चुना गया :attribute सही नहीं है।',
    'integer' => ':attribute पूर्ण संख्या होनी चाहिए।',
    'mimes' => ':attribute इस तरह की फ़ाइल होनी चाहिए: :values।',
    'numeric' => ':attribute एक संख्या होनी चाहिए।',
    'regex' => ':attribute का फ़ॉर्मेट सही नहीं है।',
    'required' => ':attribute ज़रूरी है।',
    'required_if' => 'जब :other :value हो तो :attribute ज़रूरी है।',
    'required_with' => 'जब :values हो तो :attribute ज़रूरी है।',
    'same' => ':attribute और :other एक जैसे होने चाहिए।',
    'string' => ':attribute टेक्स्ट होना चाहिए।',
    'unique' => ':attribute पहले से इस्तेमाल हो चुका है।',
    'uploaded' => ':attribute अपलोड नहीं हो पाया।',
    'max' => [
        'numeric' => ':attribute, :max से ज़्यादा नहीं हो सकता।',
        'string' => ':attribute में :max से ज़्यादा अक्षर नहीं हो सकते।',
        'file' => ':attribute, :max KB से बड़ी नहीं हो सकती।',
    ],
    'min' => [
        'numeric' => ':attribute कम से कम :min होना चाहिए।',
        'string' => ':attribute में कम से कम :min अक्षर होने चाहिए।',
        'file' => ':attribute कम से कम :min KB की होनी चाहिए।',
    ],
    'between' => [
        'numeric' => ':attribute, :min और :max के बीच होना चाहिए।',
        'string' => ':attribute में :min से :max अक्षर होने चाहिए।',
    ],
    'size' => [
        'numeric' => ':attribute, :size होना चाहिए।',
        'string' => ':attribute में :size अक्षर होने चाहिए।',
    ],
    'gt' => [
        'numeric' => ':attribute, :value से ज़्यादा होना चाहिए।',
    ],
    'gte' => [
        'numeric' => ':attribute, :value या उससे ज़्यादा होना चाहिए।',
    ],
];
