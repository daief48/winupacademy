<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ContactRequest;
use App\Models\Faq;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function about()
    {
        return view('public.about');
    }

    public function faq()
    {
        return view('public.faq', ['faqs' => Faq::visible()->get()]);
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function contactStore(ContactRequest $request)
    {
        $data = $request->validated();
        unset($data['website']);

        DB::table('contact_messages')->insert($data + [
            'ip_address' => $request->ip(),
            'user_id' => $request->user()?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Notify the academy. A mail failure must never lose or reject the stored message.
        if ($to = Setting::get('contact.email')) {
            try {
                $body = "From: {$data['name']} <{$data['email']}>\nPhone: ".($data['phone'] ?? '-')."\n\n{$data['message']}";
                Mail::raw($body, function ($m) use ($to, $data) {
                    $m->to($to)->replyTo($data['email'], $data['name'])
                        ->subject('Website enquiry: '.Str::limit($data['subject'] ?? 'No subject', 80));
                });
            } catch (\Throwable $e) {
                Log::warning('Contact notification mail failed: '.$e->getMessage());
            }
        }

        return redirect()->route('contact')->with('success', 'Thank you. Your message has been sent and we will reply as soon as we can.');
    }

    public function privacy()
    {
        return $this->legal('privacy', 'Privacy Policy');
    }

    public function terms()
    {
        return $this->legal('terms', 'Terms of Service');
    }

    public function refundPolicy()
    {
        return $this->legal('refund', 'Refund Policy');
    }

    /** Owner-edited Markdown (setting legal.<key>.body) wins; otherwise the built-in draft is shown. */
    private function legal(string $key, string $title)
    {
        $custom = Setting::get("legal.{$key}.body") ?: Setting::get("policy.{$key}");

        return view('public.legal', [
            'key' => $key,
            'title' => $title,
            'customHtml' => is_string($custom) && trim($custom) !== ''
                ? Str::markdown($custom, ['html_input' => 'strip', 'allow_unsafe_links' => false])
                : null,
            'reviewed' => (bool) Setting::get('legal.reviewed', false),
        ]);
    }
}
