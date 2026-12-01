<?php
namespace App\Livewire\Admin\Categories;
use App\Livewire\Admin\Concerns\PicksServerImage;
use App\Models\Category;
use Livewire\Component;
use Livewire\WithFileUploads;
class CategoryForm extends Component
{
    use \App\Livewire\Admin\Concerns\EditsAiPrompt;

    protected function aiPromptModel(): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->category?->exists ? $this->category : null;
    }

    use WithFileUploads, PicksServerImage;

    public ?Category $category = null;
    public array $form = ['slug'=>'','is_active'=>true,'sort_order'=>0,'parent_id'=>'',
        'name'=>['uz'=>'','ru'=>'','en'=>''],'description'=>['uz'=>'','ru'=>'','en'=>''],
        'meta_title'=>['uz'=>'','ru'=>'','en'=>''],'meta_description'=>['uz'=>'','ru'=>'','en'=>'']];
    public function mount(?Category $category = null): void
    {
        if ($category?->exists) {
            $this->category = $category;
            $this->form = array_merge($this->form, $category->only(['slug','is_active','sort_order','parent_id']));
            foreach (['name','description','meta_title','meta_description'] as $f) $this->form[$f] = $category->getTranslations($f);
        }
    }
    public function save(): void
    {
        $categoryId = $this->category?->id;

        $this->validate([
            'form.name.uz' => 'required|min:2',
            'form.parent_id' => 'nullable|exists:categories,id',
        ], [
            'form.name.uz.required' => 'Category name (Uzbek) is required.',
        ]);

        $this->category ??= new Category;
        $this->category->fill(['is_active'=>$this->form['is_active'],'sort_order'=>$this->form['sort_order'],'parent_id'=>$this->form['parent_id']?:null]);
        foreach (['name','description','meta_title','meta_description'] as $f) $this->category->setTranslations($f, $this->form[$f]);
        $this->category->save();

        $this->attachPickedImage($this->category, 'image');

        cache()->forget('nav_categories');
        cache()->forget('featured_categories');
        $this->saveAiPrompt($this->category);
        session()->flash('success', 'Category saved successfully.');
        $this->redirect(route('admin.categories.index'));
    }

    public function removeImage(): void
    {
        $this->category?->clearMediaCollection('image');
        $this->dispatch('toast', message: 'Image removed.', type: 'success');
    }
    public function render()
    {
        $parents = Category::whereNull('parent_id')->where('id','!=',$this->category?->id ?? 0)->get();
        return view('livewire.admin.categories.form', compact('parents'))->layout('layouts.admin');
    }
}
