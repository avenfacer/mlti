<?php

namespace App\Http\Controllers;

use App\Rules\WhatsAppNumber;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function editWhatsapp(Request $request)
    {
        return view('profile.whatsapp', ['user' => $request->user()]);
    }

    public function updateWhatsapp(Request $request)
    {
        $data = $request->validate([
            'no_wa' => ['nullable', 'string', 'max:20', new WhatsAppNumber],
        ], [], [
            'no_wa' => 'nomor WhatsApp',
        ]);

        $request->user()->update(['no_wa' => PhoneNumber::normalize($data['no_wa'] ?? null)]);

        return redirect()->route('profile.whatsapp')
            ->with('success', 'Nomor WhatsApp berhasil disimpan.');
    }
}
