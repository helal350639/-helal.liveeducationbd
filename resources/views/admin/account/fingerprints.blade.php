@extends('dashboard')
@section('title','Fingerprint Security')
@section('content')
<section class="content-header"><h1><i class="fa fa-fingerprint"></i> My Fingerprint Security</h1></section>
<section class="content">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="box box-primary"><div class="box-header with-border"><h3 class="box-title">Registered devices</h3></div><div class="box-body">
<p class="text-muted">Register this device's fingerprint, Face ID, Windows Hello or device passkey. Biometric data stays on your device; LEBD stores only the public credential.</p>
<button id="addFingerprint" class="btn btn-primary"><i class="fa fa-fingerprint"></i> Add Fingerprint / Passkey</button><span id="fpStatus" class="m-l-10" aria-live="polite"></span>
<hr>
@if($credentials->isEmpty())<div class="alert alert-warning">No fingerprint or passkey registered yet.</div>@else
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Device</th><th>Added</th><th>Action</th></tr></thead><tbody>
@foreach($credentials as $credential)<tr><td>{{ $credential->label }}</td><td>{{ \Carbon\Carbon::parse($credential->created_at)->format('d M Y, h:i A') }}</td><td><form method="POST" action="{{ route('admin.fingerprint.destroy',$credential->id) }}" onsubmit="return confirm('Remove this credential?')">@csrf @method('DELETE')<button class="btn btn-danger btn-xs">Remove</button></form></td></tr>@endforeach
</tbody></table></div>@endif
</div></div>
</section>
<script>
(function () {
    const btn = document.getElementById('addFingerprint');
    const status = document.getElementById('fpStatus');

    function recursiveBase64StrToArrayBuffer(obj) {
        const prefix = '=?BINARY?B?';
        const suffix = '?=';
        if (!obj || typeof obj !== 'object') return;
        for (const key in obj) {
            if (!Object.prototype.hasOwnProperty.call(obj, key)) continue;
            const value = obj[key];
            if (typeof value === 'string') {
                if (value.startsWith(prefix) && value.endsWith(suffix)) {
                    const binary = atob(value.slice(prefix.length, -suffix.length));
                    const bytes = new Uint8Array(binary.length);
                    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                    obj[key] = bytes.buffer;
                }
            } else if (value && typeof value === 'object') {
                recursiveBase64StrToArrayBuffer(value);
            }
        }
    }

    function arrayBufferToBase64Url(buffer) {
        const bytes = new Uint8Array(buffer);
        let binary = '';
        for (let i = 0; i < bytes.length; i++) binary += String.fromCharCode(bytes[i]);
        return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
    }

    if (!btn) return;

    btn.addEventListener('click', async function () {
        btn.disabled = true;
        status.textContent = 'Waiting for device verification…';
        try {
            if (!window.isSecureContext || !navigator.credentials || !navigator.credentials.create) {
                throw new Error('Passkeys require localhost or HTTPS and a supported browser.');
            }
            const response = await fetch(@json(route('admin.fingerprint.options')), {
                method: 'GET', credentials: 'same-origin', cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const createArgs = await response.json();
            if (!response.ok) throw new Error(createArgs.message || 'Could not prepare registration.');

            // lbuchs/WebAuthn returns the complete CredentialCreationOptions:
            // { publicKey: { challenge: "=?BINARY?B?...?=", ... } }.
            recursiveBase64StrToArrayBuffer(createArgs);
            if (!createArgs.publicKey || !createArgs.publicKey.challenge) {
                throw new Error('Server response is missing publicKey.challenge.');
            }

            // Do NOT wrap this again in { publicKey: ... }.
            const credential = await navigator.credentials.create(createArgs);
            if (!credential) throw new Error('Fingerprint registration was cancelled.');

            const payload = {
                label: navigator.userAgent.includes('Windows') ? 'Windows device' : 'My device',
                clientDataJSON: arrayBufferToBase64Url(credential.response.clientDataJSON),
                attestationObject: arrayBufferToBase64Url(credential.response.attestationObject)
            };
            const saveResponse = await fetch(@json(route('admin.fingerprint.register')), {
                method: 'POST', credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const result = await saveResponse.json();
            if (!saveResponse.ok) throw new Error(result.message || 'Fingerprint registration failed.');
            status.textContent = result.message || 'Fingerprint registered successfully.';
            setTimeout(() => location.reload(), 800);
        } catch (error) {
            status.textContent = error?.message || 'Fingerprint registration failed.';
            btn.disabled = false;
        }
    });
})();
</script>
@endsection
