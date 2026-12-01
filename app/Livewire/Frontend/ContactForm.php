<?php
namespace App\Livewire\Frontend;
use App\Models\Inquiry;
use App\Models\Product;
use App\Services\InquiryNotifier;
use Livewire\Component;
class ContactForm extends Component
{
    public string $name = '';
    public string $company = '';
    public string $phone = '';
    public string $email = '';
    public string $message = '';
    public string $product_id = '';
    public bool $sent = false;

    protected function rules(): array
    {
        return [
            'name'       => 'required|string|max:120',
            'company'    => 'nullable|string|max:120',
            'phone'      => 'required|string|max:50',
            'email'      => 'nullable|email|max:120',
            'product_id' => 'nullable|exists:products,id',
            'message'    => 'nullable|string|max:5000',
        ];
    }

    public function submit(): void
    {
        $this->validate();

        // A few requests per visitor: each one notifies the team by Telegram and e-mail.
        $limiter = 'inquiry:' . sha1((string) request()->ip());
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($limiter, 5)) {
            $this->addError('phone', __('site.chat.slow_down'));

            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($limiter, 600);

        $inquiry = Inquiry::create([
            'name'       => $this->name,
            'company'    => $this->company ?: null,
            'phone'      => $this->phone,
            'email'      => $this->email ?: null,
            'product_id' => $this->product_id ?: null,
            'message'    => $this->message ?: null,
            'locale'     => app()->getLocale(),
        ]);
        dispatch(fn () => app(InquiryNotifier::class)->notify($inquiry))->afterResponse();
        $this->reset(['name','company','phone','email','message','product_id']);
        $this->sent = true;
    }

    public function render()
    {
        $products = \App\Support\SiteData::productOptions();
        return view('livewire.frontend.contact-form', compact('products'));
    }
}
