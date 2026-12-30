<?php

namespace App\Mail;

use App\Support\Site;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Every email the app sends. One layout, resources/views/mail/letter.blade.php. */
class Letter extends Mailable
{
    /**
     * @param  list<string>  $paras
     * @param  array{0: string, 1: string}|null  $button  words and address
     * @param  list<array{0: string, 1: string}>  $list
     * @param  list<string>  $after
     */
    private function __construct(public string $title, public string $about, public array $paras, public ?string $code = null, public ?array $button = null, public array $list = [], public array $after = []) {}

    public function envelope(): Envelope
    {
        $support = config('khata.support_email');

        return new Envelope(subject: mb_substr(preg_replace('/[\r\n]+/', ' ', $this->about), 0, 200), replyTo: $support ? [new Address($support)] : []);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.letter', text: 'mail.letter-text', with: ['origin' => Site::origin(), 'support' => config('khata.support_email')]);
    }

    /** True when the message was handed to the mail server. Never throws. */
    public function sendTo(string $email): bool
    {
        if (Site::mailOn()) {
            try {
                Mail::to($email)->send($this);

                return true;
            } catch (Throwable $e) {
                Log::error("Email to $email failed: {$e->getMessage()}. Check the MAIL_ lines in .env");
            }
        }
        // so the person running the app can still help
        $text = implode("\n\n", array_filter([$this->title, ...$this->paras, $this->code, ...array_map(fn ($l) => "$l[0]: $l[1]", $this->list), $this->button ? "{$this->button[0]}: {$this->button[1]}" : null, ...$this->after]));
        Log::channel('mail')->info("--- This email was not sent, so here it is ---\nTo: $email\nSubject: {$this->about}\n\n$text\n---");

        return false;
    }

    // ---------- the letters

    public static function code(string $code, string $kind): self
    {
        $why = ['signup' => 'Enter this code to finish creating your account.', 'login' => 'Someone is logging in to your account from a new device. If it is you, enter this code.', 'confirm' => 'Enter this code to confirm your email address.'];

        return new self('Your one-time code', "$code is your Khatapataapp code", [$why[$kind]], code: $code, after: ['It works for 10 minutes. Khatapataapp will never call or message you to ask for it.', $kind === 'login' ? 'Not you? Your password is known to someone else. Change it now.' : 'Not you? Ignore this email and nothing happens.']);
    }

    public static function welcome(string $name, string $company): self
    {
        return new self("Welcome, $name", "Welcome to Khatapataapp, $name", ["The books for $company are open. Three things make the first day easy:"], list: [
            ['Enter your opening balances', 'Cash, bank, accounts receivable and accounts payable. Settings, Opening balances.'],
            ['Add your items and stock', 'One by one, or all together from an Excel (CSV) file. Settings, Import and export.'],
            ['Turn on two-step login', 'So a stolen password is not enough to open your books. Settings, My account.'],
        ], button: ['Open my books', Site::origin()]);
    }

    public static function joined(string $company): self
    {
        return new self("You joined $company", "You are now on the team at $company", ['Your request was accepted. The company is in your list the next time you log in.'], button: ['Open Khatapataapp', Site::origin().'/organizations']);
    }

    public static function invite(string $company, string $by, string $role, string $link): self
    {
        return new self("Join $company", "$by invited you to $company", ["$by invited you to work on the books of $company as $role."], button: ['Accept the invite', $link], after: ['The link works once, for 7 days. If you do not know this person, ignore this email.']);
    }

    public static function reset(string $link): self
    {
        return new self('Set a new password', 'Set a new Khatapataapp password', ['You asked to change your password. This link works once, for one hour.'], button: ['Choose a new password', $link], after: ['Not you? Ignore this email. Your password stays the same.']);
    }

    public static function wantsPlan(string $company, string $plan, string $from): self
    {
        return new self("$company asks for $plan", "$company asks for the $plan plan", ["The request came from $from. Agree on the payment with them, then record it under Super admin, Subscriptions."], button: ['Open Subscriptions', Site::origin().'/super']);
    }
}
