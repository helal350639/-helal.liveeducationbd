<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use lbuchs\WebAuthn\WebAuthn;
use Throwable;

class AdminFingerprintController extends Controller
{
    private function adminOnly(): void
    {
        abort_unless(Auth::check() && (Auth::user()->hasRole('Admin') || Auth::user()->hasRole('SuperAdmin')), 403);
    }

    private function rp(): WebAuthn
    {
        // The RP ID must match the exact hostname used by the browser.
        // Do not prefer APP_URL here: local projects often have APP_URL=127.0.0.1
        // while the user opens http://localhost:8000 (or vice versa).
        $host = strtolower(request()->getHost());
        return new WebAuthn(config('app.name', 'LEBD Admin'), $host);
    }

    private function decode(string $value): string
    {
        $value = strtr($value, '-_', '+/');
        return base64_decode($value . str_repeat('=', (4 - strlen($value) % 4) % 4), true) ?: '';
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public function index()
    {
        $this->adminOnly();
        $credentials = DB::table('admin_webauthn_credentials')->where('user_id', Auth::id())
            ->whereNull('deleted_at')->orderByDesc('id')->get();
        return view('admin.account.fingerprints', compact('credentials'));
    }

    public function registrationOptions(Request $request)
    {
        $this->adminOnly();
        $user = Auth::user();
        $wa = $this->rp();
        $existing = DB::table('admin_webauthn_credentials')->where('user_id', $user->id)
            ->whereNull('deleted_at')->pluck('credential_id')->map(fn($id) => $this->decode($id))->all();
        $args = $wa->getCreateArgs((string) $user->id, $user->email ?: 'admin-'.$user->id,
            $user->name, 120, true, true, false, $existing);
        $request->session()->put('admin_webauthn_registration_challenge', base64_encode($wa->getChallenge()->getBinaryString()));
        return response()->json($args);
    }

    public function register(Request $request)
    {
        $this->adminOnly();
        $data = $request->validate(['clientDataJSON'=>'required|string','attestationObject'=>'required|string','label'=>'nullable|string|max:80']);
        $challenge = base64_decode((string) $request->session()->pull('admin_webauthn_registration_challenge'));
        abort_unless($challenge, 419, 'Registration session expired. Try again.');
        $wa = $this->rp();
        $created = $wa->processCreate($this->decode($data['clientDataJSON']), $this->decode($data['attestationObject']), $challenge, true, true, false, false);
        $credentialId = $created->credentialId->getBinaryString();
        DB::table('admin_webauthn_credentials')->insert([
            'user_id'=>Auth::id(), 'credential_id'=>$this->encode($credentialId),
            'public_key'=>$created->credentialPublicKey, 'signature_counter'=>$created->signatureCounter ?? 0,
            'label'=>$data['label'] ?? 'My device', 'created_at'=>now(), 'updated_at'=>now(),
        ]);
        return response()->json(['ok'=>true,'message'=>'Fingerprint/Passkey registered successfully.']);
    }

    public function destroy($id)
    {
        $this->adminOnly();
        DB::table('admin_webauthn_credentials')->where('id',$id)->where('user_id',Auth::id())
            ->whereNull('deleted_at')->update(['deleted_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Credential removed.');
    }

    public function assertionOptions(Request $request)
    {
        $this->adminOnly();
        $request->validate(['request_id'=>'required|integer','decision'=>'required|in:approve,reject']);
        abort_unless(DB::table('admin_balance_approvers')->where('user_id',Auth::id())->exists(),403);
        $credentials = DB::table('admin_webauthn_credentials')->where('user_id',Auth::id())->whereNull('deleted_at')->get();
        abort_if($credentials->isEmpty(),422,'আপনার Account-এ Fingerprint/Passkey Register করা নেই।');
        $wa = $this->rp();
        $ids = $credentials->map(fn($c) => $this->decode($c->credential_id))->all();
        $args = $wa->getGetArgs($ids,120,true,true,true,true,true,true);
        $request->session()->put('admin_webauthn_approval_challenge', [
            'challenge'=>base64_encode($wa->getChallenge()->getBinaryString()),
            'request_id'=>(int)$request->request_id,'decision'=>$request->decision,'created'=>time(),
        ]);
        return response()->json($args);
    }

    public function verifyApproval(Request $request)
    {
        $this->adminOnly();
        $data = $request->validate(['id'=>'required|string','clientDataJSON'=>'required|string','authenticatorData'=>'required|string','signature'=>'required|string']);
        $pending = $request->session()->pull('admin_webauthn_approval_challenge');
        abort_unless($pending && time()-(int)$pending['created'] <= 180,419,'Fingerprint challenge expired.');
        $credential = DB::table('admin_webauthn_credentials')->where('user_id',Auth::id())
            ->where('credential_id',$data['id'])->whereNull('deleted_at')->first();
        abort_if(!$credential,403,'This credential is not registered to your account.');
        $wa = $this->rp();
        $wa->processGet($this->decode($data['clientDataJSON']),$this->decode($data['authenticatorData']),
            $this->decode($data['signature']),$credential->public_key,base64_decode($pending['challenge']),
            (int)$credential->signature_counter,true,true);
        if ($wa->getSignatureCounter() !== null) {
            DB::table('admin_webauthn_credentials')->where('id',$credential->id)->update(['signature_counter'=>$wa->getSignatureCounter(),'updated_at'=>now()]);
        }
        $token = Str::random(64);
        Cache::put('admin-fingerprint-approval:'.hash('sha256',$token), [
            'user_id'=>Auth::id(),'request_id'=>$pending['request_id'],'decision'=>$pending['decision']
        ], now()->addMinutes(3));
        return response()->json(['ok'=>true,'token'=>$token]);
    }
}
