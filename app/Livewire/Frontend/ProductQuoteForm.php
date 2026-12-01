<?php
namespace App\Livewire\Frontend;
use App\Models\Inquiry;
use App\Services\InquiryNotifier;
use Livewire\Attributes\On;
use Livewire\Component;
class ProductQuoteForm extends Component
{
    public bool $open = false;
    public ?int $productId = null;
    public string $productName = '';
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $message = '';
    public bool $sent = false;

    #[On('open-quote-modal')]
    public function openModal(int $productId, string $productName): void
    {
        $this->productId   = $productId;
        $this->productName = $productName;
        $this->sent        = false;
        $this->open        = true;
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            // productId comes from the browser event — never trust it for the FK.
            'productId' => 'nullable|integer|exists:products,id',
            'name'      => 'required|string|max:120',
            'phone'     => 'required|string|max:50',
            'email'     => 'nullable|email|max:120',
            'message'   => 'nullable|string|max:2000',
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
            'phone'      => $this->phone,
            'email'      => $this->email ?: null,
            'message'    => $this->message ?: null,
            'product_id' => $this->productId,
            'locale'     => app()->getLocale(),
        ]);
        dispatch(fn () => app(InquiryNotifier::class)->notify($inquiry))->afterResponse();
        $this->reset(['name','phone','email','message']);
        $this->sent = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->reset(['name','phone','email','message','sent']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.frontend.product-quote-form');
    }
}
