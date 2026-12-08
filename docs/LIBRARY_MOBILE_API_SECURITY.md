# Libraro Library App (Staff / Owner) – API Security Integration Guide

For the developer of the **Libraro Library mobile app** (Android & iOS), the app used by library owners and their staff.

All logged-in library APIs now use the same **request-signing security layer** as the Learner app. Every logged-in request must carry a timestamp, a one-time nonce and an HMAC-SHA256 signature, otherwise the server rejects it with `403 API_SECURITY_FAILED`.

This guide only covers **security and headers**. For each endpoint's request and response fields, see [`docs/API.md`](API.md).

---

## 1. What you need from the backend team

| Value | Backend `.env` key | Used for |
| :--- | :--- | :--- |
| API key | `APP_API_KEY` | `X-API-KEY` header |
| HMAC secret | `APP_HMAC_SECRET` | Computing `X-Signature` |
| Base URL | — | e.g. `https://<host>/api/v1` |

These are the **same values the Learner app uses**. Never commit them to a public repo or print them in logs.

---

## 2. Which routes need what

| Routes | Server checks | Bearer token |
| :--- | :--- | :---: |
| **Public**: `library/login`, `library/register`, `library/verify-email`, `library/forgot-password`, `library/reset-password`, `library/resend-otp`, `library/app-settings`, `library/subscription/plan`, `master/static-data`, `states`, `cities`, `plans`, `plan-price`, `library/about`, `library/faq`, … | `X-API-KEY` only | No |
| **Logged-in**: everything after login (`library/profile`, `library/dashboard`, `library/learners/*`, `plan/*`, `floor/*`, `qr-bookings/*`, `attendance/*`, `library/logout`, …) | **Full security layer**: API key, platform, device ID, timestamp, nonce, **HMAC signature** | **Yes** |

**Recommended:** use one HTTP interceptor that adds **all** the headers below to **every** request. Public routes ignore the extra headers, so you never need a per-route switch.

### Request pipeline (logged-in routes)

```
Request
  │
  ▼
① Security layer ── fails ──▶ HTTP 403  state_code: API_SECURITY_FAILED   (or 426 APP_UPDATE_REQUIRED)
  │ ok
  ▼
② Bearer token ──── fails ──▶ HTTP 401  state_code: USER_UNAUTHENTICATED
  │ ok
  ▼
③ Controller ───────────────▶ HTTP 200  { "status": true | false, ... }
```

---

## 3. Headers

### Sent on every request

| Header | Required on logged-in routes | Value |
| :--- | :---: | :--- |
| `Accept` | Yes | `application/json` |
| `Content-Type` | Yes | `application/json`, or `multipart/form-data` for uploads |
| `X-API-KEY` | Yes (also on public routes) | API key from the backend team |
| `X-Platform` | Yes | `android` or `ios` (lowercase; nothing else is accepted) |
| `X-Device-Id` | Yes | Stable per-install device ID (Android ID / iOS `identifierForVendor`) |
| `X-App-Version` | Yes when force update is on | App version name, e.g. `1.0.0` |
| `X-Timestamp` | Yes | Current time in **milliseconds** since epoch, as a string |
| `X-Nonce` | Yes | New UUID v4 for **every** request |
| `X-Signature` | Yes | HMAC-SHA256 hex. See section 4. |
| `Authorization` | Logged-in routes | `Bearer <token>` (the `token` returned by `library/login`) |

### Extra headers on `POST library/login`

The login endpoint stores the device for push notifications from these two headers. Send them **in addition** to the headers above:

| Header | Value |
| :--- | :--- |
| `device-type` | `android` or `ios` |
| `device-id` | Same value as `X-Device-Id` (or the FCM token, if the backend team asks for it) |

Login body: `{ "email": "...", "password": "..." }`. Logging in revokes all earlier tokens of that user, so only the most recent device stays logged in. Full response: [`docs/API.md` → `POST /api/v1/library/login`](API.md#post-apiv1librarylogin).

> ⚠️ Use the `X-` names (`X-Platform`, `X-App-Version`). Do **not** also send the old `Platform` + `App-Version` pair: a separate legacy version check reads those two with its own minimum versions (Android 1.0.5, iOS 2.0.1) and can return `426` unexpectedly.

---

## 4. Signature (`X-Signature`)

```
PAYLOAD   = METHOD + "|" + PATH_WITH_QUERY + "|" + X-Timestamp + "|" + X-Nonce + "|" + BODY
SIGNATURE = lowercase_hex( HMAC_SHA256(key = HMAC_SECRET, message = PAYLOAD) )
```

| Part | Exactly what to use | Example |
| :--- | :--- | :--- |
| `METHOD` | Uppercase HTTP method | `POST` |
| `PATH_WITH_QUERY` | Everything from the first `/` after the host, including the query string, as sent on the wire | `/api/v1/library/learners/list` · `/api/v1/library/notifications?page=2` |
| `X-Timestamp` | The same string you put in the header | `1765012345678` |
| `X-Nonce` | The same string you put in the header | `3b2a6f0e-8d1c-4c55-9a0e-1f2b3c4d5e6f` |
| `BODY` | The raw JSON string you send; `""` for GET, empty bodies **and all `multipart/form-data` requests** | `{"branch_id":3}` |

Worked example: `POST /api/v1/library/dashboard` with body `{"branch_id":3}`:

```
POST|/api/v1/library/dashboard|1765012345678|3b2a6f0e-8d1c-4c55-9a0e-1f2b3c4d5e6f|{"branch_id":3}
```

### The server also checks
1. `X-Timestamp` must be within **±5 minutes** of server time.
2. Each `X-Nonce` can be used **only once** within 5 minutes. A repeat is rejected as a replay.
3. `X-Signature` must match.

### ⚠️ Rules that commonly break the signature

1. **File uploads (`multipart/form-data`): sign with `BODY = ""`.** The server cannot read a multipart body raw, so it always verifies these with an empty body. Applies to `upload/temp-images` and to any endpoint you call with form-data.
2. **Sign the exact string you send.** Call `jsonEncode` / `JSON.stringify` once, sign that string, and send that same string as the body. Do not let the HTTP client serialize the object again after signing.
3. **Sub-folder hosting:** if the base URL is `https://host/libraro/public/api/v1`, the path to sign is `/libraro/public/api/v1/...`.
4. **Retries need a fresh nonce and timestamp.** Re-sending a request with the same headers fails as a replay. Re-run the interceptor for each attempt.
5. **Device clock:** a phone clock that is more than 5 minutes off fails every request. If you see repeated "timestamp is outside the acceptable 5-minute security window" errors, ask the user to enable automatic time.

---

## 5. Implementation

### Flutter (Dio interceptor)

```dart
import 'dart:convert';
import 'package:crypto/crypto.dart';
import 'package:dio/dio.dart';
import 'package:uuid/uuid.dart';

class SecurityInterceptor extends Interceptor {
  SecurityInterceptor({
    required this.apiKey,
    required this.hmacSecret,
    required this.platform,   // 'android' | 'ios'
    required this.deviceId,
    required this.appVersion,
    required this.tokenProvider, // returns saved Bearer token or null
  });

  final String apiKey, hmacSecret, platform, deviceId, appVersion;
  final String? Function() tokenProvider;

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    // 1. Body: stringify ONCE and send that exact string. Multipart => "".
    String body = '';
    if (options.data is FormData) {
      body = '';
    } else if (options.data != null) {
      body = options.data is String ? options.data as String : jsonEncode(options.data);
      options.data = body;
    }

    // 2. Path + query exactly as it goes on the wire.
    final uri = options.uri;
    final pathWithQuery = uri.hasQuery ? '${uri.path}?${uri.query}' : uri.path;

    // 3. Fresh timestamp + nonce for every attempt (retries included).
    final timestamp = DateTime.now().millisecondsSinceEpoch.toString();
    final nonce = const Uuid().v4();
    final method = options.method.toUpperCase();

    final payload = '$method|$pathWithQuery|$timestamp|$nonce|$body';
    final signature =
        Hmac(sha256, utf8.encode(hmacSecret)).convert(utf8.encode(payload)).toString();

    options.headers.addAll({
      'Accept': 'application/json',
      'X-API-KEY': apiKey,
      'X-Platform': platform,
      'X-Device-Id': deviceId,
      'X-App-Version': appVersion,
      'X-Timestamp': timestamp,
      'X-Nonce': nonce,
      'X-Signature': signature,
    });
    if (options.data is! FormData) {
      options.headers['Content-Type'] = 'application/json';
    }

    final token = tokenProvider();
    if (token != null && token.isNotEmpty) {
      options.headers['Authorization'] = 'Bearer $token';
    }
    handler.next(options);
  }
}
```

For `library/login`, also add `device-type` and `device-id` to that call's headers.

### React Native / JavaScript (Axios interceptor)

```javascript
import axios from 'axios';
import CryptoJS from 'crypto-js';
import { v4 as uuidv4 } from 'uuid'; // RN: also import 'react-native-get-random-values' first

export function attachSecurity(api, cfg) {
  // cfg = { apiKey, hmacSecret, platform, deviceId, appVersion, getToken }
  api.interceptors.request.use((config) => {
    const isMultipart = typeof FormData !== 'undefined' && config.data instanceof FormData;

    // 1. Body: stringify ONCE and send that exact string. Multipart => "".
    let body = '';
    if (!isMultipart && config.data != null) {
      body = typeof config.data === 'string' ? config.data : JSON.stringify(config.data);
      config.data = body;
    }

    // 2. Path + query exactly as Axios will send it.
    const fullUrl = api.getUri(config);
    const pathWithQuery = fullUrl.replace(/^https?:\/\/[^/]+/i, '');

    // 3. Fresh timestamp + nonce for every attempt.
    const timestamp = Date.now().toString();
    const nonce = uuidv4();
    const method = (config.method || 'get').toUpperCase();

    const payload = `${method}|${pathWithQuery}|${timestamp}|${nonce}|${body}`;
    const signature = CryptoJS.HmacSHA256(payload, cfg.hmacSecret).toString(CryptoJS.enc.Hex);

    config.headers = {
      ...config.headers,
      Accept: 'application/json',
      ...(isMultipart ? {} : { 'Content-Type': 'application/json' }),
      'X-API-KEY': cfg.apiKey,
      'X-Platform': cfg.platform,
      'X-Device-Id': cfg.deviceId,
      'X-App-Version': cfg.appVersion,
      'X-Timestamp': timestamp,
      'X-Nonce': nonce,
      'X-Signature': signature,
    };

    const token = cfg.getToken();
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
  });
}

// usage
const api = axios.create({ baseURL: 'https://<host>/api/v1' });
attachSecurity(api, { apiKey, hmacSecret, platform: 'android', deviceId, appVersion: '1.0.0', getToken });
```

### Postman (pre-request script, for testing)

Collection variables: `api_key`, `hmac_secret`, `device_id`, `platform`, `token`.

```javascript
const timestamp = Date.now().toString();
const nonce = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
  const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
});
const method = pm.request.method.toUpperCase();
const path = pm.request.url.getPathWithQuery();
const isRaw = pm.request.body && pm.request.body.mode === 'raw';
const body = isRaw ? pm.variables.replaceIn(pm.request.body.raw || '') : ''; // form-data => ""
const payload = `${method}|${path}|${timestamp}|${nonce}|${body}`;
const signature = CryptoJS.HmacSHA256(payload, pm.collectionVariables.get('hmac_secret')).toString(CryptoJS.enc.Hex);

pm.request.headers.upsert({ key: 'Accept', value: 'application/json' });
pm.request.headers.upsert({ key: 'X-API-KEY', value: pm.collectionVariables.get('api_key') });
pm.request.headers.upsert({ key: 'X-Platform', value: pm.collectionVariables.get('platform') || 'android' });
pm.request.headers.upsert({ key: 'X-Device-Id', value: pm.collectionVariables.get('device_id') });
pm.request.headers.upsert({ key: 'X-App-Version', value: '1.0.0' });
pm.request.headers.upsert({ key: 'X-Timestamp', value: timestamp });
pm.request.headers.upsert({ key: 'X-Nonce', value: nonce });
pm.request.headers.upsert({ key: 'X-Signature', value: signature });
const token = pm.collectionVariables.get('token');
if (token) pm.request.headers.upsert({ key: 'Authorization', value: `Bearer ${token}` });
```

Postman sends the request exactly as built, so a raw JSON body is signed and sent byte-for-byte the same.

---

## 6. Responses and error handling

The backend converts most 4xx errors on `/api/v1/*` to **HTTP 200 with `"status": false`**. Only these come back as non-200:

| HTTP | `state_code` | Cause | App behaviour |
| :--- | :--- | :--- | :--- |
| `403` | `API_SECURITY_FAILED` | Wrong/missing API key, bad `X-Platform`, missing security headers, timestamp outside ±5 min, nonce reused, signature mismatch | **Do not log out.** This is a client bug, a clock problem or a wrong secret. Log `message` (it states the exact reason) and show a generic error. |
| `401` | `USER_UNAUTHENTICATED` | Token missing, expired or revoked (logged in on another device, or staff account deactivated) | Clear the token and go to the login screen. |
| `426` | `APP_UPDATE_REQUIRED` | Force update is on and `X-App-Version` is below the minimum (`force_update: true`) | Show the force-update screen. `library/app-settings` is exempt, so the app can still read the store links. |
| `200` | — | `"status": true` | Success. Use `data`. |
| `200` | — | `"status": false`: validation error, not found, business rule, owner-only action, rate limit (`"Too Many Attempts."`) | Show `message`. |

Example `403`:

```json
{
  "status": false,
  "state_code": "API_SECURITY_FAILED",
  "error_code": "API_SECURITY_FAILED",
  "message": "API request security validation failed: HMAC signature verification failed. Request may have been tampered with.",
  "code": 403
}
```

Rate limits: 120 requests/minute per logged-in user on library routes; 60/minute per IP on public routes.

---

## 7. Troubleshooting (`message` → fix)

| `message` contains | Fix |
| :--- | :--- |
| `Invalid or missing X-API-KEY` | Wrong key or header not sent |
| `Invalid or missing X-Platform` | Send `android` or `ios`, lowercase |
| `Missing required security headers` | One of `X-Timestamp`, `X-Nonce`, `X-Signature`, `X-Device-Id` is missing |
| `outside the acceptable 5-minute security window` | Timestamp not in **milliseconds**, or device clock is wrong |
| `Duplicate request detected (Nonce replay attack)` | Nonce reused. Generate a new UUID per attempt, retries included. |
| `HMAC signature verification failed` | Check, in order: wrong secret · body signed differs from body sent · multipart not signed with `""` · path missing the sub-folder or query string · method not uppercase |
| `X-App-Version header is required` | Send `X-App-Version` |

---

## 8. Release checklist

- [ ] API key and HMAC secret are stored outside source control and stripped from release logs
- [ ] One interceptor adds all headers to every request
- [ ] Fresh `X-Timestamp` + `X-Nonce` per attempt, retries included
- [ ] JSON body is stringified once, signed, and sent as that same string
- [ ] Multipart uploads are signed with `""`
- [ ] `403` does not log the user out; `401` does; `426` shows the update screen
- [ ] `library/login` also sends `device-type` and `device-id`
- [ ] Tested with Postman against staging: one GET, one JSON POST, one file upload
