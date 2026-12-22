<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\TelegramService;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show()
    {
        return view('pages.contact', ['topics' => ContactMessage::topics()]);
    }

    public function send(Request $request, TelegramService $tg)
    {
        // Bot tuzağı: gizli alan doluysa sessizce kabul et
        if ($request->filled('website')) {
            return back()->with('success', __('Mesajın bize ulaştı. En kısa sürede e-postayla dönüş yapacağız.'));
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'topic' => ['required', 'in:'.implode(',', array_keys(ContactMessage::topics()))],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $m = ContactMessage::create($data + ['ip' => $request->ip()]);
        $tg->admin('ticket', __('Yeni iletişim mesajı').': '.e($m->subject).' ('.e($m->email).')');

        return back()->with('success', __('Mesajın bize ulaştı. En kısa sürede e-postayla dönüş yapacağız.'));
    }

    public function adminIndex(Request $request)
    {
        $messages = ContactMessage::latest()->paginate(30);

        return view('admin.contact', ['messages' => $messages, 'topics' => ContactMessage::topics()]);
    }

    public function adminRead(ContactMessage $message)
    {
        $message->update(['read_at' => $message->read_at ? null : now()]);

        return back();
    }

    public function adminDelete(ContactMessage $message)
    {
        $message->delete();

        return back()->with('success', __('Silindi.'));
    }
}
