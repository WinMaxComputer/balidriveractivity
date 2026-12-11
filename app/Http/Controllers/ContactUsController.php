<?php

namespace App\Http\Controllers;

use App\Rules\RecaptchaV2;
use App\Support\OrderNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactUsController extends Controller
{
    //
    public function index(){
        $defaultLocale = config('app.locale');
        return view('pages.contact');
    }

    public function send(Request $request)
    {
        $rules = [
            'name' => ['required', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:500'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'g-recaptcha-response' => ['bail', 'required', 'string', new RecaptchaV2()],
        ];
        if ($request->input('contact_modal') === '1') {
            $data = $request->validateWithBag('contact', $rules);
        } else {
            $data = $request->validate($rules);
        }

        $messageId = DB::table('contact_messages')->insertGetId([
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        OrderNotifier::send('New Contact Message', 'New contact message', [
            'Message ID' => $messageId,
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Subject' => $data['subject'],
            'Message' => $data['message'],
        ], telegramPlainText: true);

        if ($request->input('contact_modal') === '1') {
            return back()->with('contact_status', app()->getLocale() === 'id'
                ? 'Pesan Anda telah kami terima. Terima kasih!'
                : 'We have received your message. Thank you!');
        }

        return 'Message received.';
        
    }
}
